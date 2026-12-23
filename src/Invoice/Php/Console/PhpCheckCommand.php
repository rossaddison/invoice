<?php

declare(strict_types=1);

namespace App\Invoice\Php\Console;

use App\Invoice\Php\PhpAdvice;
use App\Invoice\Php\PhpStatus;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Yii\Console\ExitCode;

/**
 * Where the installed PHP stands: supported or not, a newer release or
 * not, the extensions the application needs, and what to do next. Asks
 * php.net when its last answer is a day old; --refresh asks it now. Exits
 * non-zero when PHP is end of life or too old, or an extension is missing,
 * so a cron job can warn.
 *
 * Usage: php yii php/check [--refresh]
 */
final class PhpCheckCommand extends Command
{
    protected static string $defaultName = 'php/check';

    public function __construct(private readonly PhpAdvice $advice)
    {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->setDescription(
                'Check the installed PHP: support, newer release, '
                . 'needed extensions, next steps.',
            )
            ->addOption(
                'refresh',
                null,
                InputOption::VALUE_NONE,
                'Ask php.net now, whatever the age of the last answer.',
            );
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $io->title('PHP check');
        $now = time();
        if ($input->getOption('refresh') === true) {
            if (!$this->advice->refresh($now)) {
                $io->warning(
                    'The refresh failed: php.net could not be reached or'
                    . ' the answer could not be saved. The answer below is'
                    . ' from the last check.'
                );
            }
        } else {
            $this->advice->refreshIfStale($now);
        }
        $advice = $this->advice->advice();
        $io->definitionList(
            ['Installed' => $advice['installed']],
            ['Last checked' => $advice['checked'] === null
                ? 'never'
                : date('Y-m-d H:i', $advice['checked'])],
            ['Required' => '>= ' . $advice['minimum']],
            ['Newest of this branch' => $advice['latest_patch'] ?? 'unknown'],
            ['Newest PHP branch' => $advice['newest_branch'] ?? 'unknown'],
            ['Bug fixes until' => $advice['active_end'] ?? 'unknown'],
            ['Security fixes until' => $advice['security_end'] ?? 'unknown'],
        );
        foreach ($advice['extensions'] as $row) {
            if (!$row['loaded']) {
                $io->writeln($this->notLoaded($row['name'], $row['required']));
            }
        }
        return $this->report($io, $advice['verdict'], $advice['missing']);
    }

    private function notLoaded(string $name, bool $required): string
    {
        return $required
            ? '<error> MISSING </error> ' . $name
            : '  not loaded ' . $name . ' (optional)';
    }

    /**
     * @param list<string> $missing
     */
    private function report(
        SymfonyStyle $io,
        string $verdict,
        array $missing,
    ): int {
        $bad = $missing !== []
            || $verdict === PhpStatus::END_OF_LIFE
            || $verdict === PhpStatus::BELOW_MINIMUM;
        $this->verdict($io, $verdict);
        if ($missing !== []) {
            $io->error('Extensions needed but not loaded: '
                . implode(', ', $missing));
        }
        if ($verdict !== PhpStatus::CURRENT || $missing !== []) {
            $io->section('Next steps');
            $io->listing([
                'Settings > System Updates: steps for WAMP, yii serve, '
                    . 'Alpine and Linux.',
                'docs/PHP_UPDATE_GUIDE.md: the extensions, and what to '
                    . 'test afterwards.',
                'After the update run: php yii php/check --refresh',
            ]);
        }
        return $bad ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    private function verdict(SymfonyStyle $io, string $verdict): void
    {
        match ($verdict) {
            PhpStatus::CURRENT
                => $io->success('PHP is supported and up to date.'),
            PhpStatus::PATCH => $io->warning(
                'A newer release of this PHP branch exists: update to it.',
            ),
            PhpStatus::SECURITY_ONLY => $io->warning(
                'This PHP branch only gets security fixes: '
                . 'plan the move to a newer branch.',
            ),
            PhpStatus::END_OF_LIFE => $io->error(
                'This PHP branch gets no fixes any more: update PHP now.',
            ),
            PhpStatus::BELOW_MINIMUM => $io->error(
                'This PHP is too old for the application: update PHP.',
            ),
            default => $io->note(
                'php.net could not be asked: only the minimum '
                . 'version was checked.',
            ),
        };
    }
}
