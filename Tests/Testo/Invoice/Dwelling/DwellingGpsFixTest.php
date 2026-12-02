<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Invoice\Dwelling\DwellingGpsFix;
use App\Invoice\Dwelling\DwellingGpsRefusal;
use Testo\Assert;
use Testo\Test;

/**
 * A reading from an admin's phone replaces a Dwelling's coordinates, which the map link and the run sheet PDF
 * then send every later run to, so anything doubtful is refused.
 */
#[Test]
final class DwellingGpsFixTest
{
    public function aGoodReadingIsAcceptedAndRoundedToSixDecimalPlaces(): void
    {
        $fix = DwellingGpsFix::parse(['latitude' => 51.50735091, 'longitude' => -0.12775829, 'accuracy' => 8.4]);

        Assert::instanceOf($fix, DwellingGpsFix::class);
        Assert::same(51.507351, $fix->latitude);
        Assert::same(-0.127758, $fix->longitude);
        Assert::same(8.4, $fix->accuracy);
    }

    public function postedNumbersArriveAsStringsAndAreAccepted(): void
    {
        $fix = DwellingGpsFix::parse(['latitude' => '51.5', 'longitude' => '-0.12', 'accuracy' => '12']);

        Assert::instanceOf($fix, DwellingGpsFix::class);
        Assert::same(51.5, $fix->latitude);
    }

    public function aMissingOrNonNumericFieldIsInvalid(): void
    {
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse([]));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => '51.5', 'longitude' => '-0.1']));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => 'north', 'longitude' => '-0.1', 'accuracy' => '5']));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => ['51.5'], 'longitude' => '-0.1', 'accuracy' => '5']));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => INF, 'longitude' => '-0.1', 'accuracy' => '5']));
    }

    public function aPositionOffTheGlobeIsInvalid(): void
    {
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => 90.5, 'longitude' => 0.1, 'accuracy' => 5]));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => -90.5, 'longitude' => 0.1, 'accuracy' => 5]));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => 10, 'longitude' => 180.5, 'accuracy' => 5]));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => 10, 'longitude' => -180.5, 'accuracy' => 5]));
    }

    public function theNoFixPositionZeroZeroIsInvalid(): void
    {
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => 0, 'longitude' => 0, 'accuracy' => 5]));
    }

    public function aZeroOrNegativeAccuracyIsInvalid(): void
    {
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => 51.5, 'longitude' => -0.1, 'accuracy' => 0]));
        Assert::same(DwellingGpsRefusal::Invalid, DwellingGpsFix::parse(['latitude' => 51.5, 'longitude' => -0.1, 'accuracy' => -3]));
    }

    public function anAccuracyOfExactlyThirtyMetresIsAcceptedButAnythingWorseIsNot(): void
    {
        Assert::instanceOf(
            DwellingGpsFix::parse(['latitude' => 51.5, 'longitude' => -0.1, 'accuracy' => 30]),
            DwellingGpsFix::class,
        );
        Assert::same(
            DwellingGpsRefusal::TooInaccurate,
            DwellingGpsFix::parse(['latitude' => 51.5, 'longitude' => -0.1, 'accuracy' => 30.1]),
        );
        Assert::same(
            DwellingGpsRefusal::TooInaccurate,
            DwellingGpsFix::parse(['latitude' => 51.5, 'longitude' => -0.1, 'accuracy' => 250]),
        );
    }

    public function eachRefusalNamesATranslationKeyThatExists(): void
    {
        /** @var array<string, string> $english */
        $english = require dirname(__DIR__, 4) . '/resources/messages/en/app.php';

        foreach (DwellingGpsRefusal::cases() as $refusal) {
            Assert::true(array_key_exists($refusal->value, $english));
        }
    }
}
