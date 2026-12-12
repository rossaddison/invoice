<?php

declare(strict_types=1);

namespace App\Auth;

use App\Auth\Form\HomeCareSignupForm;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use App\Invoice\Family\FamilyRepository;

/**
 * Finds the Dwelling a HomeCare signup names, among the dwellings staff have already entered. The public signup used to
 * create the street and the dwelling when they did not exist, so anyone, or any bot, could fill the street and dwelling
 * lists with addresses that are not real. It now only accepts an address that is already there.
 *
 * @api
 */
final class HomeCareKnownAddress
{
    public function __construct(
        private readonly FamilyRepository $families,
        private readonly DwellingRepository $dwellings,
    ) {
    }

    /**
     * @param int $categorySecondaryId the area chosen on the form, or HomeCareSignupForm::NEW_AREA_SECONDARY_CATEGORY_ID
     *                                 when the person does not know it, in which case a street of that name in any area counts
     */
    public function find(string $street, string $buildingNumber, int $categorySecondaryId): ?Dwelling
    {
        $street = trim($street);
        $buildingNumber = trim($buildingNumber);
        if ('' === $street || '' === $buildingNumber) {
            return null;
        }
        foreach ($this->streets($street, $categorySecondaryId) as $family) {
            $dwelling = $this->dwellingOnStreet($family->reqId(), $buildingNumber);
            if (null !== $dwelling) {
                return $dwelling;
            }
        }
        return null;
    }

    /**
     * @return list<\App\Infrastructure\Persistence\Family\Family>
     */
    private function streets(string $street, int $categorySecondaryId): array
    {
        if (HomeCareSignupForm::NEW_AREA_SECONDARY_CATEGORY_ID === $categorySecondaryId) {
            return $this->families->repoFamiliesByNameQuery($street);
        }
        $family = $this->families->repoFamilyByNameAndSecondaryCategoryQuery($street, $categorySecondaryId);
        return null === $family ? [] : [$family];
    }

    private function dwellingOnStreet(int $familyId, string $buildingNumber): ?Dwelling
    {
        [$numeric, $suffix] = DwellingService::parseHouseNumber($buildingNumber);
        $dwelling = $this->dwellings->repoDwellingByFamilyIdAndHouseNumberQuery($familyId, $numeric, $suffix);
        if (null !== $dwelling || 0 !== $numeric) {
            return $dwelling;
        }
        // a named dwelling ("Rose Cottage") has house number 0 and keeps its name as the flat/unit
        return $this->dwellings->repoDwellingByFamilyIdAndNameQuery($familyId, $buildingNumber);
    }
}
