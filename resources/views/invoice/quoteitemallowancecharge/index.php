<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\QuoteItemAllowanceCharge\QuoteItemAllowanceCharge;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Invoice\Helpers\NumberHelper $numberHelper
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var string $alert
 * @var string $csrf
 * @var string $quote_item_id
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate(
        $currentRoute->getName() ?? 'quoteitemallowancecharge/index',
        [],
        ['quote_item_id' => $quote_item_id],
    ))
    ->id('btn-reset')
    ->render();

$backButton =  new A()
    ->addAttributes([
        'type' => 'reset',
        'onclick' => 'window.history.back()',
        'class' => 'btn btn-primary me-1',
        'id' => 'btn-cancel',
    ])
    ->content('⬅ ️' . $translator->translate('back'))
    ->render();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (QuoteItemAllowanceCharge $model) => $model->reqId(),
    ),
    new DataColumn(
        header: $translator->translate('allowance.or.charge.reason.code'),
        content: static fn (QuoteItemAllowanceCharge $model) =>
            $model->getAllowanceCharge()?->getReasonCode() ?? '',
    ),
    new DataColumn(
        content: static function (QuoteItemAllowanceCharge $model)
            use ($translator): string {
            // LooseEqualityComparison
            if ($model->getAllowanceCharge()?->getIdentifier() === true) {
                return  $translator->translate('allowance.or.charge.charge');
            } else {
                return $translator->translate('allowance.or.charge.allowance');
            }
        },
    ),
    new DataColumn(
        header: $translator->translate('allowance.or.charge.reason'),
        content: static fn (QuoteItemAllowanceCharge $model) =>
            $model->getAllowanceCharge()?->getReason() ?? '',
    ),
    new DataColumn(
        header: $translator->translate('allowance.or.charge.amount'),
        content: static function (QuoteItemAllowanceCharge $model)
            use ($numberHelper): string {
            // show the charge in brackets
            // LooseEqualityComparison
            if ($model->getAllowanceCharge()?->getIdentifier() !== true) {
                return '('
                . $numberHelper->formatCurrency($model->getAmount()) . ')';
            } else {
                return $numberHelper->formatCurrency($model->getAmount());
            }
        },
    ),
    new DataColumn(
        header: $translator->translate('vat'),
        content: static function (QuoteItemAllowanceCharge $model)
            use ($numberHelper): string {
            // show the charge in brackets
            // LooseEqualityComparison
            if ($model->getAllowanceCharge()?->getIdentifier() !== true) {
                return '('
                    . $numberHelper->formatCurrency($model->getVatOrTax()) . ')';
            } else {
                return $numberHelper->formatCurrency($model->getVatOrTax());
            }
        },
    ),
    new DataColumn(
        header: $translator->translate('edit'),
        content: static function (QuoteItemAllowanceCharge $model)
            use ($urlGenerator): A {
            return Html::a(
                Html::tag('i', '', ['class' => 'bi bi-pencil']),
                    $urlGenerator->generate('quoteitemallowancecharge/edit',
                        ['id' => $model->reqId()]), []);
        },
    ),
    new DataColumn(
        header: $translator->translate('view'),
        content: static function (QuoteItemAllowanceCharge $model)
            use ($urlGenerator): A {
                return Html::a(Html::tag('i', '',
                    ['class' => 'bi-eye']),
                        $urlGenerator->generate('quoteitemallowancecharge/view',
                            ['id' => $model->reqId()]), []);
        },
    ),
    new DataColumn(
        header: $translator->translate('delete'),
        content: static function (QuoteItemAllowanceCharge $model)
            use ($translator, $urlGenerator): A {
            return Html::a(
                Html::tag(
                    'button',
                    Html::tag('i', '', ['class' => 'bi-trash']),
                    [
                        'type' => 'submit',
                        'class' => 'dropdown-item',
                        'onclick' => "return confirm("
                        . "'"
                        . $translator->translate('delete.record.warning') . "');",
                    ],
                ),
                $urlGenerator->generate('quoteitemallowancecharge/delete',
                    ['id' => $model->reqId()]),
                [],
            );
        },
        encodeContent: false,
    ),
];

$gridSummary =  $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('allowance.or.charge.item'),
    '',
);

$toolbarString
    =  new Form()->post(
        $urlGenerator->generate('quoteitemallowancecharge/index'))
                     ->csrf($csrf)
                     ->open()
    .  new A()
    ->href($urlGenerator->generate('quoteitemallowancecharge/add',
        ['quote_item_id' => $quote_item_id]))
    ->addClass('text-decoration-none')
    ->content('➕ ' . $translator->translate('allowance.or.charge.item.add'))
    ->render()
    .  new Div()->addClass('float-end m-3')
                ->content($toolbarReset)
                ->encode(false)
                ->render()
    .  new Div()->addClass('float-end m-3')
                ->content($backButton)
                ->encode(false)
                ->render()
    .  new Form()->close();

echo GridView::widget()
    ->urlCreator(new UrlCreator($urlGenerator))
    ->accessibility(true)
    ->bodyRowAttributes(['class' => 'align-middle'])
    ->tableAttributes(
        ['class' => 'table table-striped text-center h-75',
            'id' => 'table-quoteitemallowancecharge'])
    ->columns(...$columns)
    ->dataReader($paginator)
    ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
    ->header($translator->translate('allowance.or.charge.item.quote'))
    ->id('w18-grid')
    ->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
    ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
    ->summaryTemplate($gridSummary)
    ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
    ->noResultsText($translator->translate('no.records'))
    ->toolbar($toolbarString);
