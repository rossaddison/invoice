<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

/**
 * The seeds a chain test runs.
 *
 * Normally each test class uses its own fixed list, so every run is the
 * same. The chain workflow sets CHAIN_SEEDS (comma separated whole
 * numbers) to run other seeds, and prints them, so a failure found on a
 * random seed can be replayed by setting the same variable.
 */
final class ChainSeeds
{
    private const string VARIABLE = 'CHAIN_SEEDS';

    /**
     * @param list<int> $fixed the class's own seeds
     * @return list<int>
     */
    public static function from(array $fixed): array
    {
        $text = getenv(self::VARIABLE);
        if (false === $text || '' === trim($text)) {
            return $fixed;
        }
        $seeds = [];
        foreach (explode(',', $text) as $part) {
            $part = trim($part);
            if ('' !== $part && ctype_digit($part)) {
                $seeds[] = (int) $part;
            }
        }
        return [] === $seeds ? $fixed : $seeds;
    }
}
