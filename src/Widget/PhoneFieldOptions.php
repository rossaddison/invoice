<?php

declare(strict_types=1);

namespace App\Widget;

/**
 * How one phone field is drawn: which translation keys, which country the drop-down starts on, and whether the server
 * insists on E.164.
 */
final readonly class PhoneFieldOptions
{
    /**
     * @param string $labelKey translation key of the label
     * @param string $placeholderKey translation key of the placeholder shown until the page script knows an example number
     * @param string $defaultRegion ISO 3166-1 alpha-2 code the country drop-down starts on, '' for none
     * @param bool $strict true when the server requires E.164 (a mobile), false for a free-format phone
     * @param bool $required true to mark the field as required with an asterisk (and the browser's required attribute)
     * @param string|null $hintKey translation key of the green reassurance line, null for none
     * @param array<string, string> $countries the app's own country list in the current language (code => name, from
     *     CountryHelper::getCountryList()); the drop-down offers these countries, so it matches the form's country select
     */
    public function __construct(
        public string $labelKey,
        public string $placeholderKey,
        public string $defaultRegion = '',
        public bool $strict = false,
        public bool $required = false,
        public ?string $hintKey = null,
        public array $countries = [],
    ) {
    }
}
