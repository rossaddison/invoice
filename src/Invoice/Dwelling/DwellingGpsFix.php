<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * A GPS reading sent from an admin's phone standing at a pull point, checked before it is allowed to replace
 * a Dwelling's coordinates. The map link and the run sheet PDF use these coordinates, so a poor or nonsense
 * reading would send every later run to the wrong place: it is refused instead.
 */
final readonly class DwellingGpsFix
{
    /** The worst accuracy, in metres, the phone may report for the reading to be saved. */
    public const float MAX_ACCURACY_METRES = 30.0;

    private function __construct(
        public float $latitude,
        public float $longitude,
        public float $accuracy,
    ) {
    }

    /**
     * @param array<array-key, mixed> $body the posted fields `latitude`, `longitude` and `accuracy` (metres)
     */
    public static function parse(array $body): self|DwellingGpsRefusal
    {
        $latitude = self::number($body['latitude'] ?? null);
        $longitude = self::number($body['longitude'] ?? null);
        $accuracy = self::number($body['accuracy'] ?? null);
        $refusal = self::refusal($latitude, $longitude, $accuracy);
        if (null !== $refusal || null === $latitude || null === $longitude || null === $accuracy) {
            return $refusal ?? DwellingGpsRefusal::Invalid;
        }
        // six decimal places is about a tenth of a metre, more than any phone can honestly report
        return new self(round($latitude, 6), round($longitude, 6), $accuracy);
    }

    /**
     * Why the reading is not good enough, or null when it is.
     */
    private static function refusal(?float $latitude, ?float $longitude, ?float $accuracy): ?DwellingGpsRefusal
    {
        if (null === $latitude || null === $longitude || null === $accuracy || $accuracy <= 0.0) {
            return DwellingGpsRefusal::Invalid;
        }
        $offTheGlobe = $latitude < -90.0 || $latitude > 90.0 || $longitude < -180.0 || $longitude > 180.0;
        // exactly 0,0 is what a phone reports when it has no fix at all
        if ($offTheGlobe || ($latitude === 0.0 && $longitude === 0.0)) {
            return DwellingGpsRefusal::Invalid;
        }
        return $accuracy > self::MAX_ACCURACY_METRES ? DwellingGpsRefusal::TooInaccurate : null;
    }

    private static function number(mixed $value): ?float
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            return null;
        }
        $number = (float) $value;
        return is_finite($number) ? $number : null;
    }
}
