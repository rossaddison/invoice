<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Invoice\Inv\PullPointKml;
use App\Invoice\Inv\PullPointMap;
use App\Invoice\Inv\PullPointPin;
use Testo\Assert;
use Testo\Test;

/**
 * The pull point map file Google My Maps imports: well-formed KML, one numbered pin per pull point in run order,
 * longitude before latitude, and only the address in a label.
 */
#[Test]
final class PullPointKmlTest
{
    private const string NAMESPACE_URI = 'http://www.opengis.net/kml/2.2';

    private const string DESCRIPTION = '/k:kml/k:Document/k:description';

    /**
     * The text of every node an XPath query finds, after checking the file is well-formed XML.
     *
     * @return list<string>
     */
    private function values(string $kml, string $expression): array
    {
        $dom = new \DOMDocument();
        Assert::true('' !== $kml && $dom->loadXML($kml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('k', self::NAMESPACE_URI);
        $found = [];
        $nodes = $xpath->query($expression);
        if (false !== $nodes) {
            foreach ($nodes as $node) {
                if ($node instanceof \DOMNode) {
                    $found[] = $node->textContent;
                }
            }
        }
        return $found;
    }

    /** @param list<PullPointPin> $pins */
    private function kml(array $pins, int $withoutGps = 0, string $note = ''): string
    {
        return PullPointKml::build(new PullPointMap($pins, $withoutGps), 'Pull points', $note);
    }

    public function itIsWellFormedKmlWithTheDocumentNameAndNamespace(): void
    {
        $kml = $this->kml([new PullPointPin(1, '14 Elm Street, ZZ1 1AA', 51.5, -0.12)]);

        Assert::true(str_starts_with($kml, '<?xml version="1.0" encoding="UTF-8"?>'));
        Assert::same($this->values($kml, '/k:kml/k:Document/k:name'), ['Pull points']);
    }

    public function eachPullPointIsANumberedPlacemarkInTheOrderGiven(): void
    {
        $kml = $this->kml([
            new PullPointPin(1, '14 Elm Street, ZZ1 1AA', 51.5, -0.12),
            new PullPointPin(2, '3 Oak Road, ZZ1 1AB', 51.6, -0.2),
            new PullPointPin(3, '9 Pine Close, ZZ1 1AC', 51.7, -0.3),
        ]);

        Assert::same($this->values($kml, '//k:Placemark/k:name'), [
            '1. 14 Elm Street, ZZ1 1AA',
            '2. 3 Oak Road, ZZ1 1AB',
            '3. 9 Pine Close, ZZ1 1AC',
        ]);
    }

    public function coordinatesAreLongitudeThenLatitudeThenAltitudeWithAPointAndNoPadding(): void
    {
        $kml = $this->kml([
            new PullPointPin(1, 'A', 51.5, -0.12),
            new PullPointPin(2, 'B', 10.0, 100.0),
            new PullPointPin(3, 'C', 51.507351, -0.127758),
        ]);

        Assert::same($this->values($kml, '//k:Placemark/k:Point/k:coordinates'), [
            '-0.12,51.5,0',
            '100,10,0',
            '-0.127758,51.507351,0',
        ]);
    }

    public function aLabelWithMarkupCharactersStaysWellFormedAndKeepsItsText(): void
    {
        $kml = $this->kml([new PullPointPin(1, '1 O\'Neil & Sons <Row> "North"', 51.5, -0.12)]);

        Assert::same($this->values($kml, '//k:Placemark/k:name'), ['1. 1 O\'Neil & Sons <Row> "North"']);
    }

    public function pullPointsLeftOutAreSaidSoInTheDocumentDescription(): void
    {
        $kml = $this->kml([new PullPointPin(1, 'A', 51.5, -0.12)], 3, '3 pull points were left out.');

        Assert::same($this->values($kml, self::DESCRIPTION), ['3 pull points were left out.']);
    }

    public function thereIsNoDescriptionWhenNothingWasLeftOut(): void
    {
        $kml = $this->kml([new PullPointPin(1, 'A', 51.5, -0.12)], 0, 'unused note');

        Assert::same($this->values($kml, self::DESCRIPTION), []);
    }

    public function thereIsNoDescriptionWhenNoNoteWasGiven(): void
    {
        $kml = $this->kml([new PullPointPin(1, 'A', 51.5, -0.12)], 2);

        Assert::same($this->values($kml, self::DESCRIPTION), []);
    }

    public function itDrawsPinsOnlyAndNoRouteLine(): void
    {
        $kml = $this->kml([
            new PullPointPin(1, 'A', 51.5, -0.12),
            new PullPointPin(2, 'B', 51.6, -0.2),
        ]);

        Assert::same($this->values($kml, '//k:LineString | //k:Polygon'), []);
        Assert::same(count($this->values($kml, '//k:Placemark/k:Point')), 2);
    }

    public function itAnnouncesTheMimeTypeGoogleEarthUses(): void
    {
        Assert::same(PullPointKml::MIME_TYPE, 'application/vnd.google-earth.kml+xml; charset=UTF-8');
    }
}
