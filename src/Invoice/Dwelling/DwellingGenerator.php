<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;

/**
 * The Dwelling Generator: makes one Dwelling per house number of a street (Family) from the street's comma list, e.g.
 * "1, 2, 3, 4A". A house number that already has a Dwelling on that street is not made again; it is reported as already
 * there so it can still be linked to a client. An entry that is not a house number ("Flat B", "-", "0") is left out and
 * reported, never saved as a strange dwelling.
 *
 * It replaces what the multiple-product generator did for houses: a client is linked to the Dwelling
 * (Client::dwelling_id), not to a house Product.
 */
final readonly class DwellingGenerator
{
    /** Marks the dwellings made here, as the sign-up and the run import mark theirs. */
    public const string SOURCE = 'generator';

    public function __construct(
        private DwellingRepository $repository,
        private DwellingService $service,
    ) {
    }

    /**
     * @param ?string $postcode the street's postcode: given to each dwelling made, and to an existing dwelling that has
     *                          none (a postcode already on a dwelling is never overwritten)
     */
    public function generate(int $familyId, string $commalist, ?string $postcode = null): DwellingGeneration
    {
        $created = [];
        $existing = [];
        $invalid = [];
        $seen = [];
        foreach (explode(',', $commalist) as $entry) {
            $entry = trim($entry);
            if ('' === $entry) {
                continue;
            }
            [$numeric, $suffix] = DwellingService::parseHouseNumber($entry);
            if (!self::isHouseNumber($entry, $numeric)) {
                $invalid[] = $entry;
                continue;
            }
            $key = $numeric . '|' . ($suffix ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $dwelling = $this->repository->repoDwellingByFamilyIdAndHouseNumberQuery($familyId, $numeric, $suffix);
            if (null !== $dwelling) {
                $this->fillMissingPostcode($dwelling, $postcode);
                $existing[] = $dwelling->reqId();
                continue;
            }
            $created[] = $this->create($familyId, $numeric, $suffix, $postcode)->reqId();
        }

        return new DwellingGeneration($created, $existing, $invalid);
    }

    /** A house number starts with digits, may end in a letter or two, and is above zero. */
    private static function isHouseNumber(string $entry, int $numeric): bool
    {
        return $numeric > 0 && 1 === preg_match('/^\d+\s*[A-Za-z]{0,5}$/', $entry);
    }

    private function fillMissingPostcode(Dwelling $dwelling, ?string $postcode): void
    {
        if (null === $postcode || '' === $postcode || '' !== $dwelling->getPostcode()) {
            return;
        }
        $dwelling->setPostcode($postcode);
        $this->repository->save($dwelling);
    }

    private function create(int $familyId, int $numeric, ?string $suffix, ?string $postcode): Dwelling
    {
        $dwelling = new Dwelling();
        $this->service->saveDwelling($dwelling, [
            'family_id' => $familyId,
            'house_number_numeric' => $numeric,
            'house_number_suffix' => $suffix ?? '',
            'postcode' => $postcode ?? '',
            'source' => self::SOURCE,
        ]);

        return $dwelling;
    }
}
