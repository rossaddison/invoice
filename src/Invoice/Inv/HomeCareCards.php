<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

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
    public function __construct(
        private GuestPullPointOrder $pullPointOrder,
        private DwellingRepository $dwR,
        private FamilyRepository $fR,
    ) {
    }

    /**
     * @param iterable<array-key, array<array-key, mixed>|object> $invs the index's filtered invoices (anything else is skipped)
     * @return IterableDataReader<int<0, max>, Inv>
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
        $dwelling = null === $dwellingId ? null : $this->dwR->repoDwellingQuery($dwellingId);
        $invId = $inv->hasIdentity() ? $inv->reqId() : 0;
        $invNumber = $inv->getNumber() ?? '';
        if (null === $dwelling) {
            return new HomeCareCardData($invId, $invNumber);
        }

        $familyId = $dwelling->getFamilyId();
        $family = null === $familyId ? null : $this->fR->repoFamilyquery($familyId);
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
        );
    }

    private function hasDwelling(Inv $inv): bool
    {
        $dwellingId = $inv->getClientDwellingId();
        return null !== $dwellingId && null !== $this->dwR->repoDwellingQuery($dwellingId);
    }
}
