<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\ChangeLog\ChangeLogActor;
use App\Invoice\ChangeLog\ChangeLogFilter;
use App\Invoice\ChangeLog\ChangeLogRepository;
use App\User\UserService;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use Cycle\ORM\Factory;
use Cycle\ORM\Mapper\Mapper;
use Cycle\ORM\ORM;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use Cycle\ORM\Select;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\CurrentRoute;

/**
 * The read side of the log on a virtual in-memory table, and the lookup of
 * who and where that the writer uses.
 */
#[Test]
final class ChangeLogRepositoryTest
{
    /**
     * @return array{ChangeLogRepository, DatabaseInterface}
     */
    private function rig(): array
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
        $database = $manager->database();
        $database->execute(
            'CREATE TABLE change_log (id INTEGER PRIMARY KEY AUTOINCREMENT,'
            . ' changed_at TEXT, user_id INTEGER, action TEXT,'
            . ' entity_role TEXT, entity_id TEXT, route TEXT, changes TEXT,'
            . ' reverted_at TEXT, reverted_by_user_id INTEGER)',
        );
        $columns = [
            'id' => 'id', 'changed_at' => 'changed_at', 'user_id' => 'user_id',
            'action' => 'action', 'entity_role' => 'entity_role',
            'entity_id' => 'entity_id', 'route' => 'route',
            'changes' => 'changes', 'reverted_at' => 'reverted_at',
            'reverted_by_user_id' => 'reverted_by_user_id',
        ];
        $orm = new ORM(new Factory($manager), new Schema([
            ChangeLog::class => [
                SchemaInterface::ENTITY => ChangeLog::class,
                SchemaInterface::MAPPER => Mapper::class,
                SchemaInterface::DATABASE => 'default',
                SchemaInterface::TABLE => 'change_log',
                SchemaInterface::PRIMARY_KEY => 'id',
                SchemaInterface::COLUMNS => $columns,
                SchemaInterface::TYPECAST => [
                    'id' => 'int', 'user_id' => 'int', 'changed_at' => 'datetime',
                    'reverted_at' => 'datetime', 'reverted_by_user_id' => 'int',
                ],
                SchemaInterface::SCHEMA => [],
                SchemaInterface::RELATIONS => [],
            ],
        ]));

        $select = new Select($orm, ChangeLog::class);

        return [new ChangeLogRepository($select), $database];
    }

    /**
     * @param array<string, string|int|null> $more
     */
    private function add(
        DatabaseInterface $database,
        string $at,
        int $user,
        string $role,
        array $more = [],
    ): void {
        $base = [
            'changed_at' => $at,
            'user_id' => $user,
            'action' => 'update',
            'entity_role' => $role,
        ];
        $database->insert('change_log')->values($more + $base)->run();
    }

    /**
     * @param array<string, string> $set the filter properties to set
     * @return list<string> "role/user" of each row, newest first
     */
    private function listed(ChangeLogRepository $repository, array $set = []): array
    {
        $filter = new ChangeLogFilter();
        $filter->filterWhen = $set['filterWhen'] ?? null;
        $filter->filterUser = $set['filterUser'] ?? null;
        $filter->filterAction = $set['filterAction'] ?? null;
        $filter->filterTable = $set['filterTable'] ?? null;
        $filter->filterRecord = $set['filterRecord'] ?? null;
        $filter->filterRoute = $set['filterRoute'] ?? null;
        $filter->filterChanges = $set['filterChanges'] ?? null;
        $filter->filterReverted = $set['filterReverted'] ?? null;
        $seen = [];
        /** @var ChangeLog $row */
        foreach ($repository->repoListQuery($filter)->read() as $row) {
            $seen[] = $row->getEntityRole() . '/' . (string) $row->getUserId();
        }

        return $seen;
    }

    public function theNewestChangeComesFirstAndFiltersNarrowIt(): void
    {
        [$repository, $database] = $this->rig();
        $this->add($database, '2027-01-01 09:00:00', 1, 'dwelling');
        $this->add($database, '2027-01-01 11:00:00', 2, 'family');
        $this->add($database, '2027-01-01 10:00:00', 1, 'family');

        Assert::same(
            $this->listed($repository),
            ['family/2', 'family/1', 'dwelling/1'],
        );
        $family = ['filterTable' => 'family'];
        Assert::same($this->listed($repository, $family), ['family/2', 'family/1']);
        Assert::same(
            $this->listed($repository, ['filterUser' => '1']),
            ['family/1', 'dwelling/1'],
        );
        $none = ['filterTable' => 'dwelling', 'filterUser' => '2'];
        Assert::same($this->listed($repository, $none), []);
        Assert::same($this->listed($repository, ['filterUser' => 'x']), [
            'family/2', 'family/1', 'dwelling/1',
        ]);
    }

    public function aDayOrAMonthNarrowsByWhen(): void
    {
        [$repository, $database] = $this->rig();
        $this->add($database, '2026-12-31 23:59:59', 1, 'dwelling');
        $this->add($database, '2027-01-01 00:00:00', 1, 'family');
        $this->add($database, '2027-01-31 12:00:00', 2, 'family');
        $this->add($database, '2027-02-01 00:00:00', 2, 'inv');

        $day = $this->listed($repository, ['filterWhen' => '2027-01-01']);
        Assert::same($day, ['family/1']);
        $month = $this->listed($repository, ['filterWhen' => '2027-01']);
        Assert::same($month, ['family/2', 'family/1']);
        $bad = $this->listed($repository, ['filterWhen' => '2027-13']);
        Assert::same(count($bad), 4);
        $junk = $this->listed($repository, ['filterWhen' => 'last week']);
        Assert::same(count($junk), 4);
    }

    public function actionRecordRouteAndChangesAreFilteredToo(): void
    {
        [$repository, $database] = $this->rig();
        $this->add($database, '2027-01-01 09:00:00', 1, 'dwelling', [
            'action' => 'create', 'entity_id' => '5', 'route' => 'dwelling/add',
            'changes' => '{"street":{"old":null,"new":"Virtual Lane"}}',
        ]);
        $this->add($database, '2027-01-01 10:00:00', 2, 'family', [
            'entity_id' => '6', 'route' => 'family/edit',
            'changes' => '{"name":{"old":"a","new":"b"}}',
        ]);

        $create = $this->listed($repository, ['filterAction' => 'create']);
        Assert::same($create, ['dwelling/1']);
        Assert::same($this->listed($repository, ['filterRecord' => '6']), ['family/2']);
        Assert::same($this->listed($repository, ['filterRoute' => 'edit']), ['family/2']);
        $lane = $this->listed($repository, ['filterChanges' => 'Virtual Lane']);
        Assert::same($lane, ['dwelling/1']);
    }

    public function revertedRowsCanBeShownOrHidden(): void
    {
        [$repository, $database] = $this->rig();
        $this->add($database, '2027-01-01 09:00:00', 1, 'dwelling');
        $this->add($database, '2027-01-01 10:00:00', 2, 'family', [
            'reverted_at' => '2027-01-02 08:00:00', 'reverted_by_user_id' => 3,
        ]);

        Assert::same($this->listed($repository, ['filterReverted' => 'yes']), ['family/2']);
        Assert::same($this->listed($repository, ['filterReverted' => 'no']), ['dwelling/1']);
        Assert::same(count($this->listed($repository, ['filterReverted' => ''])), 2);
    }

    public function theActorReportsTheSignedInUserAndTheRoute(): void
    {
        $person = TypedMock::of(User::class);
        $person->shouldReceive('reqId')->andReturn(8);
        $users = TypedMock::of(UserService::class);
        $users->shouldReceive('getUser')->andReturn($person);
        $route = TypedMock::of(CurrentRoute::class);
        $route->shouldReceive('getName')->andReturn('dwelling/edit');

        $actor = new ChangeLogActor($users, $route);

        Assert::same($actor->userId(), 8);
        Assert::same($actor->route(), 'dwelling/edit');
    }

    public function aGuestHasNoUserId(): void
    {
        $users = TypedMock::of(UserService::class);
        $users->shouldReceive('getUser')->andReturn(null);
        $route = TypedMock::of(CurrentRoute::class);

        Assert::same(new ChangeLogActor($users, $route)->userId(), null);
    }
}
