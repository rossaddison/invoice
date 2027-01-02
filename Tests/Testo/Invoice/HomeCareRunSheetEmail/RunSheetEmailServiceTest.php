<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareRunSheetEmail;

use App\Infrastructure\Persistence\EmailTemplate\EmailTemplate;
use App\Infrastructure\Persistence\HomeCareRunDay\HomeCareRunDay;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\EmailTemplate\EmailTemplateRepository;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Family\StreetOrderRunSheet;
use App\Invoice\Helpers\MpdfHelper;
use App\Invoice\HomeCareRunSheetEmail\RunSheetEmailService;
use App\Invoice\HomeCareRunSheetEmail\RunSheetEmailStatus;
use App\Invoice\HomeCareSchedule\HomeCareRunDayRepository;
use App\Invoice\Setting\SettingRepository;
use DateTimeImmutable;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Mailer\MailerInterface;
use Yiisoft\Mailer\Message;

#[Test]
final class RunSheetEmailServiceTest
{
    private const string DAY = '2027-01-05';
    private const string TITLE = 'Run sheet';

    /** @var list<Message> */
    private array $sent = [];
    private string $runtime = '';
    private bool $throw = false;

    public function aDateWithNoRunSendsNothing(): void
    {
        $outcome = $this->service(null, $this->template())
            ->send($this->date(), self::TITLE, false);

        Assert::same(RunSheetEmailStatus::NoRun, $outcome->status);
        Assert::same([], $this->sent);
    }

    public function aRunDayWithoutARunAreaSendsNothing(): void
    {
        $day = new HomeCareRunDay(self::DAY, 3);

        $outcome = $this->service($day, $this->template())
            ->send($this->date(), self::TITLE, false);

        Assert::same(RunSheetEmailStatus::NoRun, $outcome->status);
    }

    public function aMissingTemplateIsAFailure(): void
    {
        $outcome = $this->service($this->day(), null)
            ->send($this->date(), self::TITLE, false);

        Assert::same(RunSheetEmailStatus::NoTemplate, $outcome->status);
        Assert::true($outcome->status->isFailure());
    }

    public function aTemplateWithoutASenderOrBccSendsNothing(): void
    {
        $noSender = $this->template(from: 'not an address');
        $noBcc = $this->template(bcc: 'nonsense');

        $first = $this->service($this->day(), $noSender)
            ->send($this->date(), self::TITLE, false);
        $second = $this->service($this->day(), $noBcc)
            ->send($this->date(), self::TITLE, false);

        Assert::same(RunSheetEmailStatus::NoSender, $first->status);
        Assert::same(RunSheetEmailStatus::NoRecipients, $second->status);
        Assert::same([], $this->sent);
    }

    public function theRunSheetGoesToTheSenderWithTheListInBcc(): void
    {
        $outcome = $this->service($this->day(), $this->template())
            ->send($this->date(), self::TITLE, false);

        Assert::same(RunSheetEmailStatus::Sent, $outcome->status);
        Assert::same(1, count($this->sent));
        $message = $this->sent[0];
        Assert::same(['sender@example.test'], $message->getTo());
        Assert::same(
            ['a@example.test', 'b@example.test'],
            $message->getBcc(),
        );
        Assert::same('Run North on Tuesday 5 January 2027', $message->getSubject());
        Assert::same('<p>Sheet for North</p>', $message->getHtmlBody());
        Assert::same(1, count($message->getAttachments() ?? []));
    }

    public function itIsSentOnceAndTheFileIsRemoved(): void
    {
        $service = $this->service($this->day(), $this->template());

        $first = $service->send($this->date(), self::TITLE, false);
        $second = $service->send($this->date(), self::TITLE, false);

        Assert::same(RunSheetEmailStatus::Sent, $first->status);
        Assert::same(RunSheetEmailStatus::AlreadySent, $second->status);
        Assert::same(1, count($this->sent));
        Assert::same([], $this->files('pdf'));
    }

    public function aDryRunBuildsTheFileAndSendsNothing(): void
    {
        $outcome = $this->service($this->day(), $this->template())
            ->send($this->date(), self::TITLE, true);

        Assert::same(RunSheetEmailStatus::DryRun, $outcome->status);
        Assert::same([], $this->sent);
        Assert::same(1, count($this->files('pdf')));
        Assert::same([], $this->files('sent'));
    }

    public function aMailerFailureIsReportedAndCanBeRetried(): void
    {
        $this->throw = true;
        $service = $this->service($this->day(), $this->template());

        $failed = $service->send($this->date(), self::TITLE, false);
        $this->throw = false;
        $retry = $service->send($this->date(), self::TITLE, false);

        Assert::same(RunSheetEmailStatus::Failed, $failed->status);
        Assert::same(RunSheetEmailStatus::Sent, $retry->status);
        Assert::same(1, count($this->sent));
    }

    /** @return list<string> */
    private function files(string $extension): array
    {
        $found = glob($this->runtime . '/run-sheet-email/*.' . $extension);

        return $found === false ? [] : $found;
    }

    private function date(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::DAY);
    }

    private function day(): HomeCareRunDay
    {
        return new HomeCareRunDay(self::DAY, 3, '', null, 7);
    }

    private function template(
        string $from = 'sender@example.test',
        string $bcc = 'a@example.test, b@example.test',
    ): EmailTemplate {
        $template = new EmailTemplate();
        $template->setEmailTemplateTitle(self::TITLE);
        $template->setEmailTemplateFromEmail($from);
        $template->setEmailTemplateFromName('Test sender');
        $template->setEmailTemplateSubject('Run {run} on {date}');
        $template->setEmailTemplateBody('<p>Sheet for {run}</p>');
        $template->setEmailTemplateBcc($bcc);

        return $template;
    }

    private function service(
        ?HomeCareRunDay $day,
        ?EmailTemplate $template,
    ): RunSheetEmailService {
        $this->sent = [];
        $this->runtime = sys_get_temp_dir() . '/runsheet-test-' . uniqid();
        mkdir($this->runtime);

        return new RunSheetEmailService(
            $this->runDays($day),
            $this->templates($template),
            $this->categories(),
            TypedMock::of(CategorySecondaryRepository::class),
            TypedMock::of(FamilyRepository::class),
            TypedMock::of(DwellingRepository::class),
            $this->sheet(),
            $this->pdf(),
            TypedMock::of(SettingRepository::class),
            $this->mailer(),
            new Aliases(['@runtime' => $this->runtime]),
        );
    }

    private function runDays(?HomeCareRunDay $day): HomeCareRunDayRepository
    {
        $repo = TypedMock::of(HomeCareRunDayRepository::class);
        $repo->allows('repoDatequery')->with(self::DAY)->andReturn($day);

        return $repo;
    }

    private function templates(?EmailTemplate $template): EmailTemplateRepository
    {
        $repo = TypedMock::of(EmailTemplateRepository::class);
        $repo->allows('repoTitlequery')->with(self::TITLE)->andReturn($template);

        return $repo;
    }

    private function categories(): CategoryPrimaryRepository
    {
        $repo = TypedMock::of(CategoryPrimaryRepository::class);
        $repo->allows('optionsDataCategoryPrimaries')->andReturn([7 => 'North']);

        return $repo;
    }

    private function sheet(): StreetOrderRunSheet
    {
        $sheet = TypedMock::of(StreetOrderRunSheet::class);
        $sheet->allows('html')->andReturn('<p>sheet</p>');

        return $sheet;
    }

    private function pdf(): MpdfHelper
    {
        $pdf = TypedMock::of(MpdfHelper::class);
        $pdf->allows('pdfToFile')->andReturnUsing(
            static function (string $h, string $t, mixed $s, string $path): void {
                file_put_contents($path, '%PDF-1.4 test');
            },
        );

        return $pdf;
    }

    private function mailer(): MailerInterface
    {
        $mailer = TypedMock::of(MailerInterface::class);
        $mailer->allows('send')->andReturnUsing(function (Message $message): void {
            if ($this->throw) {
                throw new \RuntimeException('smtp down');
            }
            $this->sent[] = $message;
        });

        return $mailer;
    }
}
