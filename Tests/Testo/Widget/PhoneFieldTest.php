<?php

declare(strict_types=1);

namespace Tests\Testo\Widget;

use App\Invoice\Client\ClientForm;
use App\Widget\ClientFormFields;
use App\Widget\FieldFeedback;
use App\Widget\PhoneField;
use App\Widget\PhoneFieldOptions;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Validator;

/**
 * The phone field renders the input the page script builds the country drop-down around, with the text it needs already
 * translated into data attributes, a green line saying what the number is used for, and the form's own red error under
 * it. Without the script the plain input still works. Virtual data only.
 */
#[Test]
final class PhoneFieldTest
{
    private function translator(): TranslatorInterface
    {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => '[' . $id . ']');

        return $translator;
    }

    /**
     * @param array<string, string> $extra
     */
    private function mobile(string $stored = '', bool $required = false, array $extra = []): string
    {
        $form = new ClientForm();
        $form->client_mobile = $stored;

        return (new PhoneField($this->translator()))->render(
            $form,
            'client_mobile',
            $stored,
            new PhoneFieldOptions('mobile', 'mobile.placeholder', '', true, $required, 'phone.hint.mobile'),
            $extra,
        );
    }

    public function theInputIsATelephoneFieldThePageScriptCanFind(): void
    {
        $html = $this->mobile();

        Assert::true(str_contains($html, 'type="tel"'));
        Assert::true(str_contains($html, 'id="client_mobile"'));
        // ClientForm has no form name, so the field is posted as plain client_mobile
        Assert::true(str_contains($html, 'name="client_mobile"'));
        Assert::true(str_contains($html, 'data-phone-field="1"'));
        Assert::true(str_contains($html, 'data-phone-strict="1"'));
    }

    public function everyTextTheScriptShowsIsTranslatedHere(): void
    {
        $html = $this->mobile();

        Assert::true(str_contains($html, 'data-phone-msg-invalid="[phone.invalid]"'));
        Assert::true(str_contains($html, 'data-phone-label-code="[phone.country.code]"'));
        Assert::true(str_contains($html, 'data-phone-placeholder="[mobile.placeholder]"'));
        Assert::true(str_contains($html, 'placeholder="[mobile.placeholder]"'));
    }

    public function aGreenLineWithATickSaysWhatTheNumberIsUsedFor(): void
    {
        $html = $this->mobile();

        Assert::true(str_contains($html, 'text-success'));
        Assert::true(str_contains($html, FieldFeedback::HINT_ICON));
        Assert::true(str_contains($html, '[phone.hint.mobile]'));
    }

    public function theHintIsEncodedSoATranslationCannotInjectMarkup(): void
    {
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            static fn (string $id): string => 'phone.hint.mobile' === $id ? '<script>alert(1)</script>' : $id,
        );

        $html = (new PhoneField($translator))->render(
            new ClientForm(),
            'client_mobile',
            '',
            new PhoneFieldOptions('mobile', 'mobile.placeholder', '', true, false, 'phone.hint.mobile'),
        );

        Assert::false(str_contains($html, '<script>'));
        Assert::true(str_contains($html, '&lt;script&gt;'));
    }

    public function aRequiredFieldIsMarkedWithAnAsterisk(): void
    {
        $required = $this->mobile('', true);
        $optional = $this->mobile('', false);

        Assert::true(str_contains($required, 'text-danger'));
        Assert::true(str_contains($required, '*'));
        Assert::true(str_contains($required, 'required'));
        Assert::false(str_contains($optional, 'aria-hidden="true">*'));
    }

    public function theCountryTheDropDownStartsOnComesFromTheCaller(): void
    {
        $html = $this->mobile('', false, ['data-phone-region' => 'FR']);

        Assert::true(str_contains($html, 'data-phone-region="FR"'));
    }

    public function aStoredNumberIsPassedToTheScriptAsItIsStored(): void
    {
        $html = $this->mobile('+441632960123');

        Assert::true(str_contains($html, 'data-phone-stored="+441632960123"'));
        Assert::true(str_contains($html, 'value="+441632960123"'));
    }

    public function aLegacyLocalMobileShowsAPlusWithoutJavaScriptButTheScriptGetsTheStoredNumber(): void
    {
        $html = $this->mobile('01632960123');

        // what a person without JavaScript sees: the missing "+" made visible
        Assert::true(str_contains($html, 'value="+01632960123"'));
        // what the script reads: the number as stored, which it can read for the country
        Assert::true(str_contains($html, 'data-phone-stored="01632960123"'));
    }

    public function aFreeFormatPhoneIsNotStrictAndHasNoHint(): void
    {
        $form = new ClientForm();
        $form->client_phone = '01632 960123 ext 4';

        $html = (new PhoneField($this->translator()))->render(
            $form,
            'client_phone',
            '01632 960123 ext 4',
            new PhoneFieldOptions('phone', 'phone'),
        );

        Assert::true(str_contains($html, 'data-phone-strict="0"'));
        // not touched: no "+" put in front of a free-format phone
        Assert::true(str_contains($html, 'value="01632 960123 ext 4"'));
        Assert::false(str_contains($html, 'text-success'));
    }

    public function theFormsOwnErrorShowsUnderTheFieldAndIsNotHiddenByTheInputGroup(): void
    {
        // a real validation run, as the controller does: 01632960123 is not E.164, so the server rule refuses it
        $form = new ClientForm();
        $form->client_mobile = '01632960123';
        $form->processValidationResult((new Validator())->validate($form));

        $html = (new PhoneField($this->translator()))->render(
            $form,
            'client_mobile',
            '01632960123',
            new PhoneFieldOptions('mobile', 'mobile.placeholder', '', true, false, 'phone.hint.mobile'),
        );

        Assert::true(str_contains($html, 'is invalid.'));
        // the script puts the input in an input-group, where Bootstrap only shows feedback that says so
        Assert::true(str_contains($html, 'class="d-block"') || str_contains($html, 'd-block'));
        // the red error comes before the green reassurance
        Assert::true(strpos($html, 'is invalid.') < strpos($html, '[phone.hint.mobile]'));
    }

    public function theAppCountryListIsHandedToTheScriptInTheUsersLanguage(): void
    {
        $html = (new PhoneField($this->translator()))->render(
            new ClientForm(),
            'client_mobile',
            '',
            new PhoneFieldOptions('mobile', 'mobile.placeholder', 'VN', true, false, null, ['VN' => 'Việt Nam', 'GB' => 'Vương quốc Anh']),
        );

        Assert::true(str_contains($html, 'data-phone-countries='));
        // the names are written as they are, not as \u escapes, and the quotes of the JSON are escaped for the attribute
        Assert::true(str_contains($html, 'Việt Nam'));
        Assert::true(str_contains($html, '&quot;GB&quot;:&quot;Vương quốc Anh&quot;'));
    }

    public function noCountryListMeansNoAttributeAndTheScriptOffersEveryCountry(): void
    {
        Assert::false(str_contains($this->mobile(), 'data-phone-countries'));
    }

    public function theClientFormPassesTheListButOnlyEntriesThatAreANameForACode(): void
    {
        $html = (new ClientFormFields($this->translator()))->clientTelephoneField(
            new ClientForm(),
            'client_mobile',
            'mobile',
            [],
            ['GB' => 'United Kingdom', 'FR' => '', 'DE' => 123, 'IT' => null],
        );

        Assert::true(str_contains($html, '&quot;GB&quot;:&quot;United Kingdom&quot;'));
        Assert::false(str_contains($html, '&quot;FR&quot;'));
        Assert::false(str_contains($html, '&quot;DE&quot;'));
        Assert::false(str_contains($html, '&quot;IT&quot;'));
    }

    public function faxDoesNotGetTheList(): void
    {
        $html = (new ClientFormFields($this->translator()))->clientTelephoneField(
            new ClientForm(),
            'client_fax',
            'fax',
            [],
            ['GB' => 'United Kingdom'],
        );

        Assert::false(str_contains($html, 'data-phone-countries'));
    }

    public function theLabelComesAfterTheInputBecauseTheThemeInUseFloatsIt(): void
    {
        $html = $this->mobile();

        // the active theme gives the container form-floating and puts the input before its label; label first would break it
        Assert::true(strpos($html, '<input') < strpos($html, '<label'));
    }

    public function theClientFormUsesItForMobileAndPhoneButNotForFax(): void
    {
        $fields = new ClientFormFields($this->translator());
        $form = new ClientForm();

        $mobile = $fields->clientTelephoneField($form, 'client_mobile', 'mobile', ['data-phone-region' => 'GB']);
        $phone = $fields->clientTelephoneField($form, 'client_phone', 'phone', ['data-phone-region' => 'GB']);
        $fax = $fields->clientTelephoneField($form, 'client_fax', 'fax');

        Assert::true(str_contains($mobile, 'data-phone-field') && str_contains($mobile, 'data-phone-strict="1"'));
        Assert::true(str_contains($mobile, '[phone.hint.mobile]'));
        Assert::true(str_contains($phone, 'data-phone-field') && str_contains($phone, 'data-phone-strict="0"'));
        Assert::false(str_contains($fax, 'data-phone-field'));
    }

    public function theFeedbackHelperDrawsTheTwoLinesAndEncodesTheText(): void
    {
        $hint = FieldFeedback::hint('Kept <secure>');
        $error = FieldFeedback::error('Not a number');

        Assert::true(str_contains($hint, 'text-success') && str_contains($hint, 'bi-check-circle-fill'));
        Assert::true(str_contains($hint, 'Kept &lt;secure&gt;'));
        Assert::true(str_contains($error, 'text-danger') && str_contains($error, 'bi-exclamation-circle-fill'));
        Assert::true(str_contains($error, 'role="alert"'));
    }
}
