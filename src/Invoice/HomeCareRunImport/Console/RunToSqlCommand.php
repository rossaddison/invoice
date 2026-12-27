<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunImport\Console;

use App\Invoice\HomeCareRunImport\RunHouseListParser;
use App\Invoice\HomeCareRunImport\RunSqlWriter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Reads a run as it is kept in the lead's document (pasted text) on standard
 * input and prints, on standard output, the SQL that puts its streets and
 * dwellings into an install. It never writes a file, so nothing about real
 * customers lands on the machine: pipe the text in and read the SQL on screen.
 *
 * Usage:
 *   php yii homecare/run-to-sql --sector-area="Area name" < run.txt
 *
 * Warnings (a count that does not match, a street with no houses) go to
 * standard error. See App\Invoice\HomeCareRunImport\RunSqlWriter.
 */
final class RunToSqlCommand extends Command
{
    protected static string $defaultName = 'homecare/run-to-sql';

    /** @var array<string, string> option name => what it does */
    private const array OPTIONS = [
        'run' => 'The run a new street goes into; without it, none.',
        'run-for' => 'A run per postcode sector or district: "ZZ1:Alpha".',
        'redact' => 'Words removed from the notes, such as a name.',
        'alias' => 'Streets written short or wrongly: "Sample=Sample Way".',
        'tags' => 'Words a street heading may end with: "TAGA,TAGB".',
        'contracted-tags' => 'Tags that mark a street as contracted.',
        'sector-area' => 'The area (one file, one day) the runs go under.',
    ];

    #[\Override]
    public function configure(): void
    {
        $this->setDescription('Turn run text on standard input into SQL.');
        foreach (self::OPTIONS as $name => $help) {
            $this->addOption($name, null, InputOption::VALUE_REQUIRED, $help);
        }
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $stream = $input instanceof StreamableInputInterface
            ? $input->getStream()
            : null;
        $text = (string) stream_get_contents($stream ?? STDIN);
        $errors = $output instanceof ConsoleOutputInterface
            ? $output->getErrorOutput()
            : $output;
        if ('' === trim($text)) {
            $errors->writeln('Nothing on standard input: pipe the run text in.');
            return Command::FAILURE;
        }
        $tags = $this->option($input, 'tags');
        $contracted = $this->option($input, 'contracted-tags');
        $parser = RunHouseListParser::fromSettings($tags, $contracted);
        $parsed = $parser->parse($text);
        foreach ($parsed->warnings as $warning) {
            $errors->writeln('Warning: ' . $warning);
        }
        $run = $this->option($input, 'run');
        $area = $this->option($input, 'sector-area');
        $runFor = self::pairs($this->option($input, 'run-for'), ':', true);
        $redact = self::words($this->option($input, 'redact'));
        $alias = self::pairs($this->option($input, 'alias'), '=', false);
        $default = '' === $run ? null : $run;
        $areaName = '' === $area ? null : $area;
        $args = [$default, $runFor, $redact, $alias, $areaName];
        $writer = new RunSqlWriter(...$args);
        foreach ($writer->warnings($parsed) as $warning) {
            $errors->writeln('Warning: ' . $warning);
        }
        $output->write($writer->write($parsed));

        return Command::SUCCESS;
    }

    private function option(InputInterface $input, string $name): string
    {
        /** @var scalar|list<string>|null $value */
        $value = $input->getOption($name);

        return is_string($value) ? trim($value) : '';
    }

    /** @return list<string> */
    private static function words(string $csv): array
    {
        $words = array_map('trim', explode(',', $csv));

        return array_values(array_filter($words, 'strlen'));
    }

    /**
     * @param non-empty-string $glue
     * @return array<string, string>
     */
    private static function pairs(string $csv, string $glue, bool $upper): array
    {
        $pairs = [];
        foreach (explode(',', $csv) as $pair) {
            [$from, $to] = array_pad(explode($glue, $pair, 2), 2, '');
            $from = trim($from);
            if ('' !== $from && '' !== trim($to)) {
                $pairs[$upper ? strtoupper($from) : $from] = trim($to);
            }
        }

        return $pairs;
    }
}
