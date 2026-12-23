<?php

declare(strict_types=1);

namespace App\Invoice\Php;

use Yiisoft\Html\Html;

/**
 * The strip an administrator sees above a page when PHP needs attention.
 * Kept here so the three layouts share one line, not three copies.
 */
final class PhpWarningBanner
{
    public static function html(
        ?string $warning,
        string $url,
        string $linkText,
    ): string {
        if ($warning === null) {
            return '';
        }
        return Html::div(
            Html::encode($warning) . ' ' . Html::a($linkText, $url)->render(),
            ['class' => 'alert alert-danger text-center rounded-0 mb-0'],
        )->encode(false)->render();
    }
}
