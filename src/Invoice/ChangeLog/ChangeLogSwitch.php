<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

/**
 * The off switch for the change log: CHANGE_LOG=0 (or false, off, no) in
 * .env. It is read from the environment, not the settings table, because
 * it decides how the ORM schema is built, before any setting can be read.
 * Absent or anything else means on.
 */
final class ChangeLogSwitch
{
    public const string ENV_KEY = 'CHANGE_LOG';

    private const array OFF = ['0', 'false', 'off', 'no'];

    /**
     * @param array<array-key, bool|int|float|string|array|object|null> $env
     *     normally $_ENV
     */
    public static function isOn(array $env): bool
    {
        $set = is_string($env[self::ENV_KEY] ?? null);
        $word = $set ? strtolower(trim($env[self::ENV_KEY])) : '';

        return !in_array($word, self::OFF, true);
    }
}
