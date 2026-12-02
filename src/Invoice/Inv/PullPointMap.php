<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

/**
 * The pull points of the invoice index's current filter, ready for a map: the ones with coordinates, in run order, and
 * how many were left out because no one has set their GPS yet.
 */
final readonly class PullPointMap
{
    /**
     * @param list<PullPointPin> $pins
     */
    public function __construct(
        public array $pins,
        public int $withoutGps = 0,
    ) {
    }

    public function withGps(): int
    {
        return count($this->pins);
    }
}
