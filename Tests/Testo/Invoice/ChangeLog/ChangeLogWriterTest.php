<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeLogAction;
use App\Invoice\ChangeLog\ChangeLogActorInterface;
use App\Invoice\ChangeLog\ChangeLogBuffer;
use App\Invoice\ChangeLog\ChangeLogWriter;
use App\Invoice\ChangeLog\PendingChange;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use Cycle\ORM\Heap\Node;
use Cycle\ORM\Heap\State;
use DateTimeImmutable;
use Testo\Assert;
use Testo\Test;

/**
 * Writes to a virtual change_log table on in-memory SQLite.
 */
#[Test]
final class ChangeLogWriterTest
{
    private function database(): DatabaseInterface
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
            . ' changed_at TEXT, user_id INTEGER, action TEXT,'
            . ' entity_role TEXT, entity_id TEXT, route TEXT, changes TEXT,'
            . ' reverted_at TEXT, reverted_by_user_id INTEGER)',
        );
        $database->execute('CREATE TABLE note (id INTEGER PRIMARY KEY)');
        $database->execute('INSERT INTO note (id) VALUES (7)');
        return $database;
    }

    private function schema(): SchemaInterface
    {
        return new Schema([
            'note' => [
                SchemaInterface::TABLE => 'note',
                SchemaInterface::PRIMARY_KEY => 'id',
            ],
        ]);
    }

    private function actor(?int $userId): ChangeLogActorInterface
    {
        return new readonly class ($userId) implements ChangeLogActorInterface {
            public function __construct(private ?int $userId)
            {
            }

            #[\Override]
            public function userId(): ?int
            {
                return $this->userId;
            }

            #[\Override]
            public function route(): ?string
            {
                return 'dwelling/edit';
            }
        };
    }

    private function change(
        int $status,
        ChangeLogAction $action,
        int $id = 7,
    ): PendingChange
    {
        $state = new State($status, ['id' => $id, 'title' => 'Virtual note']);
        $node = new Node($status, [], 'note');
        return new PendingChange(
            'note',
            $action,
            $node,
            $state,
            'id',
            ['title' => 'Virtual old'],
            ['title' => 'Virtual note'],
            new DateTimeImmutable('2027-01-01 10:00:00'),
        );
    }

    /**
     * @return array<string, bool|int|float|string|null>
     */
    private function only(DatabaseInterface $database): array
    {
        /** @var list<array<string, bool|int|float|string|null>> $rows */
        $rows = $database->select()->from('change_log')->fetchAll();
        Assert::same(count($rows), 1);
        return $rows[0];
    }

    public function aStoredChangeIsWrittenWithWhoAndWhere(): void
    {
        $database = $this->database();
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Update));

        $written = new ChangeLogWriter($buffer, $database, $this->actor(3), $this->schema())
            ->flush();

        $row = $this->only($database);
        Assert::same($written, 1);
        Assert::same((int) $row['user_id'], 3);
        Assert::same($row['action'], 'update');
        Assert::same($row['entity_role'], 'note');
        Assert::same($row['entity_id'], '7');
        Assert::same($row['route'], 'dwelling/edit');
        Assert::same(
            $row['changes'],
            '{"title":{"old":"Virtual old","new":"Virtual note"}}',
        );
    }

    public function aGuestChangeHasNoUser(): void
    {
        $database = $this->database();
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Create));

        new ChangeLogWriter($buffer, $database, $this->actor(null), $this->schema())->flush();

        Assert::same($this->only($database)['user_id'], null);
    }

    public function aChangeThatWasRolledBackIsNotWritten(): void
    {
        $database = $this->database();
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add(
            $this->change(Node::SCHEDULED_UPDATE, ChangeLogAction::Update),
        );

        $written = new ChangeLogWriter($buffer, $database, $this->actor(3), $this->schema())
            ->flush();

        Assert::same($written, 0);
    }

    public function aCreateRolledBackByAnOuterTransactionIsNotWritten(): void
    {
        $database = $this->database();
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Create, 8));
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Create, 7));

        $written = new ChangeLogWriter(
            $buffer,
            $database,
            $this->actor(3),
            $this->schema(),
        )->flush();

        Assert::same($written, 1);
        Assert::same($this->only($database)['entity_id'], '7');
    }

    public function aCreateOfAnUnknownTableIsStillWritten(): void
    {
        $database = $this->database();
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Create, 8));

        $written = new ChangeLogWriter(
            $buffer,
            $database,
            $this->actor(3),
            new Schema([]),
        )->flush();

        Assert::same($written, 1);
    }

    public function aDeleteCountsAsStoredWhetherHardOrSoft(): void
    {
        $hard = $this->change(Node::DELETED, ChangeLogAction::Delete);
        $soft = $this->change(Node::MANAGED, ChangeLogAction::Delete);
        $pending = $this->change(Node::SCHEDULED_DELETE, ChangeLogAction::Delete);

        Assert::true($hard->wasStored());
        Assert::true($soft->wasStored());
        Assert::false($pending->wasStored());
    }

    public function anUpdateLaterDeletedInTheSameRequestIsStillStored(): void
    {
        $update = $this->change(Node::DELETED, ChangeLogAction::Update);

        Assert::true($update->wasStored());
    }

    public function theRowKeepsTheMomentOfTheChangeNotOfTheFlush(): void
    {
        $database = $this->database();
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Update));

        new ChangeLogWriter($buffer, $database, $this->actor(3), $this->schema())->flush();

        Assert::same($this->only($database)['changed_at'], '2027-01-01 10:00:00');
    }

    public function aFailedWriteLeavesNoPartOfTheRequestBehind(): void
    {
        $database = $this->database();
        $database->execute('CREATE UNIQUE INDEX one_route ON change_log (route)');
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Update));
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Update));
        $previous = ini_set('error_log', sys_get_temp_dir() . '/change-log.log');

        $written = new ChangeLogWriter($buffer, $database, $this->actor(3), $this->schema())
            ->flush();

        ini_set('error_log', (string) $previous);
        $rows = $database->select()->from('change_log')->fetchAll();
        Assert::same($written, 0);
        Assert::same($rows, []);
    }


    public function aFailureToWriteNeverBreaksTheRequest(): void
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
        $buffer = new ChangeLogBuffer();
        $buffer->enable();
        $buffer->add($this->change(Node::MANAGED, ChangeLogAction::Update));
        $previous = ini_set('error_log', sys_get_temp_dir() . '/change-log.log');

        $written = new ChangeLogWriter($buffer, $database, $this->actor(3), $this->schema())
            ->flush();

        ini_set('error_log', (string) $previous);
        Assert::same($written, 0);
    }
}
