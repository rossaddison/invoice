<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunSheetEmail;

use DateTimeImmutable;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Yii\Console\ExitCode;

/**
 * Emails the run sheet PDF of the run scheduled today. Run from cron at 02:00.
 */
final class RunSheetEmailCommand extends Command
{
    protected static string $defaultName = 'homecare/email-run-sheet';

    public const string DEFAULT_TEMPLATE = 'Run sheet';

    public function __construct(private readonly RunSheetEmailService $service)
    {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->setDescription('Email a run sheet PDF, BCC to a template list.')
            ->addOption(
                'date',
                null,
                InputOption::VALUE_REQUIRED,
                'Y-m-d, default today',
            )
            ->addOption(
                'template',
                null,
                InputOption::VALUE_REQUIRED,
                'Title of the email template',
                self::DEFAULT_TEMPLATE,
            )
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Build only');
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $date = self::date($input->getOption('date'));
        if ($date === null) {
            $io->error('--date must be a real date as Y-m-d.');
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $dryRun = (bool) $input->getOption('dry-run');
        // This console entry point does not load the web-only FileMailer
        // override, so a live send here would reach real recipients.
        if (!$dryRun && MailDelivery::savesToFile($_ENV)) {
            $io->error('Live delivery is disabled: MAIL_TO_FILE is not set to send for real under YII_ENV=dev. Use --dry-run.');
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $outcome = $this->service->send(
            $date,
            $input->getOption('template'),
            $dryRun,
        );
        $io->writeln($outcome->status->value . ': ' . $outcome->message);
        return $outcome->status->isFailure()
            ? ExitCode::UNSPECIFIED_ERROR
            : ExitCode::OK;
    }

    public static function date(mixed $option): ?DateTimeImmutable
    {
        if ($option === null || $option === '') {
            return new DateTimeImmutable('today');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $option);
        $errors = DateTimeImmutable::getLastErrors();
        return $date === false || ($errors !== false && $errors['warning_count'] > 0)
            ? null
            : $date;
    }
}
