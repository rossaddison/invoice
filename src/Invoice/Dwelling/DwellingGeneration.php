<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * What the Dwelling Generator did for one street (Family): the dwellings it made, the ones that were already there, and
 * the entries of the comma list that are not house numbers.
 */
final readonly class DwellingGeneration
{
    /**
     * @param list<int> $createdIds dwellings made now
     * @param list<int> $existingIds dwellings that already existed for those house numbers
     * @param list<string> $invalid entries that are not a house number, left out
     */
    public function __construct(
        public array $createdIds = [],
        public array $existingIds = [],
        public array $invalid = [],
    ) {
    }

    /** @return list<int> every dwelling to offer for linking, created or already there */
    public function allIds(): array
    {
        return [...$this->createdIds, ...$this->existingIds];
    }
}
