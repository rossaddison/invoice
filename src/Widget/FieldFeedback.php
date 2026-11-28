<?php

declare(strict_types=1);

namespace App\Widget;

use Yiisoft\Html\Html;

/**
 * The two kinds of line under a form field, drawn the same everywhere: a reassuring hint in green with a tick (what the
 * answer is used for), and a problem in red with an icon (why it cannot be accepted). The text is encoded here, so a
 * caller passes plain text. src/typescript/phone-field.ts draws its red line with the same classes and icon.
 */
final class FieldFeedback
{
    public const string HINT_ICON = 'bi bi-check-circle-fill';
    public const string ERROR_ICON = 'bi bi-exclamation-circle-fill';

    /** A green line with a tick: safe to use as a field's hint with its encoding switched off. */
    public static function hint(string $text): string
    {
        return '<span class="text-success">' . self::icon(self::HINT_ICON) . Html::encode($text) . '</span>';
    }

    /** A red line with an icon. */
    public static function error(string $text): string
    {
        return '<span class="text-danger" role="alert">' . self::icon(self::ERROR_ICON) . Html::encode($text) . '</span>';
    }

    private static function icon(string $classes): string
    {
        return '<i class="' . $classes . ' me-1" aria-hidden="true"></i>';
    }
}
