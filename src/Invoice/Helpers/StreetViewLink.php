<?php

declare(strict_types=1);

namespace App\Invoice\Helpers;

/**
 * A link to Google Street View, and nothing else: no image is fetched or
 * stored, so there is no API key, no billing and no copy of Google's content.
 * The link opens in the browser. It is general on purpose: the place is a
 * pull point's saved meeting point, or a street's postcode, never a customer's
 * own address.
 *
 * Google's Street View link needs coordinates. Without them the link falls back
 * to a Maps search for the postcode, where the yellow person can be dragged
 * onto the road.
 */
final class StreetViewLink
{
    public const string PANORAMA_URL
        = 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=';

    /** '' when there is neither a usable position nor a postcode. */
    public static function at(
        ?float $latitude,
        ?float $longitude,
        ?string $postcode,
    ): string {
        if (self::usable($latitude, $longitude)) {
            return self::PANORAMA_URL
                . self::number((float) $latitude) . ','
                . self::number((float) $longitude);
        }
        $code = trim((string) $postcode);

        return $code === '' ? '' : GoogleMapsLink::search($code);
    }

    private static function usable(?float $latitude, ?float $longitude): bool
    {
        return $latitude !== null && $longitude !== null
            && is_finite($latitude) && is_finite($longitude)
            && abs($latitude) <= 90.0 && abs($longitude) <= 180.0;
    }

    /** Plain decimal, six places (about 10 cm), whatever the locale. */
    private static function number(float $value): string
    {
        $text = rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
