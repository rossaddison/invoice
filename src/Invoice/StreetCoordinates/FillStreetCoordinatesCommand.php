<?php

declare(strict_types=1);

namespace App\Invoice\StreetCoordinates;

use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiisoft\Yii\Console\ExitCode;

/**
 * A one-off: gives each street its postcode's coordinates, from postcodes.io,
 * for the Street View links. Only postcodes are sent to the service.
 */
final class FillStreetCoordinatesCommand extends Command
{
    protected static string $defaultName = 'homecare/fill-street-coordinates';

    public function __construct(private readonly StreetCoordinatesFiller $filler)
    {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->setDescription('Fill each street\'s coordinates from its postcode.')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Redo all streets')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Save nothing');
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        try {
            $result = $this->filler->fill(
                $input->getOption('force'),
                $input->getOption('dry-run'),
            );
        } catch (RuntimeException $e) {
            $io->error($e->getMessage());
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $io->writeln("Streets checked: {$result->checked}.");
        $io->writeln("Given coordinates: {$result->updated}.");
        if ($result->notFound !== []) {
            $list = implode(', ', $result->notFound);
            $io->writeln('Postcodes not found: ' . $list);
        }

        return ExitCode::OK;
    }
}
