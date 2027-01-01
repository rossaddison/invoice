<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\ORM\SchemaInterface;

/**
 * Attaches the shared ChangeLogListener to the chosen tables of the compiled
 * ORM schema, so no entity has to declare it and a table added tomorrow is
 * logged without anyone remembering to. Done on the schema as it is read
 * (after the cached runtime/schema.php), so the cache never needs
 * rebuilding for this.
 */
final class ChangeLogSchema
{
    /**
     * @param array<array-key, mixed> $schema
     * @param list<string> $roles the only tables to log
     * @return array<array-key, mixed>
     */
    public static function withListeners(
        array $schema,
        array $roles = ChangeLogMasker::LOGGED_ROLES,
    ): array
    {
        foreach ($schema as $role => $definition) {
            if (!is_string($role) || !is_array($definition)) {
                continue;
            }
            if (!in_array($role, $roles, true)) {
                continue;
            }
            $listeners = is_array($definition[SchemaInterface::LISTENERS] ?? null)
                ? $definition[SchemaInterface::LISTENERS]
                : [];
            $listeners[] = [
                ChangeLogListener::class,
                ['primaryKey' => self::primaryKey($definition)],
            ];
            $definition[SchemaInterface::LISTENERS] = $listeners;
            $schema[$role] = $definition;
        }
        return $schema;
    }
    /**
     * @param array<array-key, mixed> $definition
     */
    private static function primaryKey(array $definition): string
    {
        $pk = SchemaInterface::PRIMARY_KEY;
        if (is_string($definition[$pk] ?? null)) {
            return $definition[$pk];
        }
        if (is_array($definition[$pk] ?? null)) {
            return is_string($definition[$pk][0] ?? null)
                ? $definition[$pk][0]
                : 'id';
        }
        return 'id';
    }
}
