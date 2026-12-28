<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Family\FamilyFilterLabels;
use Testo\Assert;
use Testo\Test;

/**
 * The dwelling list's street filter shows each street with its category
 * primary and secondary, so one street on two runs reads as two choices.
 * Virtual data only.
 */
#[Test]
final class FamilyFilterLabelsTest
{
    private function street(
        int $id,
        string $name,
        ?int $primary,
        ?int $secondary,
    ): Family {
        $family = new Family($name);
        $family->setId($id);
        if (null !== $primary) {
            $family->setCategoryPrimaryId($primary);
        }
        if (null !== $secondary) {
            $family->setCategorySecondaryId($secondary);
        }

        return $family;
    }

    public function aStreetIsFollowedByItsPrimaryAndSecondary(): void
    {
        $labels = FamilyFilterLabels::build(
            [$this->street(1, 'Sample Way', 3, 8)],
            [3 => 'Monthly day'],
            [8 => 'ZZ1 2'],
        );

        Assert::same($labels, [1 => 'Sample Way · Monthly day · ZZ1 2']);
    }

    public function theSameStreetOnTwoRunsIsTwoChoices(): void
    {
        $labels = FamilyFilterLabels::build(
            [
                $this->street(1, 'Sample Way', 4, 9),
                $this->street(2, 'Sample Way', 3, 8),
            ],
            [3 => 'Monthly day', 4 => 'Bi-monthly day'],
            [8 => 'ZZ1 2', 9 => 'ZZ1 2'],
        );

        Assert::same($labels, [
            1 => 'Sample Way · Bi-monthly day · ZZ1 2',
            2 => 'Sample Way · Monthly day · ZZ1 2',
        ]);
    }

    public function aPartThatIsNotKnownIsLeftOut(): void
    {
        $labels = FamilyFilterLabels::build(
            [
                $this->street(1, 'Orchard Close', null, 8),
                $this->street(2, 'Meadow Rise', 3, null),
                $this->street(3, 'Plain Road', 99, 98),
            ],
            [3 => 'Monthly day'],
            [8 => 'ZZ1 2'],
        );

        Assert::same($labels, [
            2 => 'Meadow Rise · Monthly day',
            1 => 'Orchard Close · ZZ1 2',
            3 => 'Plain Road',
        ]);
    }

    public function theChoicesAreSortedSoAStreetsRunsSitTogether(): void
    {
        $labels = FamilyFilterLabels::build(
            [
                $this->street(1, 'b street', 3, 8),
                $this->street(2, 'A Street', 3, 8),
            ],
            [3 => 'Day'],
            [8 => 'Run'],
        );

        Assert::same(array_keys($labels), [2, 1]);
    }

    public function somethingThatIsNotAStreetIsSkipped(): void
    {
        $rows = [['family_name' => 'a row'], new Family('Unsaved')];

        Assert::same(FamilyFilterLabels::build($rows, [], []), []);
    }
}
