<?php

declare(strict_types=1);

namespace App\Invoice\StreetCoordinates;

use App\Invoice\Family\FamilyRepository;

/**
 * Gives each street with a postcode the coordinates of that postcode, so a
 * Street View link can open at the start of the street. A street that has
 * coordinates is left alone unless $force is set.
 */
final class StreetCoordinatesFiller
{
    public function __construct(
        private readonly FamilyRepository $families,
        private readonly PostcodesIoLookup $lookup,
    ) {
    }

    public function fill(bool $force, bool $dryRun): StreetCoordinatesResult
    {
        $wanted = [];
        foreach ($this->families->repoStreetsWithPostcode() as $street) {
            $has = $street->getLatitude() !== null
                && $street->getLongitude() !== null;
            if ($force || !$has) {
                $wanted[] = $street;
            }
        }
        $postcodes = [];
        foreach ($wanted as $street) {
            $code = PostcodesIoLookup::normalise((string) $street->getPostcode());
            $postcodes[$code] = true;
        }
        $list = array_map('strval', array_keys($postcodes));
        $found = $this->lookup->lookup($list);
        $updated = 0;
        $missing = [];
        foreach ($wanted as $street) {
            $code = PostcodesIoLookup::normalise((string) $street->getPostcode());
            if (!isset($found[$code])) {
                $missing[$code] = $code;
                continue;
            }
            $updated++;
            if (!$dryRun) {
                $street->setCoordinates($found[$code][0], $found[$code][1]);
                $this->families->save($street);
            }
        }

        return new StreetCoordinatesResult(
            count($wanted),
            $updated,
            array_values($missing),
        );
    }
}
