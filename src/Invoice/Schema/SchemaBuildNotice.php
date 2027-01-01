<?php

declare(strict_types=1);

namespace App\Invoice\Schema;

use Yiisoft\Html\Html;

/**
 * Tells a signed-in user that the ORM schema is being rebuilt. With
 * BUILD_DATABASE set, every request rebuilds it (config/common/params.php),
 * and on a fast server the rebuild is hard to notice. The strip is the
 * marker the page script (schema-build-notice.ts) looks for: it shows a
 * "please wait" overlay when a link or form is used, because the next page
 * is the one that pays for the rebuild.
 */
final class SchemaBuildNotice
{
    public const string ELEMENT_ID = 'schema-build-notice';

    /**
     * Same test as the schema provider's mode: anything PHP calls true.
     *
     * @param array<array-key, bool|int|float|string|array|object|null> $env
     */
    public static function isOn(array $env): bool
    {
        $value = $env['BUILD_DATABASE'] ?? '';
        return is_string($value) ? $value !== '' && $value !== '0' : false;
    }

    /**
     * @param array<array-key, bool|int|float|string|array|object|null> $env
     */
    public static function html(
        array $env,
        bool $signedIn,
        string $message,
        string $loading,
        string $tookLabel,
        float $seconds,
    ): string {
        if (!$signedIn || !self::isOn($env)) {
            return '';
        }
        $took = $tookLabel . ' ' . number_format($seconds, 1);
        return Html::div(
            Html::encode($message . ' ' . $took),
            [
                'id' => self::ELEMENT_ID,
                'class' => 'alert alert-warning text-center rounded-0 mb-0',
                'role' => 'status',
                'data-loading-text' => $loading,
            ],
        )->encode(false)->render();
    }
}
