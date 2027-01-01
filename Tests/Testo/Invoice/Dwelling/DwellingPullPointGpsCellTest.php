<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Dwelling\DwellingPullPointGpsCell;
use App\Invoice\Inv\Widget\HomeCareCardLabels;
use Testo\Assert;
use Testo\Test;

/**
 * The pull point column of the dwelling list: the GPS control for a pull
 * point, nothing for any other dwelling. Virtual data only.
 */
#[Test]
final class DwellingPullPointGpsCellTest
{
    private function cell(): DwellingPullPointGpsCell
    {
        $labels = new HomeCareCardLabels(
            postcode: 'Postcode',
            street: 'Street',
            houseNumber: 'House Number',
            pullPoint: 'Pull point',
            noDwelling: 'No dwelling',
            map: 'Map',
            setGps: 'Set GPS',
            refreshGps: 'Refresh GPS',
            confirmReplaceGps: 'Replace?',
            viewInvoice: 'View',
            gpsReading: 'Reading',
            gpsDenied: 'Denied',
            gpsUnavailable: 'Unavailable',
            gpsUnsupported: 'Unsupported',
            gpsNetwork: 'Offline',
            notSet: 'Not set',
        );

        return new DwellingPullPointGpsCell($labels, '/dwelling/set-gps', 'tok');
    }

    private function dwelling(bool $pullPoint, ?float $latitude = null): Dwelling
    {
        $dwelling = new Dwelling(latitude: $latitude, longitude: $latitude);
        $dwelling->setId(7);
        $dwelling->setPullPoint($pullPoint);

        return $dwelling;
    }

    public function aPullPointGetsATickAndTheSetGpsButton(): void
    {
        $html = $this->cell()->render($this->dwelling(true));

        Assert::true(str_starts_with($html, '✔ '));
        Assert::true(str_contains($html, 'data-dwelling-gps="1"'));
        Assert::true(str_contains($html, 'data-dwelling-id="7"'));
        Assert::true(str_contains($html, 'data-has-gps="0"'));
        Assert::true(str_contains($html, 'Set GPS'));
    }

    public function aPullPointWithCoordinatesGetsTheRefreshButton(): void
    {
        $html = $this->cell()->render($this->dwelling(true, 51.5));

        Assert::true(str_contains($html, 'data-has-gps="1"'));
        Assert::true(str_contains($html, 'Refresh GPS'));
    }

    public function aDwellingThatIsNotAPullPointGetsNothing(): void
    {
        Assert::same($this->cell()->render($this->dwelling(false)), '');
    }
}
