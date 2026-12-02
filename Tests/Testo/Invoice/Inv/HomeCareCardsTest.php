<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Inv\GuestPullPointOrder;
use App\Invoice\Inv\HomeCareCards;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;

/**
 * The card view's order (the run sheet's, with the invoices that have no dwelling last) and the data of each card.
 */
#[Test]
final class HomeCareCardsTest
{
    private function inv(int $id, string $number, ?int $dwellingId): Inv
    {
        $client = new Client();
        if (null !== $dwellingId) {
            $client->setDwellingId($dwellingId);
        }
        $inv = new Inv();
        $inv->setId($id);
        $inv->setNumber($number);
        $inv->setClient($client);
        return $inv;
    }

    private function dwelling(int $id, int $number, bool $pullPoint, ?float $lat = null, ?float $lng = null): Dwelling
    {
        $dwelling = new Dwelling(
            family_id: 3,
            house_number_numeric: $number,
            house_number_suffix: 'A',
            postcode: 'ZZ11AA',
            latitude: $lat,
            longitude: $lng,
            pull_point: $pullPoint,
        );
        $dwelling->setId($id);
        return $dwelling;
    }

    /** @param array<int, Dwelling> $dwellings dwelling id => dwelling */
    private function cards(array $dwellings, ?GuestPullPointOrder $order = null): HomeCareCards
    {
        /** @var DwellingRepository<Dwelling>&m\MockInterface $dwR */
        $dwR = m::mock(DwellingRepository::class);
        $dwR->shouldReceive('repoDwellingQuery')->andReturnUsing(
            static fn (int $id): ?Dwelling => $dwellings[$id] ?? null,
        );
        /** @var FamilyRepository<Family>&m\MockInterface $fR */
        $fR = m::mock(FamilyRepository::class);
        $fR->shouldReceive('repoFamilyquery')->with(3)->andReturn(new Family(family_name: 'Elm Street'));
        if (null === $order) {
            /** @var GuestPullPointOrder&m\MockInterface $order */
            $order = m::mock(GuestPullPointOrder::class);
        }
        return new HomeCareCards($order, $dwR, $fR);
    }

    public function aCardHoldsTheFourDwellingFields(): void
    {
        $data = $this->cards([5 => $this->dwelling(5, 12, true)])->data($this->inv(9, 'INV-9', 5));

        Assert::true($data->hasDwelling());
        Assert::same($data->postcode, 'ZZ11AA');
        Assert::same($data->street, 'Elm Street');
        Assert::same($data->houseNumber, '12A');
        Assert::true($data->pullPoint);
        Assert::same($data->invId, 9);
        Assert::same($data->invNumber, 'INV-9');
        Assert::same($data->dwellingId, 5);
    }

    public function theDestinationIsTheAddressUntilCoordinatesAreKnown(): void
    {
        $data = $this->cards([5 => $this->dwelling(5, 12, false)])->data($this->inv(9, 'INV-9', 5));

        Assert::false($data->hasGps);
        Assert::same($data->destination, '12A Elm Street, ZZ11AA');
    }

    public function theDestinationIsTheCoordinatesWhenBothAreKnown(): void
    {
        $data = $this->cards([5 => $this->dwelling(5, 12, true, 51.5, -0.12)])->data($this->inv(9, 'INV-9', 5));

        Assert::true($data->hasGps);
        Assert::same($data->destination, '51.5,-0.12');
    }

    public function onlyOneCoordinateDoesNotCountAsGps(): void
    {
        $data = $this->cards([5 => $this->dwelling(5, 12, true, 51.5, null)])->data($this->inv(9, 'INV-9', 5));

        Assert::false($data->hasGps);
        Assert::same($data->destination, '12A Elm Street, ZZ11AA');
    }

    public function anInvoiceWhoseClientHasNoDwellingHasNoDwellingFields(): void
    {
        $data = $this->cards([])->data($this->inv(9, 'INV-9', null));

        Assert::false($data->hasDwelling());
        Assert::same($data->invNumber, 'INV-9');
        Assert::same($data->postcode, '');
        Assert::false($data->pullPoint);
    }

    public function aDwellingIdThatNoLongerExistsCountsAsNoDwelling(): void
    {
        $data = $this->cards([])->data($this->inv(9, 'INV-9', 77));

        Assert::false($data->hasDwelling());
    }

    public function theRunSheetOrderIsKeptAndInvoicesWithNoDwellingComeLast(): void
    {
        $a = $this->inv(1, 'A', 5);
        $none1 = $this->inv(2, 'B', null);
        $b = $this->inv(3, 'C', 6);
        $none2 = $this->inv(4, 'D', 99);
        $c = $this->inv(5, 'E', 7);

        /** @var GuestPullPointOrder&m\MockInterface $order */
        $order = m::mock(GuestPullPointOrder::class);
        // what the run sheet ordering would hand back: the no-dwelling invoices scattered through it
        $order->shouldReceive('order')->once()->andReturn(new IterableDataReader([$a, $none1, $b, $none2, $c]));
        $cards = $this->cards([
            5 => $this->dwelling(5, 1, false),
            6 => $this->dwelling(6, 2, true),
            7 => $this->dwelling(7, 3, false),
        ], $order);

        $ordered = [];
        foreach ($cards->order([$a, $none1, $b, $none2, $c])->read() as $inv) {
            $ordered[] = $inv->reqId();
        }

        Assert::same($ordered, [1, 3, 5, 2, 4]);
    }

    public function onlyInvoicesAreOrdered(): void
    {
        $a = $this->inv(1, 'A', 5);
        /** @var GuestPullPointOrder&m\MockInterface $order */
        $order = m::mock(GuestPullPointOrder::class);
        $order->shouldReceive('order')->once()->withArgs(
            static fn (array $invs): bool => count($invs) === 1 && $invs[0] === $a,
        )->andReturn(new IterableDataReader([$a]));
        $cards = $this->cards([5 => $this->dwelling(5, 1, false)], $order);

        $ordered = [];
        foreach ($cards->order([$a, ['not' => 'an invoice'], new \stdClass()])->read() as $inv) {
            $ordered[] = $inv->reqId();
        }

        Assert::same($ordered, [1]);
    }
}
