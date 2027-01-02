<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\StreetCoordinates;

use App\Invoice\Helpers\StreetViewLink;
use Testo\Assert;
use Testo\Test;

#[Test]
final class StreetViewLinkTest
{
    public function coordinatesGiveAStreetViewLink(): void
    {
        Assert::same(
            'https://www.google.com/maps/@?api=1&map_action=pano'
            . '&viewpoint=51.5007,-0.124625',
            StreetViewLink::at(51.5007, -0.124625, 'ZZ99 9ZZ'),
        );
    }

    public function noCoordinatesFallBackToAPostcodeMapSearch(): void
    {
        Assert::same(
            'https://www.google.com/maps/search/?api=1&query=ZZ999ZZ',
            StreetViewLink::at(null, null, 'ZZ999ZZ'),
        );
        Assert::same(
            'https://www.google.com/maps/search/?api=1&query=ZZ999ZZ',
            StreetViewLink::at(51.5, null, ' ZZ999ZZ '),
        );
    }

    public function nothingUsableGivesNoLink(): void
    {
        Assert::same('', StreetViewLink::at(null, null, null));
        Assert::same('', StreetViewLink::at(null, null, '  '));
        Assert::same('', StreetViewLink::at(null, null, ''));
    }

    public function anImpossiblePositionIsNotLinked(): void
    {
        Assert::same('', StreetViewLink::at(91.0, 0.0, null));
        Assert::same('', StreetViewLink::at(0.0, -181.0, null));
        Assert::same('', StreetViewLink::at(NAN, 0.0, null));
    }

    public function numbersAreTidyWhateverTheLocale(): void
    {
        $url = StreetViewLink::at(52.0, -0.0000001, null);

        Assert::same(StreetViewLink::PANORAMA_URL . '52,0', $url);
    }
}
