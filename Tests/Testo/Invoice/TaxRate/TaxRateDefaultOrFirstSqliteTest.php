<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\TaxRate;

use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Invoice\TaxRate\TaxRateRepository;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseManager;
use Cycle\ORM\EntityManager;
use Cycle\ORM\Factory;
use Cycle\ORM\Mapper\Mapper;
use Cycle\ORM\ORM;
use Cycle\ORM\Schema;
use Cycle\ORM\Select;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * Service products take the default tax rate, not the lowest id. Real
 * queries on in-memory SQLite, with virtual data.
 */
#[Test]
final class TaxRateDefaultOrFirstSqliteTest
{
    /**
     * @param list<array{string, bool}> $rates name and default, in id order
     */
    private function repository(array $rates): TaxRateRepository
    {
        $manager = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'sqlite']],
            'connections' => [
                'sqlite' => new SQLiteDriverConfig(
                    connection: new MemoryConnectionConfig(),
                ),
            ],
        ]));
        $db = $manager->database();
        $db->execute(
            'CREATE TABLE tax_rate (id INTEGER PRIMARY KEY, '
            . 'tax_rate_name TEXT, tax_rate_percent REAL, '
            . 'tax_rate_default INTEGER)',
        );
        foreach ($rates as $i => [$name, $default]) {
            $db->insert('tax_rate')->values([
                'id' => $i + 1,
                'tax_rate_name' => $name,
                'tax_rate_percent' => 0.0,
                'tax_rate_default' => $default ? 1 : 0,
            ])->run();
        }
        $columns = [
            'id' => 'id',
            'tax_rate_name' => 'tax_rate_name',
            'tax_rate_percent' => 'tax_rate_percent',
            'tax_rate_default' => 'tax_rate_default',
        ];
        $orm = new ORM(new Factory($manager), new Schema([
            'tax_rate' => [
                Schema::ENTITY => TaxRate::class,
                Schema::MAPPER => Mapper::class,
                Schema::DATABASE => 'default',
                Schema::TABLE => 'tax_rate',
                Schema::PRIMARY_KEY => 'id',
                Schema::COLUMNS => $columns,
                Schema::TYPECAST => [
                    'id' => 'int',
                    'tax_rate_percent' => 'float',
                    'tax_rate_default' => 'bool',
                ],
                Schema::RELATIONS => [],
            ],
        ]));

        return new TaxRateRepository(
            new Select($orm, TaxRate::class),
            new EntityWriter(new EntityManager($orm)),
        );
    }

    public function itPrefersTheRateMarkedAsDefault(): void
    {
        $rate = $this->repository([['Zero', false], ['Standard', true]])
            ->repoDefaultOrFirstQuery();

        Assert::same($rate?->getTaxRateName(), 'Standard');
    }

    public function itFallsBackToTheFirstRateWhenNoneIsDefault(): void
    {
        $rate = $this->repository([['Zero', false], ['Other', false]])
            ->repoDefaultOrFirstQuery();

        Assert::same($rate?->getTaxRateName(), 'Zero');
    }

    public function itReturnsNullWhenThereAreNoRates(): void
    {
        Assert::null($this->repository([])->repoDefaultOrFirstQuery());
    }
}
