<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeLogFacets;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseManager;
use Testo\Assert;
use Testo\Test;

/**
 * The filter menus list only what is in the log. Virtual in-memory table.
 */
#[Test]
final class ChangeLogFacetsTest
{
    public function theMenusListEachPersonAndTableOnce(): void
    {
        $database = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'sqlite']],
            'connections' => [
                'sqlite' => new SQLiteDriverConfig(
                    connection: new MemoryConnectionConfig(),
                ),
            ],
        ]))->database();
        $database->execute(
            'CREATE TABLE change_log (id INTEGER PRIMARY KEY AUTOINCREMENT,'
            . ' user_id INTEGER, entity_role TEXT)',
        );
        foreach ([[5, 'family'], [2, 'dwelling'], [5, 'family'], [null, 'inv']] as $row) {
            $database->insert('change_log')->values([
                'user_id' => $row[0], 'entity_role' => $row[1],
            ])->run();
        }

        $facets = new ChangeLogFacets($database);

        Assert::same($facets->userIds(), [2, 5]);
        Assert::same($facets->roles(), ['dwelling', 'family', 'inv']);
    }
}
