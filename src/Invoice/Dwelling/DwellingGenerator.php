<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;

/**
 * The Dwelling Generator: makes one Dwelling per house number of a street (Family) from the street's comma list, e.g.
 * "1, 2, 3, 4A, Rose Cottage". An entry is a house number (digits, then up to a few letters) or a name ("Flat B", "Rose
 * Cottage", "2x3"): a name is made as a named dwelling (house number 0, the name kept as the flat/unit). A dwelling that
 * already exists on that street is not made again; it is reported as already there so it can still be linked to a
 * client. An entry that is neither ("-", "0", or longer than the name column) is left out and reported.
 *
 * It replaces what the multiple-product generator did for houses: a client is linked to the Dwelling
 * (Client::dwelling_id), not to a house Product.
 */
final readonly class DwellingGenerator
{
    /** Marks the dwellings made here, as the sign-up and the run import mark theirs. */
    public const string SOURCE = 'generator';

    /** The longest name a dwelling can hold: the flat/unit column. */
    public const int NAME_MAX_LENGTH = 50;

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
            $parsed = self::parseEntry($entry);
            if (null === $parsed) {
                $invalid[] = $entry;
                continue;
            }
            [$numeric, $suffix, $isNumber] = $parsed;
            $key = $isNumber ? $numeric . '|' . ($suffix ?? '') : 'name|' . mb_strtolower($entry);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $dwelling = $isNumber
                ? $this->repository->repoDwellingByFamilyIdAndHouseNumberQuery($familyId, $numeric, $suffix)
                : $this->repository->repoDwellingByFamilyIdAndNameQuery($familyId, $entry);
            if (null !== $dwelling) {
                $this->fillMissingPostcode($dwelling, $postcode);
                $existing[] = $dwelling->reqId();
                continue;
            }
            $created[] = $this->create($familyId, $numeric, $suffix, $postcode, $isNumber ? null : $entry)->reqId();
        }

        return new DwellingGeneration($created, $existing, $invalid);
    }

    /**
     * A house number and its suffix, or a name (house number 0, the name itself kept as the flat/unit); null when the
     * entry is neither.
     *
     * @return array{0: int, 1: ?string, 2: bool}|null
     */
    private static function parseEntry(string $entry): ?array
    {
        [$numeric, $suffix] = DwellingService::parseHouseNumber($entry);
        if (self::isHouseNumber($entry, $numeric)) {
            return [$numeric, $suffix, true];
        }
        return self::isName($entry) ? [0, null, false] : null;
    }

    /** A house number starts with digits, may end in a letter or two, and is above zero. */
    private static function isHouseNumber(string $entry, int $numeric): bool
    {
        return $numeric > 0 && 1 === preg_match('/^\d+\s*[A-Za-z]{0,5}$/', $entry);
    }

    /** A name has a letter or a digit in it (not just a dash), is not a zero, and fits the name column. */
    private static function isName(string $entry): bool
    {
        return 1 === preg_match('/[\p{L}\p{N}]/u', $entry)
            && 1 !== preg_match('/^0+$/', $entry)
            && mb_strlen($entry) <= self::NAME_MAX_LENGTH;
    }

    private function fillMissingPostcode(Dwelling $dwelling, ?string $postcode): void
    {
        if (null === $postcode || '' === $postcode || '' !== $dwelling->getPostcode()) {
            return;
        }
        $dwelling->setPostcode($postcode);
        $this->repository->save($dwelling);
    }

    private function create(int $familyId, int $numeric, ?string $suffix, ?string $postcode, ?string $name = null): Dwelling
    {
        $dwelling = new Dwelling();
        $this->service->saveDwelling($dwelling, [
            'family_id' => $familyId,
            'house_number_numeric' => $numeric,
            'house_number_suffix' => $suffix ?? '',
            'flat_unit' => $name ?? '',
            'postcode' => $postcode ?? '',
            'source' => self::SOURCE,
        ]);

        return $dwelling;
    }
}
