<?php

declare(strict_types=1);

namespace App\Widget;

use Yiisoft\FormModel\Field;
use Yiisoft\FormModel\FormModelInterface;
use Yiisoft\Html\Html;
use Yiisoft\Translator\TranslatorInterface;

/**
 * A phone number field for a form model: label (with an asterisk when required), the number, a green line saying what it is
 * used for, and the form's own red error under it. src/typescript/phone-field.ts then adds the country calling-code drop-down
 * in front of the number and submits E.164, so a person types only the national number. Without JavaScript the plain input
 * still works with a number that starts with + and the country code, exactly as it did before.
 *
 * Every piece of text is translated here and handed to the script in data attributes, so the script holds no wording.
 */
final readonly class PhoneField
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    /**
     * @param string $property the form model property, which is also the input's id
     * @param string $stored the value as it is stored
     * @param array<string, string> $extraAttributes more attributes for the input
     */
    public function render(
        FormModelInterface $form,
        string $property,
        string $stored,
        PhoneFieldOptions $options,
        array $extraAttributes = [],
    ): string {
        $t = $this->translator;
        $label = Html::encode($t->translate($options->labelKey));
        if ($options->required) {
            $label .= ' <span class="text-danger" aria-hidden="true">*</span>';
        }
        $placeholder = $t->translate($options->placeholderKey);
        $field = Field::telephone($form, $property)
            ->labelConfig(['encode()' => [false]])
            ->label($label)
            ->addInputAttributes([
                'id' => $property,
                'class' => 'form-control form-control-lg',
                'placeholder' => $placeholder,
                'value' => $this->shown($stored, $options->strict),
                'data-phone-field' => '1',
                'data-phone-region' => $options->defaultRegion,
                'data-phone-strict' => $options->strict ? '1' : '0',
                'data-phone-stored' => $stored,
                'data-phone-placeholder' => $placeholder,
                'data-phone-msg-invalid' => $t->translate('phone.invalid'),
                'data-phone-label-code' => $t->translate('phone.country.code'),
                ...$this->countriesAttribute($options->countries),
                ...$extraAttributes,
            ])
            ->addErrorClass('d-block')
            // the theme in use floats the label (the input comes before it); the red error first, the green reassurance under it
            ->template("{input}\n{label}\n{error}\n{hint}")
            ->required($options->required);
        if (null !== $options->hintKey) {
            $field = $field
                ->hintConfig(['encode()' => [false]])
                ->hint(FieldFeedback::hint($t->translate($options->hintKey)));
        }

        return $field->render();
    }

    /**
     * The app's country list for the drop-down, as JSON in a data attribute (the page script reads it). Left out when there is
     * none, and the script then offers every country its phone-number data knows.
     *
     * @param array<string, string> $countries code => name in the current language
     *
     * @return array<string, string>
     */
    private function countriesAttribute(array $countries): array
    {
        if ([] === $countries) {
            return [];
        }

        return ['data-phone-countries' => json_encode($countries, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)];
    }

    /**
     * What a person sees without JavaScript. A stored mobile that does not start with + is a number the server's E.164 rule
     * refuses (a legacy local number such as 07700900000): a + is put in front of it so the missing country code is visible,
     * rather than a silent refusal on save. The script reads the stored value from data-phone-stored instead.
     */
    private function shown(string $stored, bool $strict): string
    {
        if ($strict && '' !== $stored && !str_starts_with($stored, '+')) {
            return '+' . $stored;
        }

        return $stored;
    }
}
