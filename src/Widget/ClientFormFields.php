<?php

declare(strict_types=1);

namespace App\Widget;

use App\Invoice\Client\ClientForm;
use Yiisoft\FormModel\Field;
use Yiisoft\Translator\TranslatorInterface;

final readonly class ClientFormFields
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Client text field with consistent styling; $labelHtml, when given,
     * is the label as HTML in place of the translated $labelKey
     */
    public function clientTextField(
        ClientForm $form,
        string $fieldName,
        string $labelKey,
        bool $required = false,
        ?string $labelHtml = null,
    ): string {
        $hintKey = $required ? 'hint.this.field.is.required' :
                'hint.this.field.is.not.required';
        $cssClass = 'form-control form-control-lg';

        $value = match ($fieldName) {
            'client_name' => $form->client_name,
            'client_surname' => $form->client_surname,
            'client_group' => $form->client_group,
            'client_number' => $form->client_number,
            'client_address_1' => $form->client_address_1,
            'client_address_2' => $form->client_address_2,
            'client_building_number' => $form->client_building_number,
            'client_city' => $form->client_city,
            'client_state' => $form->client_state,
            'client_zip' => $form->client_zip,
            'client_vat_id' => $form->client_vat_id,
            'client_tax_code' => $form->client_tax_code,
            default => null,
        };

        $field = Field::text($form, $fieldName)
            ->label($labelHtml ?? $this->translator->translate($labelKey))
            ->addInputAttributes([
                'class' => $cssClass,
                'placeholder' => $this->translator->translate($labelKey),
                'value' => $value ?? '',
            ]);
        if (null !== $labelHtml) {
            // the label carries the Post Code Finder links
            $field = $field->labelConfig(['encode()' => [false]]);
        }

        if ($required) {
            $field =
            $field->required(true)->hint($this->translator->translate($hintKey));
        } else {
            $field = $field->required(false);
        }

        return $field->render();
    }

    /**
     * Client email field
     */
    public function clientEmailField(ClientForm $form): string
    {
        return Field::email($form, 'client_email')
            ->label($this->translator->translate('email'))
            ->addInputAttributes([
                'placeholder'  => $this->translator->translate('email.placeholder'),
                'value'        => $form->client_email ?? '',
                'class'        => 'form-control form-control-lg',
                'id'           => 'client_email',
                'autocomplete' => 'email',
            ])
            ->required(false)
            ->hint($this->translator->translate('hint.this.field.is.not.required'))
            ->render();
    }

    /**
     * Client telephone field
     * @param array<string, string> $extraAttributes
     * @param array<array-key, mixed> $countries the app's country list (code => name) for the phone drop-down
     */
    public function clientTelephoneField(
        ClientForm $form,
        string $fieldName,
        string $labelKey,
        array $extraAttributes = [],
        array $countries = [],
    ): string {
        $value = match ($fieldName) {
            'client_mobile' => $form->client_mobile,
            'client_phone' => $form->client_phone,
            'client_fax' => $form->client_fax,
            default => null,
        };

        $placeholderKey = $fieldName === 'client_mobile' ? 'mobile.placeholder' : $labelKey;
        // mobile and phone are drawn by PhoneField: a country drop-down in front of the number, E.164 submitted, a red
        // line with an icon when the number cannot be read, and for a mobile a green line saying what it is used for
        if ($fieldName === 'client_mobile' || $fieldName === 'client_phone') {
            $isMobile = $fieldName === 'client_mobile';

            return new PhoneField($this->translator)->render(
                $form,
                $fieldName,
                (string) $value,
                new PhoneFieldOptions(
                    labelKey: $labelKey,
                    placeholderKey: $placeholderKey,
                    strict: $isMobile,
                    hintKey: $isMobile ? 'phone.hint.mobile' : null,
                    countries: $this->countryNames($countries),
                ),
                $extraAttributes,
            );
        }
        // fax: a plain telephone field (the legacy-number note on E.164 now lives in PhoneField::shown())
        $field = Field::telephone($form, $fieldName)
            ->label($this->translator->translate($labelKey))
            ->addInputAttributes([
                'placeholder' => $this->translator->translate($placeholderKey),
                'value' => $value ?? '',
                'class' => 'form-control form-control-lg',
                'id' => $fieldName,
                ...$extraAttributes,
            ])
            ->required(false);

        return $field->render();
    }

    /**
     * @param array<array-key, mixed> $countries
     *
     * @return array<string, string> only the entries that are a name for a code
     */
    private function countryNames(array $countries): array
    {
        $names = [];
        /** @var scalar|null $name */
        foreach ($countries as $code => $name) {
            if (is_string($name) && '' !== $name) {
                $names[(string) $code] = $name;
            }
        }

        return $names;
    }

    /**
     * Client URL field
     */
    public function clientUrlField(ClientForm $form): string
    {
        return Field::url($form, 'client_web')
            ->label($this->translator->translate('web'))
            ->addInputAttributes([
                'placeholder' => $this->translator->translate('web'),
                'value' => $form->client_web ?? '',
                'class' => 'form-control form-control-lg',
                'id' => 'client_web',
            ])
            ->required(false)
            ->render();
    }

    /**
     * Client title selection dropdown
     * @param array<string> $titleOptions
     */
    public function clientTitleSelect(ClientForm $form, array $titleOptions): string
    {
        return Field::select($form, 'client_title')
            ->label($this->translator->translate('client.title'))
            ->addInputAttributes(['class' => 'form-control form-control-lg'])
            ->value($form->client_title)
            ->prompt($this->translator->translate('none'))
            ->optionsData($titleOptions)
            ->required(false)
            ->render();
    }

    /**
     * Client language selection dropdown
     * @param array<string, string> $languageOptions
     */
    public function clientLanguageSelect(
        ClientForm $form,
        array $languageOptions,
        string $selectedLanguage
    ): string {
        return Field::select($form, 'client_language')
            ->label($this->translator->translate('language'))
            ->addInputAttributes(['class' => 'form-control form-control-lg',
                'id' => 'client_language'])
            ->value(strlen($form->client_language ?? '') > 0 ?
                    $form->client_language : $selectedLanguage)
            ->optionsData($languageOptions)
            ->required(false)
            ->render();
    }

    /**
     * Client country select dropdown
     * @param array<string, string> $countryOptions
     */
    public function clientCountrySelect(
        ClientForm $form,
        array $countryOptions,
        string $selectedCountry
    ): string {
        return Field::select($form, 'client_country')
            ->label($this->translator->translate('country'))
            ->addInputAttributes([
                'id' => 'client_country',
                'class' => 'form-control form-control-lg',
            ])
            ->value($form->client_country ?? $selectedCountry)
            ->optionsData($countryOptions)
            ->required(false)
            ->render();
    }
}
