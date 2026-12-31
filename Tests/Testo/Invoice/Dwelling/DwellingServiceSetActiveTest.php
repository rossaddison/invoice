<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * Setting a dwelling inactive saves it with Cancelled added to its note;
 * setting it active saves it with the Cancelled entry taken out of its note.
 * Virtual data only.
 */
#[Test]
final class DwellingServiceSetActiveTest
{
    private int $saved = 0;

    private function service(): DwellingService
    {
        $this->saved = 0;
        /** @var DwellingRepository&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('save')->andReturnUsing(
            function (): void {
                ++$this->saved;
            },
        );
        /** @var ClientDwellingRepository&m\MockInterface $held */
        $held = m::mock(ClientDwellingRepository::class);

        return new DwellingService($repository, $held);
    }

    public function inactiveSavesTheDwellingNotedCancelled(): void
    {
        $dwelling = new Dwelling(family_id: 4, note: 'Fronts only');

        $this->service()->setActive($dwelling, false);

        Assert::false($dwelling->isActive());
        Assert::same($dwelling->getNote(), 'Fronts only. Cancelled');
        Assert::same($this->saved, 1);
    }

    public function activeSavesTheDwellingWithCancelledTakenOutOfItsNote(): void
    {
        $dwelling = new Dwelling(family_id: 4, note: 'Fronts only. Cancelled');
        $dwelling->setActive(false);

        $this->service()->setActive($dwelling, true);

        Assert::true($dwelling->isActive());
        Assert::same($dwelling->getNote(), 'Fronts only');
        Assert::same($this->saved, 1);
    }
}
