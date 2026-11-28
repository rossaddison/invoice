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
 * dwelling is not made again (but is reported, so it can still be linked), an entry that is not a house number is left
 * out, and the same house number twice in the list counts once. Virtual data only.
 */
#[Test]
final class DwellingGeneratorTest
{
    private const int STREET = 4;

    /** @var list<array{family: int, number: int, suffix: ?string, source: ?string}> */
    private array $saved = [];

    /**
     * @param array<string, int> $alreadyThere "number|suffix" => dwelling id, for the street
     */
    private function generator(array $alreadyThere = []): DwellingGenerator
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
        $next = 100;
        $repository->shouldReceive('save')->andReturnUsing(function (Dwelling $dwelling) use (&$next): void {
            $dwelling->setId(++$next);
            $this->saved[] = [
                'family' => (int) $dwelling->getFamilyId(),
                'number' => $dwelling->getHouseNumberNumeric(),
                'suffix' => $dwelling->getHouseNumberSuffix(),
                'source' => $dwelling->getSource(),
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

        Assert::same($this->saved, [['family' => self::STREET, 'number' => 7, 'suffix' => null, 'source' => 'generator']]);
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

    public function anEntryThatIsNotAHouseNumberIsLeftOutAndReported(): void
    {
        $result = $this->generator()->generate(self::STREET, '1, Flat B, 0, -, 2x3, 4');

        Assert::same($result->invalid, ['Flat B', '0', '-', '2x3']);
        Assert::same(array_column($this->saved, 'number'), [1, 4]);
    }

    public function emptyEntriesAndAnEmptyListMakeNothing(): void
    {
        Assert::same($this->generator()->generate(self::STREET, '')->allIds(), []);
        Assert::same($this->generator()->generate(self::STREET, ' , ,, ')->allIds(), []);
        Assert::same($this->saved, []);
    }
}
