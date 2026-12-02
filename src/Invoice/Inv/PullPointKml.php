<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

use XMLWriter;

/**
 * Writes the pull points as a KML file, which Google My Maps imports (My Maps, Import, upload the file) and Google Earth
 * opens. One placemark per pull point, in run order, numbered and labelled with the address only; no route line. KML puts
 * longitude before latitude.
 *
 * When some pull points were left out for want of coordinates, the document says so in its description, so a map with
 * fewer pins than expected is not a silent surprise.
 */
final class PullPointKml
{
    public const string MIME_TYPE = 'application/vnd.google-earth.kml+xml; charset=UTF-8';

    /**
     * @param string $title the document's (and so the map's) name
     * @param string $leftOutNote the description to give when pull points were left out; '' for none
     */
    public static function build(PullPointMap $map, string $title, string $leftOutNote = ''): string
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('kml');
        $xml->writeAttribute('xmlns', 'http://www.opengis.net/kml/2.2');
        $xml->startElement('Document');
        $xml->writeElement('name', $title);
        if ($map->withoutGps > 0 && $leftOutNote !== '') {
            $xml->writeElement('description', $leftOutNote);
        }
        foreach ($map->pins as $pin) {
            $xml->startElement('Placemark');
            $xml->writeElement('name', $pin->number . '. ' . $pin->label);
            $xml->startElement('Point');
            // KML wants "longitude,latitude,altitude"; a float is written with a point, whatever the locale
            $xml->writeElement('coordinates', self::number($pin->longitude) . ',' . self::number($pin->latitude) . ',0');
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
    }
}
