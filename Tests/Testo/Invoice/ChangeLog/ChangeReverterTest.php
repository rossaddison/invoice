<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeLogActorInterface;
use App\Invoice\ChangeLog\ChangeReverter;
use App\Invoice\ChangeLog\ChangeRevertRefusal;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Reversal on in-memory SQLite with a virtual 'note' table.
 */
#[Test]
final class ChangeReverterTest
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
        $database->execute(
            'CREATE TABLE note (id INTEGER PRIMARY KEY, note_title TEXT,'
            . ' qty INTEGER, day TEXT)',
        );
        $database->execute(
            "INSERT INTO note VALUES (7, 'Virtual after', 5, '2027-01-01')",
        );
        return $database;
    }

    private function reverter(DatabaseInterface $database): ChangeReverter
    {
        $schema = new Schema([
            'note' => [
                SchemaInterface::TABLE => 'note',
                SchemaInterface::PRIMARY_KEY => 'id',
                SchemaInterface::COLUMNS => [
                    'id' => 'id', 'title' => 'note_title', 'qty' => 'qty',
                    'day' => 'day',
                ],
            ],
        ]);
        $actor = new readonly class implements ChangeLogActorInterface {
            #[\Override]
            public function userId(): ?int
            {
                return 9;
            }

            #[\Override]
            public function route(): ?string
            {
                return 'changelog/revert';
            }
        };
        return new ChangeReverter($database, $schema, $actor);
    }

    /**
     * @param array<string, array{old: bool|int|float|string|null,
     *     new: bool|int|float|string|null}> $changes
     */
    private function log(
        DatabaseInterface $database,
        array $changes,
        string $action = 'update',
        ?string $revertedAt = null,
        string $entityId = '7',
    ): int {
        $database->insert('change_log')->values([
            'changed_at' => '2027-01-01 10:00:00', 'user_id' => 4,
            'action' => $action, 'entity_role' => 'note',
            'entity_id' => $entityId, 'route' => 'note/edit',
            'changes' => json_encode($changes),
            'reverted_at' => $revertedAt,
        ])->run();
        return (int) $database->getDriver()->lastInsertID();
    }

    /**
     * @return list<array<string, bool|int|float|string|null>>
     */
    private function all(DatabaseInterface $database, string $table): array
    {
        /** @var list<array<string, bool|int|float|string|null>> $rows */
        $rows = $database->select()->from($table)->fetchAll();
        return $rows;
    }

    private function title(DatabaseInterface $database): string
    {
        $rows = $database->select()->from('note')->where('id', 7)->fetchAll();
        return is_string($rows[0]['note_title'] ?? null) ? $rows[0]['note_title'] : '';
    }

    public function anUpdateStillInPlaceIsPutBackAndLogged(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'title' => ['old' => 'Virtual before', 'new' => 'Virtual after'],
            'qty' => ['old' => 2, 'new' => 5],
        ]);

        $plan = $this->reverter($database)->revert($id);

        Assert::true($plan->isPossible());
        Assert::same($this->title($database), 'Virtual before');
        $note = $this->all($database, 'note');
        Assert::same((int) $note[0]['qty'], 2);
        $rows = $this->all($database, 'change_log');
        Assert::same(count($rows), 2);
        Assert::true($rows[0]['reverted_at'] !== null);
        Assert::same((int) $rows[0]['reverted_by_user_id'], 9);
        Assert::same($rows[1]['route'], 'changelog/revert');
        Assert::same((int) $rows[1]['user_id'], 9);
        $reversal = [
            'title' => ['old' => 'Virtual after', 'new' => 'Virtual before'],
            'qty' => ['old' => 5, 'new' => 2],
        ];
        Assert::same($rows[1]['changes'], json_encode($reversal));
    }

    public function theReversalCanItselfBeReverted(): void
    {
        $database = $this->database();
        $reverter = $this->reverter($database);
        $first = $this->log($database, [
            'title' => ['old' => 'Virtual before', 'new' => 'Virtual after'],
        ]);
        $reverter->revert($first);

        $again = $reverter->revert($first + 1);

        Assert::true($again->isPossible());
        Assert::same($this->title($database), 'Virtual after');
    }

    public function aChangeMadeSinceIsNotOverwritten(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'title' => ['old' => 'Virtual before', 'new' => 'Virtual other'],
        ]);

        $plan = $this->reverter($database)->revert($id);

        Assert::same($plan->refusal, ChangeRevertRefusal::ChangedSince);
        Assert::same($this->title($database), 'Virtual after');
        Assert::same($plan->fields['title']['current'], 'Virtual after');
        Assert::same(count($this->all($database, 'change_log')), 1);
    }

    public function aRevertedRowIsNotRevertedTwice(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'title' => ['old' => 'Virtual before', 'new' => 'Virtual after'],
        ], 'update', '2027-01-02 09:00:00');

        $plan = $this->reverter($database)->plan($id);

        Assert::same($plan->refusal, ChangeRevertRefusal::AlreadyReverted);
    }

    public function onlyUpdatesCanBeReverted(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'title' => ['old' => null, 'new' => 'Virtual after'],
        ], 'create');

        $plan = $this->reverter($database)->plan($id);

        Assert::same($plan->refusal, ChangeRevertRefusal::NotAnUpdate);
    }

    public function aMaskedValueCannotBeRestored(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'title' => ['old' => '********', 'new' => '********'],
        ]);

        $plan = $this->reverter($database)->plan($id);

        Assert::same($plan->refusal, ChangeRevertRefusal::Masked);
    }

    public function aRecordThatIsGoneIsReportedMissing(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'title' => ['old' => 'Virtual before', 'new' => 'Virtual after'],
        ], 'update', null, '99');

        $plan = $this->reverter($database)->plan($id);

        Assert::same($plan->refusal, ChangeRevertRefusal::RecordMissing);
    }

    public function unreadableLogRowsAreRefused(): void
    {
        $database = $this->database();
        $reverter = $this->reverter($database);
        $noField = $this->log($database, [
            'nonsense' => ['old' => 'a', 'new' => 'b'],
        ]);
        $database->insert('change_log')->values([
            'action' => 'update', 'entity_role' => 'note', 'entity_id' => '7',
            'changes' => 'not json',
        ])->run();
        $database->insert('change_log')->values([
            'action' => 'update', 'entity_role' => 'gone', 'entity_id' => '7',
            'changes' => '{"title":{"old":"a","new":"b"}}',
        ])->run();

        Assert::same($reverter->plan($noField)->refusal, ChangeRevertRefusal::Unreadable);
        Assert::same($reverter->plan($noField + 1)->refusal, ChangeRevertRefusal::Unreadable);
        Assert::same($reverter->plan($noField + 2)->refusal, ChangeRevertRefusal::Unreadable);
        Assert::same($reverter->plan(999)->refusal, ChangeRevertRefusal::Unreadable);
    }

    public function valuesThatDifferOnlyInFormatStillMatch(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'qty' => ['old' => 2.0, 'new' => '5'],
            'day' => ['old' => '2026-12-31 00:00:00', 'new' => '2027-01-01 00:00:00'],
        ]);

        $plan = $this->reverter($database)->plan($id);

        Assert::true($plan->isPossible());
    }

    public function nullsMatchOnlyNulls(): void
    {
        $database = $this->database();
        $id = $this->log($database, [
            'title' => ['old' => 'Virtual before', 'new' => null],
        ]);

        $plan = $this->reverter($database)->plan($id);

        Assert::same($plan->refusal, ChangeRevertRefusal::ChangedSince);
    }
}
