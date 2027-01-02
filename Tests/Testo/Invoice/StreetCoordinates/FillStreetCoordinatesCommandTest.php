<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\StreetCoordinates;

use App\Invoice\StreetCoordinates\FillStreetCoordinatesCommand;
use App\Invoice\StreetCoordinates\StreetCoordinatesFiller;
use App\Invoice\StreetCoordinates\StreetCoordinatesResult;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

#[Test]
final class FillStreetCoordinatesCommandTest
{
    /** @var list<array{bool, bool}> */
    private array $calls = [];

    public function itReportsWhatWasFilledAndWhatWasNotFound(): void
    {
        $result = new StreetCoordinatesResult(3, 2, ['ZZ88ZZ', 'ZZ77ZZ']);
        $tester = $this->tester($result);

        $code = $tester->execute([]);

        Assert::same(0, $code);
        $output = $tester->getDisplay();
        Assert::true(str_contains($output, 'Streets checked: 3.'));
        Assert::true(str_contains($output, 'Given coordinates: 2.'));
        $missing = 'Postcodes not found: ZZ88ZZ, ZZ77ZZ';
        Assert::true(str_contains($output, $missing));
    }

    public function noMissingPostcodesMeansNoNotFoundLine(): void
    {
        $tester = $this->tester(new StreetCoordinatesResult(1, 1, []));

        $tester->execute([]);

        Assert::false(str_contains($tester->getDisplay(), 'not found'));
    }

    public function theOptionsReachTheFiller(): void
    {
        $tester = $this->tester(new StreetCoordinatesResult(0, 0, []));

        $tester->execute([]);
        $tester->execute(['--force' => true, '--dry-run' => true]);

        Assert::same([[false, false], [true, true]], $this->calls);
    }

    public function aLookupFailureIsShownAndExitsWithAnError(): void
    {
        $tester = $this->tester(new RuntimeException('postcodes.io answered 500'));

        $code = $tester->execute([]);

        Assert::same(1, $code);
        $shown = $tester->getDisplay();
        Assert::true(str_contains($shown, 'postcodes.io answered 500'));
    }

    private function tester(
        StreetCoordinatesResult|RuntimeException $outcome,
    ): CommandTester {
        $this->calls = [];
        $filler = TypedMock::of(StreetCoordinatesFiller::class);
        $filler->allows('fill')->andReturnUsing(
            function (bool $force, bool $dry) use ($outcome) {
                $this->calls[] = [$force, $dry];
                if ($outcome instanceof RuntimeException) {
                    throw $outcome;
                }

                return $outcome;
            },
        );

        return new CommandTester(new FillStreetCoordinatesCommand($filler));
    }
}
