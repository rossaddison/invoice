<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingGenerator;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * The Dwelling Generator makes one dwelling per house number of a street's comma list. A house number that already has a
 * dwelling is not made again (but is reported, so it can still be linked), an entry that is a name ("Rose Cottage") is
 * made as a named dwelling, an entry that is neither is left out, and the same house number twice in the list counts once.
 * Virtual data only.
 */
#[Test]
final class DwellingGeneratorTest
{
    private const int STREET = 4;

    /** @var list<array{family: int, number: int, suffix: ?string, source: ?string, name: ?string}> */
    private array $saved = [];

    /**
     * @param array<string, int> $alreadyThere "number|suffix" => dwelling id, for the street
     * @param array<string, int> $namedAlreadyThere name => dwelling id, for the street
     */
    private function generator(array $alreadyThere = [], array $namedAlreadyThere = []): DwellingGenerator
    {
        $this->saved = [];
        $repository = TypedMock::of(DwellingRepository::class);
        $repository->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->andReturnUsing(
            static function (int $family, int $number, ?string $suffix) use ($alreadyThere): ?Dwelling {
                $id = $alreadyThere[$number . '|' . ($suffix ?? '')] ?? null;
                if (null === $id || self::STREET !== $family) {
                    return null;
                }
                $dwelling = new Dwelling();
                $dwelling->setId($id);

                return $dwelling;
            },
        );
        $repository->shouldReceive('repoDwellingByFamilyIdAndNameQuery')->andReturnUsing(
            static function (int $family, string $name) use ($namedAlreadyThere): ?Dwelling {
                $id = $namedAlreadyThere[$name] ?? null;
                if (null === $id || self::STREET !== $family) {
                    return null;
                }
                $dwelling = new Dwelling();
                $dwelling->setId($id);

                return $dwelling;
            },
        );
        $next = 100;
        $repository->shouldReceive('save')->andReturnUsing(function (Dwelling $dwelling) use (&$next): void {
            $dwelling->setId(++$next);
            $this->saved[] = [
                'family' => (int) $dwelling->getFamilyId(),
                'number' => $dwelling->getHouseNumberNumeric(),
                'suffix' => $dwelling->getHouseNumberSuffix(),
                'source' => $dwelling->getSource(),
                'name' => $dwelling->getFlatUnit(),
            ];
        });
        $service = new DwellingService($repository, TypedMock::of(ClientDwellingRepository::class));

        return new DwellingGenerator($repository, $service);
    }

    public function itMakesOneDwellingPerHouseNumber(): void
    {
        $result = $this->generator()->generate(self::STREET, '1, 2, 3');

        Assert::same($result->createdIds, [101, 102, 103]);
        Assert::same($result->existingIds, []);
        Assert::same($result->invalid, []);
        Assert::same(array_column($this->saved, 'number'), [1, 2, 3]);
    }

    public function theDwellingsAreOnTheStreetAndMarkedAsGenerated(): void
    {
        $this->generator()->generate(self::STREET, '7');

        Assert::same(
            $this->saved,
            [['family' => self::STREET, 'number' => 7, 'suffix' => null, 'source' => 'generator', 'name' => null]],
        );
    }

    public function aLetterSuffixIsKeptAndUpperCased(): void
    {
        $this->generator()->generate(self::STREET, '12a, 12B, 14');

        Assert::same(array_column($this->saved, 'suffix'), ['A', 'B', null]);
        Assert::same(array_column($this->saved, 'number'), [12, 12, 14]);
    }

    public function aHouseNumberThatAlreadyHasADwellingIsNotMadeAgainButIsReported(): void
    {
        $result = $this->generator(['2|' => 55, '4|A' => 56])->generate(self::STREET, '1, 2, 4A, 5');

        Assert::same($result->createdIds, [101, 102]);
        Assert::same($result->existingIds, [55, 56]);
        Assert::same(array_column($this->saved, 'number'), [1, 5]);
        // every dwelling is offered for linking, new or old
        Assert::same($result->allIds(), [101, 102, 55, 56]);
    }

    public function theSameHouseNumberTwiceInTheListCountsOnce(): void
    {
        $result = $this->generator()->generate(self::STREET, '3, 3 , 3A, 3a');

        Assert::same(count($result->createdIds), 2);
        Assert::same(array_column($this->saved, 'suffix'), [null, 'A']);
    }

    public function anEntryThatIsNeitherAHouseNumberNorANameIsLeftOutAndReported(): void
    {
        $result = $this->generator()->generate(self::STREET, '1, 0, -, 00, 4, ...');

        Assert::same($result->invalid, ['0', '-', '00', '...']);
        Assert::same(array_column($this->saved, 'number'), [1, 4]);
    }

    public function aNameIsMadeAsANamedDwellingBesideTheHouseNumbers(): void
    {
        $result = $this->generator()->generate(self::STREET, '1, Rose Cottage, 2, Flat B, 2x3');

        Assert::same($result->invalid, []);
        Assert::same(count($result->createdIds), 5);
        Assert::same(array_column($this->saved, 'number'), [1, 0, 2, 0, 0]);
        // the name is kept whole as the flat/unit, with no house number suffix
        Assert::same(array_column($this->saved, 'name'), [null, 'Rose Cottage', null, 'Flat B', '2x3']);
        Assert::same(array_column($this->saved, 'suffix'), [null, null, null, null, null]);
    }

    public function aNamedDwellingThatAlreadyExistsIsNotMadeAgainButIsReported(): void
    {
        $result = $this->generator([], ['Rose Cottage' => 70])->generate(self::STREET, 'Rose Cottage, The Lodge');

        Assert::same($result->existingIds, [70]);
        Assert::same(count($result->createdIds), 1);
        Assert::same(array_column($this->saved, 'name'), ['The Lodge']);
    }

    public function theSameNameTwiceInTheListCountsOnceWhateverItsCase(): void
    {
        $result = $this->generator()->generate(self::STREET, 'The Lodge, the lodge, THE LODGE');

        Assert::same(count($result->createdIds), 1);
    }

    public function aNameLongerThanTheNameColumnIsLeftOutAndReported(): void
    {
        $tooLong = str_repeat('x', DwellingGenerator::NAME_MAX_LENGTH + 1);
        $fits = str_repeat('y', DwellingGenerator::NAME_MAX_LENGTH);

        $result = $this->generator()->generate(self::STREET, $tooLong . ', ' . $fits);

        Assert::same($result->invalid, [$tooLong]);
        Assert::same(array_column($this->saved, 'name'), [$fits]);
    }

    public function emptyEntriesAndAnEmptyListMakeNothing(): void
    {
        Assert::same($this->generator()->generate(self::STREET, '')->allIds(), []);
        Assert::same($this->generator()->generate(self::STREET, ' , ,, ')->allIds(), []);
        Assert::same($this->saved, []);
    }
}
