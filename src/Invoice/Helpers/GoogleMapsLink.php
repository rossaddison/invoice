<?php

declare(strict_types=1);

namespace App\Invoice\Helpers;

/**
 * Google Maps links, in one place: turn-by-turn directions to a destination
 * (for the van, such as a run's starting postcode or a house) and a
 * plain search (for a postcode cell in a grid). Both open the Maps app on a phone.
 */
final class GoogleMapsLink
{
    public const string DIRECTIONS_URL = 'https://www.google.com/maps/dir/?api=1&destination=';

    public const string SEARCH_URL = 'https://www.google.com/maps/search/?api=1&query=';

    /**
     * Directions by car to the destination (a postcode, an address, or "lat,long").
     */
    public static function directionsTo(string $destination): string
    {
        return self::DIRECTIONS_URL . rawurlencode($destination) . '&travelmode=driving';
    }

    /**
     * Directions by car through the waypoints, in order, to the destination. Without an origin Maps starts from where the
     * phone is. Each place is a postcode, an address, or "lat,long".
     *
     * @param list<string> $waypoints
     */
    public static function directionsVia(?string $origin, array $waypoints, string $destination): string
    {
        $url = 'https://www.google.com/maps/dir/?api=1';
        if (null !== $origin && '' !== $origin) {
            $url .= '&origin=' . rawurlencode($origin);
        }
        $url .= '&destination=' . rawurlencode($destination);
        if ([] !== $waypoints) {
            // the places are separated by a pipe, which is %7C once encoded
            $url .= '&waypoints=' . implode('%7C', array_map(rawurlencode(...), $waypoints));
        }
        return $url . '&travelmode=driving';
    }

    /**
     * A Maps search for the place (a postcode, an address).
     */
    public static function search(string $query): string
    {
        return self::SEARCH_URL . rawurlencode($query);
    }
}
