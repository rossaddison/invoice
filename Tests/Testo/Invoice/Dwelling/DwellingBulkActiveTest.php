<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Invoice\Dwelling\DwellingBulkActive;
use Testo\Assert;
use Testo\Test;

/**
 * The dwelling list's Active and Inactive buttons post the ticked dwellings and
 * which way to set them; inactive also notes the dwelling as Cancelled, added to
 * what the note says and never repeated. Virtual data only.
 */
#[Test]
final class DwellingBulkActiveTest
{
    public function onlyPlainPositiveNumbersAreTickedDwellings(): void
    {
        Assert::same(
            DwellingBulkActive::ids(
                ['4', '9', 'x', '0', '-2', '4', '7; DROP', ['3']],
            ),
            [4, 9],
        );
    }

    public function nothingTickedIsNoDwellings(): void
    {
        Assert::same(DwellingBulkActive::ids(null), []);
        Assert::same(DwellingBulkActive::ids('4'), []);
        Assert::same(DwellingBulkActive::ids([]), []);
    }

    public function theButtonValueIsTheDirection(): void
    {
        Assert::same(DwellingBulkActive::flag('1'), true);
        Assert::same(DwellingBulkActive::flag('0'), false);
        Assert::same(DwellingBulkActive::flag('2'), null);
        Assert::same(DwellingBulkActive::flag(null), null);
        Assert::same(DwellingBulkActive::flag(1), null);
    }

    public function inactiveNotesADwellingWithNoNoteAsCancelled(): void
    {
        Assert::same(DwellingBulkActive::noteFor(null, false), 'Cancelled');
        Assert::same(DwellingBulkActive::noteFor('  ', false), 'Cancelled');
    }

    public function inactiveAddsCancelledToWhatTheNoteSays(): void
    {
        Assert::same(
            DwellingBulkActive::noteFor('Fronts only', false),
            'Fronts only. Cancelled',
        );
        Assert::same(
            DwellingBulkActive::noteFor('Fronts only.', false),
            'Fronts only. Cancelled',
        );
    }

    public function cancelledIsNeverRepeated(): void
    {
        Assert::same(DwellingBulkActive::noteFor('Cancelled', false), 'Cancelled');
        Assert::same(DwellingBulkActive::noteFor('CANCELLED.', false), 'CANCELLED.');
        Assert::same(
            DwellingBulkActive::noteFor('Gate. cancelled', false),
            'Gate. cancelled',
        );
    }

    public function spacingAroundCancelledDoesNotMakeItANewEntry(): void
    {
        foreach ([
            "Fronts only.  Cancelled",
            "Fronts only.\tCancelled",
            "Fronts only.Cancelled",
            "Fronts only,  cancelled ",
            "Fronts only;\tCANCELLED.",
            "Fronts only\nCancelled",
            "Fronts only\r\n Cancelled",
        ] as $note) {
            Assert::same(DwellingBulkActive::noteFor($note, false), $note);
        }
    }

    public function theWordCancelledInsideALongerEntryDoesNotCount(): void
    {
        Assert::same(
            DwellingBulkActive::noteFor('Not cancelled yet', false),
            'Not cancelled yet. Cancelled',
        );
    }

    public function activeLeavesANoteWithoutCancelledAlone(): void
    {
        Assert::same(DwellingBulkActive::noteFor(null, true), null);
        Assert::same(DwellingBulkActive::noteFor('Fronts only', true), 'Fronts only');
        Assert::same(
            DwellingBulkActive::noteFor('Not cancelled yet', true),
            'Not cancelled yet',
        );
    }

    public function activeTakesCancelledOutAndKeepsTheRest(): void
    {
        $cases = [
            'Cancelled' => null,
            '  cancelled. ' => null,
            'Fronts only. Cancelled' => 'Fronts only',
            'Fronts only. Cancelled. Cancelled' => 'Fronts only',
            'Cancelled. Gate code 12' => 'Gate code 12',
            'Gate, Cancelled, dog' => 'Gate, dog',
            "Gate\nCancelled\nDog" => "Gate\nDog",
        ];
        foreach ($cases as $note => $expected) {
            Assert::same(DwellingBulkActive::noteFor($note, true), $expected);
        }
    }

    public function cancellingThenReactivatingGivesTheOldNoteBack(): void
    {
        $cancelled = DwellingBulkActive::noteFor('Fronts only', false);

        Assert::same(DwellingBulkActive::noteFor($cancelled, true), 'Fronts only');
    }

    public function aLongNoteIsTrimmedSoCancelledStillFits(): void
    {
        $note = DwellingBulkActive::noteFor(str_repeat('a', 255), false);

        Assert::same(strlen((string) $note), 255);
        Assert::true(str_ends_with((string) $note, '. Cancelled'));
    }
}
