<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareSchedule;

use App\Invoice\Helpers\GoogleMapsLink;
use App\Invoice\HomeCareSchedule\UkPostcode;
use Testo\Assert;
use Testo\Test;

/**
 * A run's starting postcode and the Google Maps link made from it.
 */
#[Test]
final class UkPostcodeTest
{
    public function postcodesAsTheyAreTypedBecomeTheOneCanonicalForm(): void
    {
        foreach (['ZZ2 1AA', 'zz2 1aa', 'ZZ21AA', ' zz2  1aa ', 'Zz2 1Aa'] as $typed) {
            Assert::same(UkPostcode::normalise($typed), 'ZZ2 1AA');
        }
        Assert::same(UkPostcode::normalise('ZZ1 2AB'), 'ZZ1 2AB');
        Assert::same(UkPostcode::normalise('ZZ32 6AB'), 'ZZ32 6AB');
        Assert::same(UkPostcode::normalise('ZZ1 1YZ'), 'ZZ1 1YZ');
        Assert::same(UkPostcode::normalise('ZZ1A 1AA'), 'ZZ1A 1AA');
    }

    public function somethingThatIsNotAPostcodeIsNull(): void
    {
        foreach (['', '  ', 'Virtual', 'ZZ2', 'ZZ2 1A', 'ZZ2 1AAA', '12345', 'ZZ2-1AA', 'ZZ2 OAA'] as $text) {
            Assert::null(UkPostcode::normalise($text));
            Assert::false(UkPostcode::isValid($text));
        }
        Assert::true(UkPostcode::isValid('zz21aa'));
    }

    public function directionsToAPostcodeAreAGoogleMapsDrivingLink(): void
    {
        Assert::same(
            GoogleMapsLink::directionsTo('ZZ2 1AA'),
            'https://www.google.com/maps/dir/?api=1&destination=ZZ2%201AA&travelmode=driving',
        );
        Assert::same(GoogleMapsLink::directionsTo('51.1,-3.8'), 'https://www.google.com/maps/dir/?api=1&destination=51.1%2C-3.8&travelmode=driving');
    }

    public function aSearchLinkEncodesTheQuery(): void
    {
        Assert::same(GoogleMapsLink::search('ZZ2 1AA'), 'https://www.google.com/maps/search/?api=1&query=ZZ2%201AA');
        Assert::same(GoogleMapsLink::search('12 High St & Co'), 'https://www.google.com/maps/search/?api=1&query=12%20High%20St%20%26%20Co');
    }
}