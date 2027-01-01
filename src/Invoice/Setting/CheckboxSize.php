<?php

declare(strict_types=1);

namespace App\Invoice\Setting;

/**
 * The size of every checkbox, chosen under Settings > Bootstrap5
 * (bootstrap5_checkbox_size): the value to use, and the CSS that applies it.
 *
 * The staff and guest layouts get the rules from invoice/css/overrides.css; the
 * storefront loads only Bootstrap, so its layout writes RULES into the page.
 * A test keeps the two copies the same.
 */
final class CheckboxSize
{
    /** The setting's key, in the settings table and as the form field name. */
    public const string SETTING_KEY = 'bootstrap5_checkbox_size';

    public const int DEFAULT = 20;

    public const int MIN = 16;

    public const int MAX = 40;

    /** Switches (role="switch", or inside .form-switch) keep their own shape. */
    public const string RULES
        = 'input[type="checkbox"]:not([role="switch"], '
        . '.form-switch .form-check-input) {'
        . ' width: var(--checkbox-size, 20px);'
        . ' height: var(--checkbox-size, 20px); }'
        . ' .form-check:has(> input[type="checkbox"].form-check-input)'
        . ':not(.form-switch) {'
        . ' padding-left: calc(var(--checkbox-size, 20px) + 0.5rem);'
        . ' min-height: var(--checkbox-size, 20px); }'
        . ' .form-check:not(.form-switch)'
        . ' > input[type="checkbox"].form-check-input {'
        . ' margin-left: calc(-1 * (var(--checkbox-size, 20px) + 0.5rem)); }';

    /**
     * The size in px for a saved setting. Only a setting never saved (empty)
     * takes the default; a stored '0' is a value and is clamped to the minimum.
     */
    public static function fromSetting(string $saved): int
    {
        $size = '' === $saved ? self::DEFAULT : (int) $saved;

        return max(self::MIN, min(self::MAX, $size));
    }

    /** The variable and the rules, for a page that does not load overrides.css. */
    public static function css(int $px): string
    {
        return ':root { --checkbox-size: ' . $px . 'px; } ' . self::RULES;
    }
}
