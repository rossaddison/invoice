<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunSheetEmail;

use App\Infrastructure\Persistence\EmailTemplate\EmailTemplate;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\EmailTemplate\EmailTemplateRepository;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Family\StreetOrderRunSheet;
use App\Invoice\HomeCareSchedule\HomeCareRunDayRepository;
use App\Invoice\Helpers\MpdfHelper;
use App\Invoice\Setting\SettingRepository;
use DateTimeImmutable;
use Throwable;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Mailer\File;
use Yiisoft\Mailer\MailerInterface;
use Yiisoft\Mailer\Message;

/**
 * Emails the run sheet PDF of the run scheduled for a date, using an email
 * template for the sender, subject, body and the BCC addresses. The message
 * is addressed to the sender, so the recipients stay in BCC. One email per
 * date and run: a marker file stops a second send.
 */
final readonly class RunSheetEmailService
{
    public function __construct(
        private HomeCareRunDayRepository $runDays,
        private EmailTemplateRepository $templates,
        private CategoryPrimaryRepository $categories,
        private CategorySecondaryRepository $areas,
        private FamilyRepository $families,
        private DwellingRepository $dwellings,
        private StreetOrderRunSheet $sheet,
        private MpdfHelper $pdf,
        private SettingRepository $settings,
        private MailerInterface $mailer,
        private Aliases $aliases,
    ) {
    }

    public function send(
        DateTimeImmutable $date,
        string $templateTitle,
        bool $dryRun,
    ): RunSheetEmailOutcome {
        $day = $date->format('Y-m-d');
        $runId = $this->runDays->repoDatequery($day)?->getCategoryPrimaryId() ?? 0;
        if ($runId <= 0) {
            return $this->out(RunSheetEmailStatus::NoRun, "No run on $day.");
        }
        $marker = $this->dir() . "/$day-$runId.sent";
        if (!$dryRun && is_file($marker)) {
            $text = "The run sheet for $day was already sent.";
            return $this->out(RunSheetEmailStatus::AlreadySent, $text);
        }
        $template = $this->templates->repoTitlequery($templateTitle);
        if ($template === null) {
            $text = "No unique email template titled '$templateTitle'.";
            return $this->out(RunSheetEmailStatus::NoTemplate, $text);
        }
        $problem = $this->templateProblem($template);
        if ($problem !== null) {
            return $problem;
        }
        return $this->build($template, $date, $runId, $marker, $dryRun);
    }

    private function build(
        EmailTemplate $template,
        DateTimeImmutable $date,
        int $runId,
        string $marker,
        bool $dryRun,
    ): RunSheetEmailOutcome {
        $day = $date->format('Y-m-d');
        $run = $this->categories->optionsDataCategoryPrimaries()[$runId] ?? '';
        $file = $this->dir() . "/run-sheet-$day-$runId.pdf";
        try {
            $this->writePdf($runId, $day, $file);
            if ($dryRun) {
                $text = "Built $file, not sent.";
                return $this->out(RunSheetEmailStatus::DryRun, $text);
            }
            $this->mailer->send($this->message($template, $date, $run, $file));
            file_put_contents($marker, date('c'));
            $bcc = RunSheetRecipients::parse($template->getEmailTemplateBcc());
            $count = count($bcc);
            return $this->out(
                RunSheetEmailStatus::Sent,
                "Sent to $count address(es) in BCC for $day.",
            );
        } catch (Throwable $e) {
            return $this->out(RunSheetEmailStatus::Failed, $e->getMessage());
        } finally {
            if (!$dryRun && is_file($file)) {
                unlink($file);
            }
        }
    }

    private function templateProblem(EmailTemplate $template): ?RunSheetEmailOutcome
    {
        $from = (string) $template->getEmailTemplateFromEmail();
        if (filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            $text = 'The template has no valid from email address.';
            return $this->out(RunSheetEmailStatus::NoSender, $text);
        }
        if (RunSheetRecipients::parse($template->getEmailTemplateBcc()) === []) {
            $text = 'The template has no valid BCC address.';
            return $this->out(RunSheetEmailStatus::NoRecipients, $text);
        }
        return null;
    }
    private function writePdf(int $runId, string $day, string $file): void
    {
        $html = $this->sheet->html(
            0,
            $runId,
            $this->families,
            $this->areas,
            $this->categories,
            $this->dwellings,
        );
        $this->pdf->orientation = MpdfHelper::ORIENT_LANDSCAPE;
        $this->pdf->pdfToFile($html, "run-sheet-$day", $this->settings, $file);
    }

    private function message(
        EmailTemplate $template,
        DateTimeImmutable $date,
        string $run,
        string $file,
    ): Message {
        $from = (string) $template->getEmailTemplateFromEmail();
        $subject = (string) $template->getEmailTemplateSubject();
        $when = $date->format('l j F Y');
        $fill = static fn (string $text, bool $html): string => strtr($text, [
            '{date}' => self::escape($when, $html),
            '{run}' => self::escape($run, $html),
        ]);
        $message = new Message(
            charset: 'utf-8',
            subject: $fill($subject, false),
            date: new DateTimeImmutable('now'),
            from: [$from => (string) $template->getEmailTemplateFromName()],
            to: [$from],
            htmlBody: $fill($template->getEmailTemplateBody(), true),
        );
        return $message
            ->withBcc(RunSheetRecipients::parse($template->getEmailTemplateBcc()))
            ->withAttachments(
                File::fromPath($file, basename($file), 'application/pdf'),
            );
    }

    private static function escape(string $text, bool $html): string
    {
        return $html ? htmlspecialchars($text, ENT_QUOTES) : $text;
    }

    private function dir(): string
    {
        $dir = rtrim($this->aliases->get('@runtime'), '\\/') . '/run-sheet-email';
        if (!is_dir($dir) && !mkdir($dir, 0o750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create ' . $dir);
        }
        return $dir;
    }

    private function out(
        RunSheetEmailStatus $status,
        string $message,
    ): RunSheetEmailOutcome {
        return new RunSheetEmailOutcome($status, $message);
    }
}
