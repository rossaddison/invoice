<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use DateTimeInterface;
use Stringable;

/**
 * Decides which tables are logged and keeps secrets out of the log: the
 * log is read by other administrators, so a password, token or API key
 * must never be stored in it, only the fact that it changed.
 */
final class ChangeLogMasker
{
    public const string MASK = '********';

    private const string SETTING_ROLE = 'setting';
    private const string SETTING_KEY = 'setting_key';
    private const string SETTING_VALUE = 'setting_value';
    private const string SECRET_NAME =
        '/pass|secret|token|api_?key|url_?key|hash|salt|private|credential'
        . '|otp|tfa/i';

    /**
     * The only tables that are logged: the run (streets and their
     * categories, the houses on them) and the invoices. Every other table
     * has no listener at all, so it costs nothing. Add a role here to log
     * another table; it is picked up without rebuilding the schema cache.
     *
     * @var list<string>
     */
    public const array LOGGED_ROLES = [
        'categoryPrimary', 'categorySecondary', 'family', 'dwelling', 'inv',
    ];

    /**
     * @param array<string, bool|int|float|string|array|object|null> $row
     *     the whole record, for context
     * @param array<string, bool|int|float|string|array|object|null> $values
     * @return array<string, bool|int|float|string|null>
     */
    public static function mask(
        string $role,
        array $row,
        array $values,
    ): array {
        $masked = [];
        foreach ($values as $field => $value) {
            $secret = self::isSecret($role, $row, $field);
            $masked[$field] = $secret && $value !== null
                ? self::MASK
                : self::scalar($value);
        }
        return $masked;
    }

    /**
     * @param array<string, bool|int|float|string|array|object|null> $row
     */
    private static function isSecret(
        string $role,
        array $row,
        string $field,
    ): bool {
        if ($role === self::SETTING_ROLE && $field === self::SETTING_VALUE) {
            $key = $row[self::SETTING_KEY] ?? '';
            return is_string($key) && self::looksSecret($key);
        }
        return self::looksSecret($field);
    }

    private static function looksSecret(string $name): bool
    {
        return preg_match(self::SECRET_NAME, $name) === 1;
    }

    private static function scalar(
        bool|int|float|string|array|object|null $value,
    ): bool|int|float|string|null
    {
        return match (true) {
            $value === null, is_scalar($value) => $value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            $value instanceof Stringable => (string) $value,
            default => '[' . get_debug_type($value) . ']',
        };
    }
}
