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
 *
 * Input is all or nothing: if any entry is not a whole number of at most
 * ten digits, the fixed list is used, so a typo never runs a smaller set
 * than was asked for.
 */
final class ChainSeeds
{
    private const string VARIABLE = 'CHAIN_SEEDS';

    /** Cheap length guard; the PHP_INT_MAX check below covers 32-bit PHP. */
    private const int MAX_DIGITS = 10;

    /**
     * @param list<int> $fixed the class's own seeds
     * @return list<int>
     */
    public static function from(array $fixed): array
    {
        return self::parse(getenv(self::VARIABLE), $fixed);
    }

    /**
     * True when CHAIN_SEEDS replaces the fixed lists. The fixed seeds are
     * chosen so that known divergences appear; other seeds may have none.
     */
    public static function overridden(): bool
    {
        return [] !== self::parse(getenv(self::VARIABLE), []);
    }

    /**
     * @param list<int> $fixed
     * @return list<int>
     */
    public static function parse(string|false $text, array $fixed): array
    {
        if (false === $text || '' === trim($text)) {
            return $fixed;
        }
        $seeds = [];
        foreach (explode(',', $text) as $part) {
            $part = trim($part);
            if (!self::isSeed($part)) {
                return $fixed;
            }
            $seeds[] = (int) $part;
        }
        return $seeds;
    }

    private static function isSeed(string $part): bool
    {
        return ctype_digit($part)
            && strlen($part) <= self::MAX_DIGITS
            && (float) $part <= (float) PHP_INT_MAX;
    }
}
