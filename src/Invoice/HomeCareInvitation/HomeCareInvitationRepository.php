<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @template TEntity of HomeCareInvitation
 * @extends Select\Repository<TEntity>
 */
final class HomeCareInvitationRepository extends Select\Repository
{
    /**
     * @param Select<TEntity> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * @param array|HomeCareInvitation $invitation
     * @throws Throwable
     */
    public function save(array|HomeCareInvitation $invitation): void
    {
        $this->entityWriter->write([$invitation]);
    }

    /**
     * @psalm-return TEntity|null
     */
    public function repoByIdquery(int $id): ?HomeCareInvitation
    {
        return $this->select()->where(['id' => $id])->fetchOne() ?: null;
    }

    /**
     * The invitation a link belongs to, found by the hash of the token in the link.
     *
     * @psalm-return TEntity|null
     */
    public function repoByTokenHashquery(string $tokenHash): ?HomeCareInvitation
    {
        return $this->select()->where(['token_hash' => $tokenHash])->fetchOne() ?: null;
    }

    /**
     * Every invitation made for one house, newest first.
     *
     * @return list<HomeCareInvitation>
     */
    public function repoByDwellingquery(int $dwellingId): array
    {
        $found = [];
        /** @var HomeCareInvitation $invitation */
        foreach ($this->select()->where(['dwelling_id' => $dwellingId])->orderBy('id', 'DESC')->fetchAll() as $invitation) {
            $found[] = $invitation;
        }
        return $found;
    }

    /**
     * The most recent invitations, newest first, for the staff list.
     *
     * @return list<HomeCareInvitation>
     */
    public function repoRecentquery(int $limit): array
    {
        $found = [];
        /** @var HomeCareInvitation $invitation */
        foreach ($this->select()->orderBy('id', 'DESC')->limit($limit)->fetchAll() as $invitation) {
            $found[] = $invitation;
        }
        return $found;
    }
}
