<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Invoice\Dwelling\DwellingForm;
use App\Invoice\Dwelling\DwellingMapsPicker;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Google Maps link and paste box under Latitude and Longitude on the
 * dwelling form. Virtual data only.
 */
#[Test]
final class DwellingMapsPickerTest
{
    private function translator(): TranslatorInterface
    {
        $words = [
            'dwelling.maps.paste' => 'Right click on {location_icon}, then <paste>',
            'location' => 'Location',
        ];
        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $key): string => $words[$key] ?? $key,
        );

        return $translator;
    }

    private function html(): string
    {
        return DwellingMapsPicker::html(new DwellingForm(), $this->translator());
    }

    public function theLabelShowsTheLocationTabIconWhereTheMessageAsksForIt(): void
    {
        $label = DwellingMapsPicker::labelHtml($this->translator());

        Assert::same(
            $label,
            'Right click on <i class="bi bi-geo-alt" aria-hidden="true"></i>, '
            . 'then &lt;paste&gt;',
        );
    }

    public function aScreenReaderGetsTheWordInPlaceOfTheIcon(): void
    {
        $html = $this->html();

        Assert::true(str_contains(
            $html,
            'aria-label="Right click on Location, then &lt;paste&gt;"',
        ));
    }

    public function theLinkOpensGoogleMapsAtTheSavedPosition(): void
    {
        $url = DwellingMapsPicker::linkUrl(51.5, -0.12, 'ZZ1 1AA');

        Assert::same(
            $url,
            'https://www.google.com/maps/search/?api=1&query=51.5%2C-0.12',
        );
    }

    public function withoutAPositionTheLinkSearchesThePostcode(): void
    {
        $url = DwellingMapsPicker::linkUrl(null, null, ' ZZ1 1AA ');

        Assert::same(
            $url,
            'https://www.google.com/maps/search/?api=1&query=ZZ1%201AA',
        );
    }

    public function withNeitherTheLinkOpensGoogleMaps(): void
    {
        Assert::same(
            DwellingMapsPicker::linkUrl(null, null, ''),
            'https://www.google.com/maps',
        );
        Assert::same(
            DwellingMapsPicker::linkUrl(51.5, null, null),
            'https://www.google.com/maps',
        );
    }

    public function theLinkOpensInANewTabWithoutHandingOverTheOpener(): void
    {
        $found = preg_match('/<a [^>]*>/', $this->html(), $anchor);

        Assert::same($found, 1);
        Assert::true(str_contains($anchor[0], 'href="https://www.google.com/maps"'));
        Assert::true(str_contains($anchor[0], 'target="_blank"'));
        Assert::true(str_contains($anchor[0], 'rel="noopener noreferrer"'));
        Assert::true(str_contains($this->html(), 'dwelling.maps.open'));
    }

    public function thePasteBoxNamesTheFieldsItFillsAndItsWords(): void
    {
        $html = $this->html();

        Assert::true(str_contains($html, 'data-maps-paste="1"'));
        Assert::true(str_contains($html, 'data-latitude-target="dwelling_latitude"'));
        Assert::true(str_contains($html, 'data-longitude-target="dwelling_longitude"'));
        Assert::true(str_contains($html, 'data-status-target="dwelling_maps_status"'));
        Assert::true(str_contains($html, 'data-msg-done="dwelling.maps.paste.done"'));
        Assert::true(str_contains($html, 'data-msg-bad="dwelling.maps.paste.bad"'));
        Assert::true(str_contains($html, 'id="dwelling_maps_status"'));
        Assert::true(str_contains($html, 'for="dwelling_maps_paste"'));
    }

    public function theLinkTellsTheScriptWhichPostcodeToUse(): void
    {
        $html = $this->html();

        Assert::true(str_contains($html, 'data-search-from="dwelling_postcode"'));
        Assert::true(str_contains($html, 'data-has-coordinates="0"'));
        Assert::true(str_contains($html, 'data-empty-href="https://www.google.com/maps"'));
    }
}
