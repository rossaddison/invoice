<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

/**
 * One pull point on the downloadable map: its position in the run, an address label and its coordinates. The label is
 * the address only (house number, street, post code); a map file can be forwarded, so it never carries a client's name.
 */
final readonly class PullPointPin
{
    public function __construct(
        /** 1 for the first pull point in the run, 2 for the next, and so on. */
        public int $number,
        public string $label,
        public float $latitude,
        public float $longitude,
    ) {
    }
}
