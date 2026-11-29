<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * What one press of Generate Dwellings did across every ticked street: how many dwellings were made and how many were
 * already there, which dwellings to offer for linking, and the entries of the comma lists that are not house numbers.
 */
final readonly class DwellingGenerationRun
{
    /**
     * @param list<int> $dwellingIds every dwelling to offer for linking, made now or already there
     * @param list<string> $invalid entries that are not a house number, left out
     */
    public function __construct(
        public int $created = 0,
        public int $existing = 0,
        public array $dwellingIds = [],
        public array $invalid = [],
    ) {
    }
}
