<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Invoice\ChangeLog\ChangeLogAction;
use App\Invoice\ChangeLog\ChangeLogBuffer;
use App\Invoice\ChangeLog\ChangeLogMasker;
use App\Invoice\ChangeLog\ChangeLogSchema;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseManager;
use Cycle\Database\Exception\StatementException;
use Cycle\ORM\Entity\Behavior\EventDrivenCommandGenerator;
use Cycle\ORM\Entity\Behavior\Listener\SoftDelete;
use Cycle\ORM\EntityManager;
use Cycle\ORM\Factory;
use Cycle\ORM\Mapper\StdMapper;
use Cycle\ORM\ORM;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use stdClass;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;

/**
 * The listener is attached to a table only through ChangeLogSchema, and it
 * is the real command generator that calls it, so this runs a real ORM on
 * in-memory SQLite with a virtual 'note' table.
 */
#[Test]
final class ChangeLogOrmTest
{

    /**
     * @return array{ChangeLogBuffer, ORM}
     */
    private function boot(bool $enabled = true, bool $soft = false): array
    {
        $buffer = new ChangeLogBuffer();
        $enabled ? $buffer->enable() : null;
        $database = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'sqlite']],
            'connections' => [
                'sqlite' => new SQLiteDriverConfig(
                    connection: new MemoryConnectionConfig(),
                ),
            ],
        ]));
        $create = 'CREATE TABLE note (id INTEGER PRIMARY KEY AUTOINCREMENT,'
            . ' title TEXT, api_token TEXT, deleted_at TEXT)';
        $database->database()->execute($create);
        $guard = $database->database();
        $rules = ['DELETE' => 'OLD.title LIKE \'Virtual keep%\'',
            'UPDATE' => 'NEW.title LIKE \'Virtual refused%\'',
            'INSERT' => 'NEW.title LIKE \'Virtual refused%\''];
        foreach ($rules as $on => $when) {
            $abort = "SELECT RAISE(ABORT, 'refused')";
            $head = "CREATE TRIGGER no_$on BEFORE $on ON note";
            $guard->execute("$head WHEN $when BEGIN $abort; END");
        }
        $softDelete = [SoftDelete::class, ['field' => 'deleted_at']];
        $definition = ChangeLogSchema::withListeners(roles: ['note'], schema: [
            'note' => [
                SchemaInterface::ENTITY => stdClass::class,
                SchemaInterface::MAPPER => StdMapper::class,
                SchemaInterface::DATABASE => 'default',
                SchemaInterface::TABLE => 'note',
                SchemaInterface::PRIMARY_KEY => 'id',
                SchemaInterface::COLUMNS => [
                    'id' => 'id', 'title' => 'title', 'api_token' => 'api_token',
                    'deleted_at' => 'deleted_at',
                ],
                SchemaInterface::TYPECAST => ['id' => 'int'],
                SchemaInterface::SCHEMA => [],
                SchemaInterface::RELATIONS => [],
                SchemaInterface::LISTENERS => $soft ? [$softDelete] : [],
            ],
        ]);
        $schema = new Schema($definition);
        $container = new Container(ContainerConfig::create()->withDefinitions([
            ChangeLogBuffer::class => $buffer,
        ]));
        $generator = new EventDrivenCommandGenerator($schema, $container);
        return [$buffer, new ORM(new Factory($database), $schema, $generator)];
    }

    private function note(string $title, string $token = ''): stdClass
    {
        $note = new stdClass();
        $note->title = $title;
        $note->api_token = $token;
        return $note;
    }

    private function save(ORM $orm, stdClass $note): void
    {
        new EntityManager($orm)->persist($note)->run();
    }

    public function aCreateIsLoggedWithTheIdTheInsertGave(): void
    {
        [$buffer, $orm] = $this->boot();
        $this->save($orm, $this->note('Virtual first'));

        $changes = $buffer->drain();
        Assert::same(count($changes), 1);
        Assert::same($changes[0]->action, ChangeLogAction::Create);
        Assert::same($changes[0]->role, 'note');
        Assert::same($changes[0]->entityId(), '1');
        Assert::true($changes[0]->wasStored());
        Assert::same($changes[0]->changes()['title']['new'], 'Virtual first');
    }

    public function anUpdateLogsOnlyTheFieldsThatMoved(): void
    {
        [$buffer, $orm] = $this->boot();
        $note = $this->note('Virtual before');
        $this->save($orm, $note);
        $buffer->drain();

        $note->title = 'Virtual after';
        $this->save($orm, $note);

        $changes = $buffer->drain();
        Assert::same(count($changes), 1);
        Assert::same($changes[0]->action, ChangeLogAction::Update);
        Assert::same(
            $changes[0]->changes(),
            ['title' => ['old' => 'Virtual before', 'new' => 'Virtual after']],
        );
        Assert::true($changes[0]->wasStored());
    }

    public function aDeleteTheDatabaseRefusesIsNotLogged(): void
    {
        [$buffer, $orm] = $this->boot();
        $note = $this->note('Virtual keep this');
        $this->save($orm, $note);
        $buffer->drain();

        $this->refused(fn() => new EntityManager($orm)->delete($note)->run());

        $changes = $buffer->drain();
        Assert::same(count($changes), 1);
        Assert::false($changes[0]->wasStored());
    }

    public function anUpdateTheDatabaseRefusesIsNotLogged(): void
    {
        [$buffer, $orm] = $this->boot();
        $note = $this->note('Virtual fine');
        $this->save($orm, $note);
        $buffer->drain();

        $note->title = 'Virtual refused change';
        $this->refused(fn() => $this->save($orm, $note));

        $changes = $buffer->drain();
        Assert::same(count($changes), 1);
        Assert::false($changes[0]->wasStored());
    }

    public function aChangeSharingARunWithAFailureIsNotLogged(): void
    {
        [$buffer, $orm] = $this->boot();
        $good = $this->note('Virtual fine');
        $bad = $this->note('Virtual refused insert');

        $manager = new EntityManager($orm);
        $this->refused(fn() => $manager->persist($good)->persist($bad)->run());

        $changes = $buffer->drain();
        Assert::same(count($changes), 2);
        foreach ($changes as $change) {
            Assert::false($change->wasStored());
        }
    }

    private function refused(callable $run): void
    {
        $failed = false;
        try {
            $run();
        } catch (StatementException) {
            $failed = true;
        }
        Assert::true($failed);
    }

    public function aSaveThatChangesNothingIsNotLogged(): void
    {
        [$buffer, $orm] = $this->boot();
        $note = $this->note('Virtual same');
        $this->save($orm, $note);
        $buffer->drain();

        $this->save($orm, $note);

        Assert::same($buffer->drain(), []);
    }

    public function aDeleteKeepsTheLastValues(): void
    {
        [$buffer, $orm] = $this->boot();
        $note = $this->note('Virtual gone');
        $this->save($orm, $note);
        $buffer->drain();

        new EntityManager($orm)->delete($note)->run();

        $changes = $buffer->drain();
        Assert::same(count($changes), 1);
        Assert::same($changes[0]->action, ChangeLogAction::Delete);
        Assert::same($changes[0]->changes()['title']['old'], 'Virtual gone');
        Assert::true($changes[0]->wasStored());
    }

    public function aSoftDeleteIsLoggedAsAStoredDelete(): void
    {
        [$buffer, $orm] = $this->boot(true, true);
        $note = $this->note('Virtual soft');
        $this->save($orm, $note);
        $buffer->drain();

        new EntityManager($orm)->delete($note)->run();

        $changes = $buffer->drain();
        Assert::same(count($changes), 1);
        Assert::same($changes[0]->action, ChangeLogAction::Delete);
        Assert::true($changes[0]->wasStored());
    }

    public function anUpdateThenADeleteInOneRequestLogsBothAsStored(): void
    {
        [$buffer, $orm] = $this->boot();
        $note = $this->note('Virtual first');
        $this->save($orm, $note);
        $buffer->drain();

        $note->title = 'Virtual second';
        $this->save($orm, $note);
        new EntityManager($orm)->delete($note)->run();

        $changes = $buffer->drain();
        Assert::same(count($changes), 2);
        Assert::true($changes[0]->wasStored());
        Assert::true($changes[1]->wasStored());
    }

    public function aCreateWithEveryFieldEmptyLogsNothing(): void
    {
        [$buffer, $orm] = $this->boot();
        $note = new stdClass();
        $note->title = null;
        $note->api_token = null;

        $this->save($orm, $note);

        Assert::same($buffer->drain(), []);
    }

    public function aSecretIsMaskedNotStored(): void
    {
        [$buffer, $orm] = $this->boot();
        $this->save($orm, $this->note('Virtual keyed', 'not-a-real-token'));

        $changes = $buffer->drain()[0]->changes();
        Assert::same($changes['api_token']['new'], ChangeLogMasker::MASK);
    }

    public function nothingIsBufferedUntilARequestSwitchesItOn(): void
    {
        [$buffer, $orm] = $this->boot(false);
        $this->save($orm, $this->note('Virtual console'));

        Assert::same($buffer->drain(), []);
    }
}
