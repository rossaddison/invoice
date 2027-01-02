<?php

declare(strict_types=1);

namespace App\Invoice\StreetCoordinates;

final readonly class StreetCoordinatesResult
{
    /**
     * @param list<string> $notFound postcodes postcodes.io did not know
     */
    public function __construct(
        public int $checked,
        public int $updated,
        public array $notFound,
    ) {
    }
}
