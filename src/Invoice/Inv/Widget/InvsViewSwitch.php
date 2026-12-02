<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use Yiisoft\Html\Html;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The HomeCare switch above the invoice index: the grid ("Table") or one card per house ("Cards"). Each side is a
 * plain link to the same page with `?view=...`, keeping the filters in the query but dropping the page number,
 * since the two views do not page alike.
 */
final class InvsViewSwitch
{
    private const string ROUTE_INDEX = 'inv/index';

    /**
     * @param array<array-key, mixed> $queryParams the current request's query parameters
     */
    public static function html(
        bool $cardView,
        UrlGeneratorInterface $urlGenerator,
        array $queryParams,
        TranslatorInterface $translator,
    ): string {
        $kept = array_diff_key($queryParams, ['page' => true, 'view' => true]);
        $link = static fn (string $view, string $label, bool $active): string => Html::a(
            Html::encode($label),
            $urlGenerator->generate(self::ROUTE_INDEX, [], ['view' => $view] + $kept),
            [
                'class' => 'btn btn-sm ' . ($active ? 'btn-primary active' : 'btn-outline-primary'),
                'aria-pressed' => $active ? 'true' : 'false',
            ]
        )->encode(false)->render();

        return Html::div(
            $link('table', '▤ ' . $translator->translate('homecare.view.table'), !$cardView)
            . $link('cards', '▦ ' . $translator->translate('homecare.view.cards'), $cardView),
            ['class' => 'btn-group mb-3', 'role' => 'group', 'id' => 'inv-view-switch']
        )->encode(false)->render();
    }
}
