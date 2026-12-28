<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use App\Infrastructure\Persistence\Family\Family;

/**
 * The street choices of a filter drop-down, each street followed by its
 * category primary (the day) and category secondary (the run), so the same
 * street on the monthly and the bi-monthly run can be told apart:
 * "Sample Way · Monthly day · ZZ1 2". A part that is not known is left out.
 */
final class FamilyFilterLabels
{
    public const string SEPARATOR = ' · ';

    /**
     * @param iterable<array-key, array|object> $families
     * @param array<array-key, string> $primaryNames category primary id => name
     * @param array<array-key, string> $secondaryNames category secondary id => name
     *
     * @return array<int, string> family id => label, the same street's runs together
     */
    public static function build(
        iterable $families,
        array $primaryNames,
        array $secondaryNames,
    ): array {
        $labels = [];
        foreach ($families as $family) {
            if ($family instanceof Family && $family->hasIdentity()) {
                $labels[$family->reqId()] = self::label(
                    $family,
                    $primaryNames,
                    $secondaryNames,
                );
            }
        }
        asort($labels, SORT_NATURAL | SORT_FLAG_CASE);

        return $labels;
    }

    /**
     * @param array<array-key, string> $primaryNames
     * @param array<array-key, string> $secondaryNames
     */
    private static function label(
        Family $family,
        array $primaryNames,
        array $secondaryNames,
    ): string {
        $primary = $primaryNames[$family->getCategoryPrimaryId() ?? 0] ?? '';
        $secondary = $secondaryNames[$family->getCategorySecondaryId() ?? 0] ?? '';
        $parts = [$family->getFamilyName() ?? '', $primary, $secondary];

        return implode(self::SEPARATOR, array_filter($parts, 'strlen'));
    }
}
