<?php

declare(strict_types=1);

namespace App\Invoice\ChangeLog;

use Cycle\ORM\Entity\Behavior\Attribute\Listen;
use Cycle\ORM\Entity\Behavior\Event\Mapper\Command\OnCreate;
use Cycle\ORM\Entity\Behavior\Event\Mapper\Command\OnDelete;
use Cycle\ORM\Entity\Behavior\Event\Mapper\Command\OnUpdate;
use Cycle\ORM\Entity\Behavior\Event\MapperEvent;

/**
 * The one listener every table shares (see ChangeLogSchema). It only
 * notes the change, cheaply, into the buffer: nothing is written here,
 * because the insert of a create has not run yet.
 */
final readonly class ChangeLogListener
{
    public function __construct(
        private ChangeLogBuffer $buffer,
        private string $primaryKey = 'id',
    ) {
    }

    #[Listen(OnCreate::class)]
    public function onCreate(OnCreate $event): void
    {
        $this->note(ChangeLogAction::Create, $event);
    }

    #[Listen(OnUpdate::class)]
    public function onUpdate(OnUpdate $event): void
    {
        $this->note(ChangeLogAction::Update, $event);
    }

    #[Listen(OnDelete::class)]
    public function onDelete(OnDelete $event): void
    {
        $this->note(ChangeLogAction::Delete, $event);
    }

    private function note(ChangeLogAction $action, MapperEvent $event): void
    {
        $role = $event->role;
        if (!$this->buffer->isEnabled()) {
            return;
        }
        /** @var array<string, bool|int|float|string|array|object|null> $row */
        $row = $event->state->getData();
        /** @var array<string, bool|int|float|string|array|object|null> $before */
        $before = $event->node->getData();
        /** @var array<string, bool|int|float|string|array|object|null> $changed */
        $changed = $event->state->getChanges();
        $kept = array_intersect_key($before, $changed);
        [$old, $new] = match ($action) {
            ChangeLogAction::Create => [[], self::filled($row)],
            ChangeLogAction::Update => [$kept, $changed],
            ChangeLogAction::Delete => [self::filled($before), []],
        };
        if ($old === [] && $new === []) {
            return;
        }
        $context = $row + $before;
        $was = ChangeLogMasker::mask($role, $context, $old);
        $now = ChangeLogMasker::mask($role, $context, $new);
        $state = $event->state;
        $key = $this->primaryKey;
        $at = $event->timestamp;
        $node = $event->node;
        $c = new PendingChange($role, $action, $node, $state, $key, $was, $now, $at);
        $this->buffer->add($c);
    }

    /**
     * @param array<string, bool|int|float|string|array|object|null> $row
     * @return array<string, bool|int|float|string|array|object|null>
     */
    private static function filled(array $row): array
    {
        $empty = array_filter($row, is_null(...));
        return array_diff_key($row, $empty);
    }
}
