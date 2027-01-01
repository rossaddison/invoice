<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\ChangeLog;

use App\Infrastructure\Persistence\Trait\RequireId;
use App\Invoice\ChangeLog\ChangeLogRepository;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use Cycle\Annotated\Annotation\Table\Index;
use DateTimeImmutable;

/**
 * One row per record inserted, updated or deleted through the ORM during an
 * interactive (signed-in) web request, whatever the table: the universal
 * "who changed what" trail for administrators.
 *
 * Rows are written with a plain insert by ChangeLogWriter, never through
 * the ORM, so logging can never log itself.
 *
 * $changes is a JSON map {field: {old, new}} holding only the fields that
 * differ (old is null for a create, new is null for a delete). Secrets are
 * masked before they are stored, see ChangeLogMasker.
 *
 * $reverted_at / $reverted_by_user_id are the room left for reversal: a
 * row that has been undone is stamped rather than deleted, so the trail
 * stays complete.
 */
#[Entity(table: 'change_log', repository: ChangeLogRepository::class)]
#[Index(columns: ['entity_role', 'entity_id'])]
#[Index(columns: ['user_id'])]
#[Index(columns: ['changed_at'])]
class ChangeLog
{
    use RequireId;

    #[Column(type: 'datetime', nullable: false)]
    private DateTimeImmutable $changed_at;

    public function __construct(
        #[Column(type: 'primary')]
        private ?int $id = null,
        #[Column(type: 'integer(11)', nullable: true)]
        private ?int $user_id = null,
        // 'create' | 'update' | 'delete', see ChangeLogAction
        #[Column(type: 'string(16)', nullable: false)]
        private string $action = 'update',
        // the ORM role of the table changed, e.g. 'dwelling'
        #[Column(type: 'string(64)', nullable: false)]
        private string $entity_role = '',
        #[Column(type: 'string(64)', nullable: true)]
        private ?string $entity_id = null,
        // the route that made the change, e.g. 'dwelling/edit'
        #[Column(type: 'string(191)', nullable: true)]
        private ?string $route = null,
        #[Column(type: 'longText', nullable: true)]
        private ?string $changes = null,
        #[Column(type: 'datetime', nullable: true)]
        private ?DateTimeImmutable $reverted_at = null,
        #[Column(type: 'integer(11)', nullable: true)]
        private ?int $reverted_by_user_id = null,
    ) {
        $this->changed_at = new DateTimeImmutable('now');
    }

    public function reqId(): int
    {
        return $this->requireId($this->id, 'ChangeLog');
    }

    public function isPersisted(): bool
    {
        return $this->id !== null;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getChangedAt(): DateTimeImmutable
    {
        return $this->changed_at;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getEntityRole(): string
    {
        return $this->entity_role;
    }

    public function getEntityId(): ?string
    {
        return $this->entity_id;
    }

    public function getRoute(): ?string
    {
        return $this->route;
    }

    public function getChanges(): ?string
    {
        return $this->changes;
    }

    public function getRevertedAt(): ?DateTimeImmutable
    {
        return $this->reverted_at;
    }

    public function getRevertedByUserId(): ?int
    {
        return $this->reverted_by_user_id;
    }

    public function isReverted(): bool
    {
        return $this->reverted_at !== null;
    }
}
