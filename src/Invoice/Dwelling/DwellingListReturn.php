<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * The state of the dwelling list as the query values that put it back: the
 * street filter, the Active/Inactive/All choice, the pull-point-only choice
 * (?pull_point=1) and the page. It is carried from the list to a dwelling's
 * edit page and, after the save, back to the list, so the person returns to
 * the same street, choices and page they came from.
 *
 * Only values that differ from the list's default are kept (every street,
 * active, not pull points only, page 1), so a plain list gives an empty array
 * and a plain address.
 */
final readonly class DwellingListReturn
{
    /** The query key of the pull-points-only choice, and the value for on. */
    public const string PULL_POINT_PARAM = 'pull_point';

    public const string PULL_ON = '1';

    /**
     * @return array<string, string>
     */
    public static function build(
        int $familyId,
        DwellingStatusFilter $status,
        int $page,
        bool $pullPointsOnly = false,
    ): array {
        $query = [];
        if ($familyId > 0) {
            $query['family_id'] = (string) $familyId;
        }
        $query += $status->query();
        if ($pullPointsOnly) {
            $query[self::PULL_POINT_PARAM] = self::PULL_ON;
        }
        if ($page > 1) {
            $query['page'] = (string) $page;
        }

        return $query;
    }

    /**
     * Reads the same four values back from a request's query, ignoring anything
     * that is not a plain number (or, for active, the "0" of the inactive list
     * or the "all" of every dwelling; for pull_point, exactly "1").
     *
     * @param array<array-key, mixed> $queryParams
     *
     * @return array<string, string>
     */
    public static function fromQueryParams(array $queryParams): array
    {
        return self::build(
            self::positiveInt($queryParams['family_id'] ?? null),
            DwellingStatusFilter::fromQuery($queryParams['active'] ?? null),
            self::positiveInt($queryParams['page'] ?? null),
            self::pullPointsOnly($queryParams),
        );
    }

    /**
     * Whether the list is asked for only the pull points (?pull_point=1).
     *
     * @param array<array-key, mixed> $queryParams
     */
    public static function pullPointsOnly(array $queryParams): bool
    {
        return self::PULL_ON === ($queryParams[self::PULL_POINT_PARAM] ?? null);
    }

    private static function positiveInt(mixed $value): int
    {
        return is_string($value) && ctype_digit($value) ? (int) $value : 0;
    }
}
