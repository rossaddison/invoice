<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Invoice\Inv\HomeCareCardData;
use App\Invoice\Inv\Widget\HomeCareCardHtml;
use App\Invoice\Inv\Widget\HomeCareCardLabels;
use Testo\Assert;
use Testo\Test;

/**
 * One card on the HomeCare invoice index: the four dwelling fields, and the map and GPS buttons.
 */
#[Test]
final class HomeCareCardHtmlTest
{
    private function labels(): HomeCareCardLabels
    {
        return new HomeCareCardLabels(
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
    }

    private function card(HomeCareCardData $data): string
    {
        return HomeCareCardHtml::card($data, $this->labels(), '/inv/view/9', '/dwelling/set-gps', 'tok');
    }

    private function house(bool $pullPoint, bool $hasGps, string $destination = '12A Elm Street, ZZ11AA'): HomeCareCardData
    {
        return new HomeCareCardData(
            invId: 9,
            invNumber: 'INV-9',
            dwellingId: 5,
            street: 'Elm Street',
            houseNumber: '12A',
            postcode: 'ZZ11AA',
            pullPoint: $pullPoint,
            hasGps: $hasGps,
            destination: $destination,
        );
    }

    public function aHouseShowsItsPostcodeStreetAndHouseNumber(): void
    {
        $html = $this->card($this->house(false, false));

        Assert::true(str_contains($html, 'ZZ11AA'));
        Assert::true(str_contains($html, 'Elm Street'));
        Assert::true(str_contains($html, '12A'));
        Assert::true(str_contains($html, 'Postcode'));
        Assert::true(str_contains($html, 'Street'));
        Assert::true(str_contains($html, 'House Number'));
    }

    public function anEmptyFieldShowsTheNotSetTextInRedInsteadOfBlank(): void
    {
        $html = $this->card(new HomeCareCardData(9, 'INV-9', 5, '', '42A', 'ZZ1 1AA'));

        Assert::same(substr_count($html, 'Not set'), 1);
        Assert::true(str_contains($html, 'text-danger'));
        Assert::true(str_contains($html, 'ZZ1 1AA'));
        Assert::true(str_contains($html, '42A'));
    }

    public function aFieldThatHasAValueIsNotMarkedNotSet(): void
    {
        $html = $this->card($this->house(false, false));

        Assert::false(str_contains($html, 'Not set'));
        Assert::false(str_contains($html, 'text-danger'));
    }

    public function aHouseThatIsNotAPullPointHasNoBadgeAndNoGpsButton(): void
    {
        $html = $this->card($this->house(false, false));

        Assert::false(str_contains($html, 'Pull point'));
        Assert::false(str_contains($html, 'data-dwelling-gps'));
        Assert::false(str_contains($html, 'border-warning'));
    }

    public function everyHouseHasAMapLinkToItsAddressWhenThereAreNoCoordinates(): void
    {
        $html = $this->card($this->house(false, false));

        Assert::true(str_contains($html, 'https://www.google.com/maps/dir/?api=1&amp;destination=12A%20Elm%20Street%2C%20ZZ11AA'));
        Assert::true(str_contains($html, 'target="_blank"'));
    }

    public function theMapLinkUsesTheCoordinatesWhenTheyAreKnown(): void
    {
        $html = $this->card($this->house(true, true, '51.5,-0.12'));

        Assert::true(str_contains($html, 'destination=51.5%2C-0.12'));
    }

    public function aHouseWithNothingToNavigateToHasNoMapLink(): void
    {
        $html = $this->card(new HomeCareCardData(9, 'INV-9', 5));

        Assert::false(str_contains($html, 'google.com/maps'));
    }

    public function aPullPointShowsTheBadgeAndASetGpsButtonWhenItHasNoCoordinates(): void
    {
        $html = $this->card($this->house(true, false));

        Assert::true(str_contains($html, 'badge'));
        Assert::true(str_contains($html, '📍 Pull point'));
        Assert::true(str_contains($html, 'data-dwelling-gps="1"'));
        Assert::true(str_contains($html, 'data-has-gps="0"'));
        Assert::true(str_contains($html, '📡 Set GPS'));
        Assert::false(str_contains($html, '🔄'));
    }

    public function aPullPointWithCoordinatesShowsARefreshButton(): void
    {
        $html = $this->card($this->house(true, true, '51.5,-0.12'));

        Assert::true(str_contains($html, 'data-has-gps="1"'));
        Assert::true(str_contains($html, '🔄 Refresh GPS'));
        Assert::false(str_contains($html, '📡'));
    }

    public function theGpsButtonCarriesWhatTheScriptNeedsAndTheWordsToShow(): void
    {
        $html = $this->card($this->house(true, true, '51.5,-0.12'));

        Assert::true(str_contains($html, 'data-gps-url="/dwelling/set-gps"'));
        Assert::true(str_contains($html, 'data-dwelling-id="5"'));
        Assert::true(str_contains($html, 'data-csrf="tok"'));
        Assert::true(str_contains($html, 'data-gps-confirm="Replace?"'));
        // data-confirm is asked on every click by data-actions.ts: twice
        Assert::false(str_contains($html, ' data-confirm='));
        Assert::true(str_contains($html, 'data-msg-reading="Reading"'));
        Assert::true(str_contains($html, 'data-msg-denied="Denied"'));
        Assert::true(str_contains($html, 'data-msg-unavailable="Unavailable"'));
        Assert::true(str_contains($html, 'data-msg-unsupported="Unsupported"'));
        Assert::true(str_contains($html, 'data-msg-network="Offline"'));
        Assert::true(str_contains($html, 'data-label-refresh="Refresh GPS"'));
        Assert::true(str_contains($html, 'data-gps-status'));
    }

    public function theDwellingListGetsTheSameButtonForOneDwelling(): void
    {
        $labels = $this->labels();
        $set = HomeCareCardHtml::gpsControl(7, false, $labels, '/u', 'tok');
        $refresh = HomeCareCardHtml::gpsControl(7, true, $labels, '/u', 'tok');

        Assert::true(str_contains($set, 'data-dwelling-id="7"'));
        Assert::true(str_contains($set, 'data-has-gps="0"'));
        Assert::true(str_contains($set, '📡 Set GPS'));
        Assert::true(str_contains($set, 'data-gps-status'));
        Assert::true(str_contains($refresh, 'data-has-gps="1"'));
        Assert::true(str_contains($refresh, '🔄 Refresh GPS'));
    }

    public function aPullPointCardHasNoGpsButtonWhenGpsIsNotEnabled(): void
    {
        $html = HomeCareCardHtml::card($this->house(true, false), $this->labels(), '/inv/view/9', '/dwelling/set-gps', 'tok', false);

        Assert::true(str_contains($html, 'Pull point'));
        Assert::false(str_contains($html, 'data-dwelling-gps'));
    }

    public function theWholeCardOpensTheInvoice(): void
    {
        $html = $this->card($this->house(false, false));

        Assert::true(str_contains($html, 'href="/inv/view/9"'));
        Assert::true(str_contains($html, 'stretched-link'));
        Assert::true(str_contains($html, 'View INV-9'));
    }

    public function dwellingTextIsEscaped(): void
    {
        $data = new HomeCareCardData(9, 'INV-9', 5, '<script>x</script>', '1"2', 'A&B');

        $html = $this->card($data);

        Assert::false(str_contains($html, '<script>'));
        Assert::true(str_contains($html, '&lt;script&gt;'));
        Assert::true(str_contains($html, 'A&amp;B'));
    }

    public function anInvoiceWithNoDwellingShowsOnlyItsNumber(): void
    {
        $html = $this->card(new HomeCareCardData(9, 'INV-9'));

        Assert::true(str_contains($html, 'View INV-9'));
        Assert::true(str_contains($html, 'href="/inv/view/9"'));
        Assert::false(str_contains($html, 'Postcode'));
        Assert::false(str_contains($html, 'data-dwelling-gps'));
        Assert::false(str_contains($html, 'google.com/maps'));
    }

    public function theNoDwellingHeadingSpansTheRow(): void
    {
        $html = HomeCareCardHtml::noDwellingHeading($this->labels());

        Assert::true(str_contains($html, 'col-12'));
        Assert::true(str_contains($html, 'No dwelling'));
    }
}
