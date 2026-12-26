<?php

declare(strict_types=1);

namespace Tests\Testo\Widget;

use App\Invoice\CompanyPrivate\CompanyPrivateForm;
use App\Widget\CompanyPrivateFormFields;
use ReflectionProperty;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The company's start date field: a real date is shown as Y-m-d, a string a
 * failed save left behind falls back to today's date, and no date at all, or a
 * blank one (a new record), leaves the field empty. Virtual data only.
 *
 * @see CompanyPrivateFormFields::companyPrivateDateField()
 */
#[Test]
final class CompanyPrivateFormFieldsDateTest
{
    private function html(mixed $startDate, string $field = 'start_date'): string
    {
        $form = new CompanyPrivateForm();
        $property = new ReflectionProperty(CompanyPrivateForm::class, $field);
        $property->setValue($form, $startDate);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldIgnoreMissing('');

        $fields = new CompanyPrivateFormFields($translator);

        return $fields->companyPrivateDateField($form, $field, 'Date');
    }

    public function aRealDateIsShownAsYearMonthDay(): void
    {
        Assert::true(str_contains($this->html(new \DateTimeImmutable('2026-03-04')), 'value="2026-03-04"'));
    }

    public function aStringThatIsNotADateFallsBackToToday(): void
    {
        $today = (new \DateTimeImmutable('now'))->format('Y-m-d');

        Assert::true(str_contains($this->html('not a date'), 'value="' . $today . '"'));
    }

    public function aSubmittedDateIsKeptWhenTheFormIsShownAgain(): void
    {
        Assert::true(str_contains($this->html('2027-01-31'), 'value="2027-01-31"'));
        $end = $this->html('2027-01-31', 'end_date');
        Assert::true(str_contains($end, 'value="2027-01-31"'));
    }

    public function anImpossibleSubmittedDateFallsBackToToday(): void
    {
        $today = (new \DateTimeImmutable('now'))->format('Y-m-d');

        $html = $this->html('2027-02-30');
        Assert::true(str_contains($html, 'value="' . $today . '"'));
    }

    public function aBlankStringLeavesTheFieldEmptyNotToday(): void
    {
        $today = (new \DateTimeImmutable('now'))->format('Y-m-d');

        Assert::false(str_contains($this->html(''), 'value="' . $today . '"'));
        Assert::false(str_contains($this->html(''), 'value="2'));
    }

    public function noDateLeavesTheFieldEmpty(): void
    {
        Assert::false(str_contains($this->html(null), 'value="2'));
    }
}
