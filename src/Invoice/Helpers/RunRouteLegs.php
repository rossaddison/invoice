<?php

declare(strict_types=1);

namespace App\Invoice\Helpers;

/**
 * A run's streets, in their street order, split into Google Maps routes ("legs") a phone can open. Google Maps takes a
 * limited number of stops in one directions link, so the run is cut into legs of STOPS_PER_LEG stops. Each leg after the
 * first starts where the one before ended; the first leg starts at the phone's own location.
 */
final class RunRouteLegs
{
    /** The last stop is the destination and the ones before it are waypoints. */
    public const int STOPS_PER_LEG = 9;

    /**
     * One stop for Google Maps: the street name and its postcode (a UK postcode is stored without its space: AB12CD
     * becomes AB1 2CD). A street without a postcode is the name alone; a street without a name is no stop ('').
     */
    public static function stop(?string $streetName, ?string $postcode): string
    {
        $name = trim($streetName ?? '');
        if ('' === $name) {
            return '';
        }
        $code = self::formatPostcode($postcode);
        return '' === $code ? $name : $name . ', ' . $code;
    }

    /**
     * A postcode as it is written: upper case, with the space before the last three characters that the stored form
     * leaves out (AB12CD becomes AB1 2CD). '' for none. A code too short to have an inward part keeps no space.
     */
    public static function formatPostcode(?string $postcode): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', $postcode ?? '') ?? '');
        if (strlen($code) >= 5) {
            $code = substr($code, 0, -3) . ' ' . substr($code, -3);
        }

        return $code;
    }

    /**
     * @param list<string> $stops the stops in order; blank ones are left out
     * @param string|null $origin where the first leg starts (a run's starting postcode); null = the phone's own location
     *
     * @return list<array{url: string, first: int, last: int}> each leg's Google Maps link and the numbers (1-based, among
     *                                                          the stops) of its first and last stop
     */
    public static function legs(array $stops, ?string $origin = null, int $stopsPerLeg = self::STOPS_PER_LEG): array
    {
        $stops = array_values(array_filter($stops, static fn (string $stop): bool => '' !== trim($stop)));
        $stopsPerLeg = max(1, $stopsPerLeg);
        $legs = [];
        foreach (array_chunk($stops, $stopsPerLeg) as $index => $chunk) {
            $destination = array_pop($chunk);
            $legOrigin = $index > 0 ? $stops[$index * $stopsPerLeg - 1] : $origin;
            $legs[] = [
                'url'   => GoogleMapsLink::directionsVia($legOrigin, $chunk, $destination),
                'first' => $index * $stopsPerLeg + 1,
                'last'  => $index * $stopsPerLeg + count($chunk) + 1,
            ];
        }
        return $legs;
    }
}
