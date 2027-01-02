<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareRunSheetEmail;

use App\Invoice\HomeCareRunSheetEmail\RunSheetEmailCommand;
use App\Invoice\HomeCareRunSheetEmail\RunSheetEmailStatus;
use App\Invoice\HomeCareRunSheetEmail\RunSheetRecipients;
use Testo\Assert;
use Testo\Test;

#[Test]
final class RunSheetRecipientsTest
{
    public function addressesAreSplitOnCommasSemicolonsAndSpaces(): void
    {
        $field = "a@example.test, b@example.test;c@example.test\nd@example.test";

        Assert::same(
            ['a@example.test', 'b@example.test', 'c@example.test', 'd@example.test'],
            RunSheetRecipients::parse($field),
        );
    }

    public function notAnAddressIsDroppedAndDuplicatesKeptOnce(): void
    {
        $field = 'a@example.test, nonsense, A@example.test, @example.test';

        Assert::same(['a@example.test'], RunSheetRecipients::parse($field));
    }

    public function anEmptyOrMissingFieldGivesNoAddresses(): void
    {
        Assert::same([], RunSheetRecipients::parse(null));
        Assert::same([], RunSheetRecipients::parse('  ,; '));
    }

    public function nothingToSendIsNotAFailureButAMissingTemplateIs(): void
    {
        Assert::false(RunSheetEmailStatus::NoRun->isFailure());
        Assert::false(RunSheetEmailStatus::AlreadySent->isFailure());
        Assert::false(RunSheetEmailStatus::Sent->isFailure());
        Assert::true(RunSheetEmailStatus::NoTemplate->isFailure());
        Assert::true(RunSheetEmailStatus::NoRecipients->isFailure());
        Assert::true(RunSheetEmailStatus::Failed->isFailure());
    }

    public function theDateOptionDefaultsToTodayAndRejectsImpossibleDates(): void
    {
        $today = new \DateTimeImmutable('today');

        Assert::same($today->format('Y-m-d'), $this->day(null));
        Assert::same('2027-01-05', $this->day('2027-01-05'));
        Assert::same('none', $this->day('2027-02-30'));
        Assert::same('none', $this->day('05/01/2027'));
    }

    private function day(mixed $option): string
    {
        return RunSheetEmailCommand::date($option)?->format('Y-m-d') ?? 'none';
    }
}
