<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use App\Invoice\Setting\SettingRepository;
use Yiisoft\Translator\TranslatorInterface;

/**
 * What a Family is called on screen. Under HomeCare a Family is a street (with its dwellings, postcode and place in the
 * run's order), so while HomeCare is switched on the labels say Street; otherwise, with ordinary product families, they
 * say Family. Only the labels change: the entity, routes and tables keep the name Family.
 */
final class FamilyLabel
{
    /** The Family message key => the message key that says the same of a street. */
    private const array STREET_KEYS = [
        'family' => 'homecare.street',
        'families' => 'homecare.streets',
        'family.add' => 'homecare.street.add',
        'family.name' => 'homecare.street.name',
        'family.search' => 'homecare.street.search',
        'search.family' => 'homecare.search.street',
        'family.already.exists' => 'homecare.street.already.exists',
        'family.history' => 'homecare.street.history',
        'street.order.back.to.families' => 'homecare.street.order.back',
    ];

    /** Whether HomeCare is switched on, which is when a Family is shown as a street. */
    public static function homeCareOn(SettingRepository $settings): bool
    {
        return '1' === $settings->getSetting('homecare_auto_invoice_enabled');
    }

    /** The message key to translate: the street's while HomeCare is on and there is one, otherwise the key itself. */
    public static function key(string $key, bool $homeCare): string
    {
        return $homeCare ? (self::STREET_KEYS[$key] ?? $key) : $key;
    }

    public static function translate(TranslatorInterface $translator, string $key, bool $homeCare): string
    {
        return $translator->translate(self::key($key, $homeCare));
    }

    /** As translate(), reading the HomeCare switch from the settings. */
    public static function forSettings(TranslatorInterface $translator, SettingRepository $settings, string $key): string
    {
        return self::translate($translator, $key, self::homeCareOn($settings));
    }
}
