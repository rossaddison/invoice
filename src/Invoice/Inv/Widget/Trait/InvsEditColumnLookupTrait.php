<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget\Trait;

/**
 * The lookups behind the edit column's three per-row callbacks (icon, link and button attributes), extracted from
 * InvsColumnBuilder to stay within S1448 (at most 20 methods), the same technique as InvsDoNotSendColumnTrait.
 *
 * Each callback picks its answer from a small map keyed by read-only state, the `disable_read_only` setting and
 * the invoice's status. The map parameters are typed with `array-key` because PHP turns a literal `'0'` key into an
 * integer and Psalm reads the literal that way.
 */
trait InvsEditColumnLookupTrait
{
    /**
     * Reads $map[$ro][$dRO][$st], or the default when any key is missing.
     *
     * @param array<array-key, array<array-key, array<array-key, string>>> $map
     */
    private static function lookupString(array $map, string $ro, string $dRO, string $st, string $default): string
    {
        return $map[$ro][$dRO][$st] ?? $default;
    }

    /**
     * @param array<array-key, array<array-key, array<array-key, array<string, string>>>> $map
     * @param array<string, string> $default
     * @return array<string, string>
     */
    private static function lookupAttributes(array $map, string $ro, string $dRO, string $st, array $default): array
    {
        return $map[$ro][$dRO][$st] ?? $default;
    }
}
