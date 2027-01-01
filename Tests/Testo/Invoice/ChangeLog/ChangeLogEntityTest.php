<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\ChangeLog;

use App\Infrastructure\Persistence\ChangeLog\ChangeLog;
use App\Invoice\ChangeLog\ChangeLogBuffer;
use App\Invoice\ChangeLog\ChangeLogWriter;
use Cycle\Annotated\Annotation\Entity;
use LogicException;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ChangeLogEntityTest
{
    public function anUnsavedRowHasNoId(): void
    {
        $row = new ChangeLog(entity_role: 'dwelling');

        Assert::false($row->isPersisted());
        $failed = false;
        try {
            $row->reqId();
        } catch (LogicException) {
            $failed = true;
        }
        Assert::true($failed);
    }

    public function theRowKeepsWhatItWasGiven(): void
    {
        $row = new ChangeLog(
            user_id: 4,
            action: 'update',
            entity_role: 'dwelling',
            entity_id: '9',
            route: 'dwelling/edit',
            changes: '{}',
        );
        $row->setId(12);

        Assert::same($row->reqId(), 12);
        Assert::true($row->isPersisted());
        Assert::same($row->getUserId(), 4);
        Assert::same($row->getAction(), 'update');
        Assert::same($row->getEntityRole(), 'dwelling');
        Assert::same($row->getEntityId(), '9');
        Assert::same($row->getRoute(), 'dwelling/edit');
        Assert::same($row->getChanges(), '{}');
        Assert::false($row->isReverted());
        Assert::same($row->getRevertedAt(), null);
        Assert::same($row->getRevertedByUserId(), null);
        Assert::true($row->getChangedAt() <= new \DateTimeImmutable('now'));
    }

    public function theEntityNamesTheTableTheWriterInsertsInto(): void
    {
        $attributes = new ReflectionClass(ChangeLog::class)
            ->getAttributes(Entity::class);

        Assert::same(count($attributes), 1);
        Assert::same(
            $attributes[0]->getArguments()['table'] ?? null,
            ChangeLogWriter::TABLE,
        );
    }

    public function theBufferIgnoresChangesUntilSwitchedOn(): void
    {
        $buffer = new ChangeLogBuffer();

        Assert::false($buffer->isEnabled());
        Assert::same($buffer->drain(), []);
    }
}
