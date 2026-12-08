<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Helpers;

use App\Invoice\Helpers\GoogleMapsLink;
use App\Invoice\Helpers\RunRouteLegs;
use Testo\Assert;
use Testo\Test;

/**
 * A run's streets become Google Maps routes of 9 stops, in street order. Virtual data only.
 */
#[Test]
final class RunRouteLegsTest
{
    /** @return list<string> */
    private function stops(int $count): array
    {
        $stops = [];
        for ($i = 1; $i <= $count; $i++) {
            $stops[] = 'Virtual Lane ' . $i;
        }
        return $stops;
    }

    public function aStopIsTheStreetNameAndItsSpacedPostcode(): void
    {
        Assert::same(RunRouteLegs::stop('Virtual Lane', 'ZZ12AB'), 'Virtual Lane, ZZ1 2AB');
        Assert::same(RunRouteLegs::stop('Virtual Lane', 'zz1 2ab'), 'Virtual Lane, ZZ1 2AB');
    }

    public function aPostcodeIsWrittenUpperCaseWithItsSpace(): void
    {
        Assert::same(RunRouteLegs::formatPostcode('zz12ab'), 'ZZ1 2AB');
        Assert::same(RunRouteLegs::formatPostcode('ZZ1 2AB'), 'ZZ1 2AB');
        Assert::same(RunRouteLegs::formatPostcode(' zz10 9xy '), 'ZZ10 9XY');
        Assert::same(RunRouteLegs::formatPostcode('ZZ1'), 'ZZ1');
    }

    public function noPostcodeIsWrittenAsNothing(): void
    {
        Assert::same(RunRouteLegs::formatPostcode(null), '');
        Assert::same(RunRouteLegs::formatPostcode('  '), '');
    }

    public function aStreetWithoutAPostcodeIsTheNameAlone(): void
    {
        Assert::same(RunRouteLegs::stop('Virtual Lane', null), 'Virtual Lane');
        Assert::same(RunRouteLegs::stop('Virtual Lane', ''), 'Virtual Lane');
    }

    public function aStreetWithoutANameIsNoStop(): void
    {
        Assert::same(RunRouteLegs::stop(null, 'ZZ12AB'), '');
        Assert::same(RunRouteLegs::stop('  ', 'ZZ12AB'), '');
    }

    public function noStopsMakeNoLegs(): void
    {
        Assert::same(RunRouteLegs::legs([]), []);
        Assert::same(RunRouteLegs::legs(['', '  ']), []);
    }

    public function twentyStreetsMakeThreeLegsOfNineNineAndTwo(): void
    {
        $legs = RunRouteLegs::legs($this->stops(20));

        Assert::same(count($legs), 3);
        Assert::same([$legs[0]['first'], $legs[0]['last']], [1, 9]);
        Assert::same([$legs[1]['first'], $legs[1]['last']], [10, 18]);
        Assert::same([$legs[2]['first'], $legs[2]['last']], [19, 20]);
    }

    public function exactlyNineStreetsMakeOneLeg(): void
    {
        Assert::same(count(RunRouteLegs::legs($this->stops(9))), 1);
        Assert::same(count(RunRouteLegs::legs($this->stops(10))), 2);
    }

    public function theFirstLegStartsWhereThePhoneIsAndLaterLegsWhereTheLastEnded(): void
    {
        $legs = RunRouteLegs::legs($this->stops(12));

        Assert::false(str_contains($legs[0]['url'], 'origin='));
        // leg 2 starts at stop 9, the destination of leg 1
        Assert::true(str_contains($legs[1]['url'], 'origin=' . rawurlencode('Virtual Lane 9') . '&'));
        Assert::true(str_contains($legs[0]['url'], 'destination=' . rawurlencode('Virtual Lane 9') . '&'));
    }

    public function theLastStopIsTheDestinationAndTheOthersAreWaypointsInOrder(): void
    {
        $url = RunRouteLegs::legs($this->stops(3))[0]['url'];

        Assert::true(str_contains($url, 'destination=' . rawurlencode('Virtual Lane 3')));
        Assert::true(str_contains(
            $url,
            'waypoints=' . rawurlencode('Virtual Lane 1') . '%7C' . rawurlencode('Virtual Lane 2'),
        ));
        Assert::true(str_ends_with($url, '&travelmode=driving'));
    }

    public function aSingleStopHasNoWaypoints(): void
    {
        $url = RunRouteLegs::legs(['Virtual Lane 1'])[0]['url'];

        Assert::false(str_contains($url, 'waypoints'));
    }

    public function theLinkAddressesTheMapsDirectionsPage(): void
    {
        Assert::same(
            GoogleMapsLink::directionsVia(null, [], 'ZZ1 2AB'),
            'https://www.google.com/maps/dir/?api=1&destination=ZZ1%202AB&travelmode=driving',
        );
    }
}
