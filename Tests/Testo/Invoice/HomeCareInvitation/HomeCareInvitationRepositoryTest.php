<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Invoice\HomeCareInvitation\HomeCareInvitationRepository;
use Cycle\ORM\Select;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/** What the repository asks the ORM for: by id, by token hash, a house's history newest first, and the recent list. */
#[Test]
final class HomeCareInvitationRepositoryTest
{
    /**
     * @param m\MockInterface&Select<object> $select
     * @return array{HomeCareInvitationRepository, m\MockInterface}
     */
    private function repository(m\MockInterface $select): array
    {
        /** @var EntityWriter&m\MockInterface $writer */
        $writer = m::mock(EntityWriter::class);
        /** @var Select<HomeCareInvitation> $select */
        return [new HomeCareInvitationRepository($select, $writer), $writer];
    }

    public function savingWritesTheInvitation(): void
    {
        /** @var Select&m\MockInterface $select */
        $select = m::mock(Select::class);
        [$repository, $writer] = $this->repository($select);
        $invitation = new HomeCareInvitation(dwelling_id: 3);
        $writer->shouldReceive('write')->once()->with([$invitation]);

        $repository->save($invitation);
    }

    public function anInvitationIsFoundByIdAndByTokenHashOrNull(): void
    {
        $invitation = new HomeCareInvitation(dwelling_id: 3);
        /** @var Select&m\MockInterface $select */
        $select = m::mock(Select::class);
        $select->shouldReceive('where')->with(['id' => 9])->andReturnSelf();
        $select->shouldReceive('where')->with(['token_hash' => 'abc'])->andReturnSelf();
        $select->shouldReceive('where')->with(['id' => 10])->andReturnSelf();
        $select->shouldReceive('fetchOne')->andReturn($invitation, $invitation, null);
        [$repository] = $this->repository($select);

        Assert::same($repository->repoByIdquery(9), $invitation);
        Assert::same($repository->repoByTokenHashquery('abc'), $invitation);
        Assert::null($repository->repoByIdquery(10));
    }

    public function aHousesInvitationsComeNewestFirst(): void
    {
        $first = new HomeCareInvitation(dwelling_id: 3);
        $second = new HomeCareInvitation(dwelling_id: 3);
        /** @var Select&m\MockInterface $select */
        $select = m::mock(Select::class);
        $select->shouldReceive('where')->with(['dwelling_id' => 3])->andReturnSelf();
        $select->shouldReceive('orderBy')->withArgs(['id', 'DESC'])->andReturnSelf();
        $select->shouldReceive('fetchAll')->andReturn([$first, $second]);
        [$repository] = $this->repository($select);

        Assert::same($repository->repoByDwellingquery(3), [$first, $second]);
    }

    public function theRecentListIsLimitedAndNewestFirst(): void
    {
        $only = new HomeCareInvitation(dwelling_id: 3);
        /** @var Select&m\MockInterface $select */
        $select = m::mock(Select::class);
        $select->shouldReceive('orderBy')->withArgs(['id', 'DESC'])->andReturnSelf();
        $select->shouldReceive('limit')->withArgs([50])->andReturnSelf();
        $select->shouldReceive('fetchAll')->andReturn([$only]);
        [$repository] = $this->repository($select);

        Assert::same($repository->repoRecentquery(50), [$only]);
    }
}
