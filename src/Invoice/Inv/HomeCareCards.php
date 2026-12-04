<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Family\FamilyRepository;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;

/**
 * Puts the invoice index's (already filtered) invoices in card order and turns each into its card's data.
 *
 * The order is the run sheet's: street order, then house number, with the houses grouped under their pull
 * points ({@see GuestPullPointOrder}). Invoices whose client has no dwelling cannot be placed on a street, so
 * they follow at the end, in the order they came.
 */
final readonly class HomeCareCards
{
    /** @var \ArrayObject<int, Dwelling|null> the dwellings looked up so far, by id: a house is asked about once per request */
    private \ArrayObject $dwellings;

    /** @var \ArrayObject<int, Family|null> the same for the streets */
    private \ArrayObject $families;

    public function __construct(
        private GuestPullPointOrder $pullPointOrder,
        private DwellingRepository $dwR,
        private FamilyRepository $fR,
    ) {
        $this->dwellings = new \ArrayObject();
        $this->families = new \ArrayObject();
    }

    /**
     * @param iterable<array-key, array<array-key, mixed>|object> $invs the index's filtered invoices (anything else is skipped)
     * @return IterableDataReader<int<0, max>, Inv>
     * @phpstan-return IterableDataReader<int, Inv>
     * @psalm-return IterableDataReader<int<0, max>, Inv>
     */
    public function order(iterable $invs): IterableDataReader
    {
        $all = [];
        foreach ($invs as $inv) {
            if ($inv instanceof Inv) {
                $all[] = $inv;
            }
        }
        $withDwelling = [];
        $withoutDwelling = [];
        foreach ($this->pullPointOrder->order($all)->read() as $inv) {
            if ($this->hasDwelling($inv)) {
                $withDwelling[] = $inv;
            } else {
                $withoutDwelling[] = $inv;
            }
        }
        return new IterableDataReader([...$withDwelling, ...$withoutDwelling]);
    }

    public function data(Inv $inv): HomeCareCardData
    {
        $dwellingId = $inv->getClientDwellingId();
        $dwelling = null === $dwellingId ? null : $this->dwelling($dwellingId);
        $invId = $inv->hasIdentity() ? $inv->reqId() : 0;
        $invNumber = $inv->getNumber() ?? '';
        if (null === $dwelling) {
            return new HomeCareCardData($invId, $invNumber);
        }

        $familyId = $dwelling->getFamilyId();
        $family = null === $familyId ? null : $this->family($familyId);
        $street = $family?->getFamilyName() ?? '';
        $houseNumber = $dwelling->getHouseNumberDisplay();
        $postcode = $dwelling->getPostcode();
        $latitude = $dwelling->getLatitude();
        $longitude = $dwelling->getLongitude();
        $hasGps = null !== $latitude && null !== $longitude;
        $address = trim(trim($houseNumber . ' ' . $street) . ($postcode !== '' ? ', ' . $postcode : ''), ', ');

        return new HomeCareCardData(
            invId: $invId,
            invNumber: $invNumber,
            dwellingId: $dwelling->reqId(),
            street: $street,
            houseNumber: $houseNumber,
            postcode: $postcode,
            pullPoint: $dwelling->isPullPoint(),
            hasGps: $hasGps,
            destination: $hasGps ? $latitude . ',' . $longitude : $address,
            latitude: $latitude,
            longitude: $longitude,
        );
    }

    /**
     * The pull points among these invoices, which must already be in card order, for the downloadable map: each house
     * once however many invoices it has, numbered in run order, with only the ones that have coordinates; the others are
     * counted in `withoutGps`. Houses that are not pull points, and invoices with no dwelling, are not on the map.
     *
     * @param iterable<array-key, array<array-key, mixed>|object> $orderedInvs
     */
    public function pullPointMap(iterable $orderedInvs): PullPointMap
    {
        $pins = [];
        $seen = [];
        $withoutGps = 0;
        foreach ($orderedInvs as $inv) {
            if (!$inv instanceof Inv) {
                continue;
            }
            $card = $this->data($inv);
            if (!$card->pullPoint || null === $card->dwellingId || isset($seen[$card->dwellingId])) {
                continue;
            }
            $seen[$card->dwellingId] = true;
            if (null === $card->latitude || null === $card->longitude) {
                ++$withoutGps;
                continue;
            }
            $pins[] = new PullPointPin(
                count($pins) + 1,
                trim(trim($card->houseNumber . ' ' . $card->street) . ($card->postcode !== '' ? ', ' . $card->postcode : ''), ', '),
                $card->latitude,
                $card->longitude,
            );
        }
        return new PullPointMap($pins, $withoutGps);
    }

    private function hasDwelling(Inv $inv): bool
    {
        $dwellingId = $inv->getClientDwellingId();
        return null !== $dwellingId && null !== $this->dwelling($dwellingId);
    }

    private function dwelling(int $id): ?Dwelling
    {
        if (!$this->dwellings->offsetExists($id)) {
            $this->dwellings->offsetSet($id, $this->dwR->repoDwellingQuery($id));
        }
        return $this->dwellings->offsetGet($id);
    }

    private function family(int $id): ?Family
    {
        if (!$this->families->offsetExists($id)) {
            $this->families->offsetSet($id, $this->fR->repoFamilyquery($id));
        }
        return $this->families->offsetGet($id);
    }
}
