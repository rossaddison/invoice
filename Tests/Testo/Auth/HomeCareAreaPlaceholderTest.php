<?php

declare(strict_types=1);

namespace Tests\Testo\Auth;

use App\Auth\HomeCareAreaPlaceholder;
use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Family\FamilyRepository;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * A resident who says their area is not listed gets a placeholder area. A street that already sits under a placeholder
 * reuses it, so a second resident of the same house meets the first (and the house is seen as taken); a street under a
 * listed area is never reused, and a street nobody has used gets no placeholder here (the caller makes one).
 * Virtual data only.
 */
#[Test]
final class HomeCareAreaPlaceholderTest
{
    private const string STREET = 'Virtual Street';

    private function family(int $id, ?int $areaId, string $name = self::STREET): Family
    {
        $family = new Family();
        $family->setId($id);
        $family->setFamilyName($name);
        if (null !== $areaId) {
            $family->setCategorySecondaryId($areaId);
        }

        return $family;
    }

    private function area(int $id, string $name): CategorySecondary
    {
        $area = new CategorySecondary();
        $area->setId($id);
        $area->setName($name);

        return $area;
    }

    /**
     * @param list<Family> $streetsNamedVirtualStreet
     * @param array<int, CategorySecondary> $areas by id
     */
    private function finder(array $streetsNamedVirtualStreet, array $areas): HomeCareAreaPlaceholder
    {
        $families = TypedMock::of(FamilyRepository::class);
        $families->shouldReceive('repoFamiliesByNameQuery')->andReturnUsing(
            static fn (string $name): array => self::STREET === $name ? $streetsNamedVirtualStreet : [],
        );
        $categories = TypedMock::of(CategorySecondaryRepository::class);
        $categories->shouldReceive('repoCategorySecondaryQuery')->andReturnUsing(
            static fn (?int $id): ?CategorySecondary => $areas[(int) $id] ?? null,
        );

        return new HomeCareAreaPlaceholder($families, $categories);
    }

    public function aStreetUnderAPlaceholderReusesThatPlaceholder(): void
    {
        $finder = $this->finder([$this->family(1, 7)], [7 => $this->area(7, 'not_set_yet_1795875000')]);

        Assert::same($finder->existingFor(self::STREET), 7);
    }

    public function aStreetNobodyHasUsedHasNoPlaceholderYet(): void
    {
        Assert::null($this->finder([], [])->existingFor(self::STREET));
        Assert::null($this->finder([], [])->existingFor('Test Road'));
    }

    public function aStreetUnderAListedAreaIsNeverReused(): void
    {
        $finder = $this->finder([$this->family(1, 3)], [3 => $this->area(3, 'Virtual Meadows')]);

        Assert::null($finder->existingFor(self::STREET));
    }

    public function theStreetWhoseAreaIsAPlaceholderWinsEvenWhenAListedAreaHasTheSameStreet(): void
    {
        $finder = $this->finder(
            [$this->family(1, 3), $this->family(2, 9)],
            [3 => $this->area(3, 'Virtual Meadows'), 9 => $this->area(9, 'not_set_yet_1795876000')],
        );

        Assert::same($finder->existingFor(self::STREET), 9);
    }

    public function theFirstPlaceholderIsUsedWhenSeveralStreetsShareTheName(): void
    {
        $finder = $this->finder(
            [$this->family(1, 8), $this->family(2, 9)],
            [8 => $this->area(8, 'not_set_yet_1795875000'), 9 => $this->area(9, 'not_set_yet_1795876000')],
        );

        Assert::same($finder->existingFor(self::STREET), 8);
    }

    public function aStreetWithNoAreaOrAMissingAreaIsSkipped(): void
    {
        $finder = $this->finder(
            [$this->family(1, null), $this->family(2, 5), $this->family(3, 6)],
            [6 => $this->area(6, 'not_set_yet_1795875000')],
        );

        // family 1 has no area, family 2's area row is gone: only family 3 counts
        Assert::same($finder->existingFor(self::STREET), 6);
    }

    public function aBlankStreetNeverMatches(): void
    {
        $finder = $this->finder([$this->family(1, 7)], [7 => $this->area(7, 'not_set_yet_1795875000')]);

        Assert::null($finder->existingFor(''));
        Assert::null($finder->existingFor('   '));
    }

    public function theStreetIsTrimmedBeforeItIsLookedUp(): void
    {
        $finder = $this->finder([$this->family(1, 7)], [7 => $this->area(7, 'not_set_yet_1795875000')]);

        Assert::same($finder->existingFor('  ' . self::STREET . ' '), 7);
    }
}
