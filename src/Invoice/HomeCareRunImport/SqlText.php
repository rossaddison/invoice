<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareRunImport;

/** The small pieces of SQL text the run import writes: literals and postcodes. */
final class SqlText
{
    /** "ZZ1 3NL" is stored as "ZZ13NL". */
    public static function compact(?string $postcode): ?string
    {
        return null === $postcode
            ? null
            : strtoupper(str_replace(' ', '', $postcode));
    }

    /** A SQL string literal, or NULL when there is no value. */
    public static function orNull(?string $value): string
    {
        return null === $value ? 'NULL' : self::q($value);
    }

    /** A SQL string literal. */
    public static function q(string $value): string
    {
        return "'" . str_replace(['\\', "'"], ['\\\\', "''"], $value) . "'";
    }
}
