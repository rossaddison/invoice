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
    private function html(mixed $startDate): string
    {
        $form = new CompanyPrivateForm();
        (new ReflectionProperty(CompanyPrivateForm::class, 'start_date'))->setValue($form, $startDate);
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldIgnoreMissing('');

        return (new CompanyPrivateFormFields($translator))->companyPrivateDateField($form, 'start_date', 'Start date');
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
