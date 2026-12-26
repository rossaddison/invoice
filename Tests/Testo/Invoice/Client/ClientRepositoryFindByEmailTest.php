<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Client;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Client\ClientRepository;
use Cycle\ORM\Select;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * The client email is optional, so many clients have an empty one. Looking
 * a client up by an empty email must find nobody, rather than the first
 * client that has no email.
 */
#[Test]
final class ClientRepositoryFindByEmailTest
{
    public function anEmptyEmailFindsNoClientAndRunsNoQuery(): void
    {
        /** @var Select<Client>&m\MockInterface $select */
        $select = m::mock(Select::class);
        $select->shouldNotReceive('where');
        /** @var EntityWriter&m\MockInterface $entityWriter */
        $entityWriter = m::mock(EntityWriter::class);
        $repository = new ClientRepository($select, $entityWriter);

        Assert::same($repository->findByEmail(''), null);
        Assert::same($repository->findByEmail('  '), null);
    }
}
