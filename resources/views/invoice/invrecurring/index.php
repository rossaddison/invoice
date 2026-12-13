<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\InvRecurring\InvRecurring;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Span;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\ColumnInterface;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Infrastructure\Persistence\InvRecurring\InvRecurring $invRecurring
 * @var App\Invoice\Helpers\DateHelper $dateHelper
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var array $recur_frequencies
 * @var bool $visible
 * @var int $decimalPlaces
 * @var int $defaultPageSizeOffsetPaginator
 * @var string $alert
 * @var string $csrf
 * @var string $status
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

/**
 * @var ColumnInterface[] $columns
 */
$columns = [
    new DataColumn(
        'next',
        header: $translator->translate('status'),
        content: static function (InvRecurring $model) use ($translator): string {
            $active = null !== $model->getNext();
            return (new Span())
                ->addClass($active ? 'btn btn-success' : 'btn btn-danger')
                ->content($translator->translate($active ? 'active' : 'inactive'))
                ->render();
        },
        encodeContent: false,
    ),
    new DataColumn(
        'inv_id',
        header: $translator->translate('base.invoice'),
        content: static function (InvRecurring $model) use ($urlGenerator): A {
            return  new A()
                    ->addClass('text-decoration-none')
                    ->content($model->getInv()?->getNumber() ?? '#')
                    ->href($urlGenerator->generate('inv/view', ['id' => (string) 
                        $model->reqInvId()]));
        },
        encodeContent: false,
    ),
    new DataColumn(
        'id',
        header: $translator->translate('date.created'),
        content: static fn (InvRecurring $model)
        => Html::encode(!is_string($dateCreated = $model->getInv()?->getDateCreated()) && null !== $dateCreated ? $dateCreated->format('Y-m-d') : ''),
        withSorting: false,
    ),
    new DataColumn(
        'start',
        header: $translator->translate('start.date'),
        content: static fn (InvRecurring $model)
        => Html::encode(!is_string($recurringStart = $model->getStart()) ? $recurringStart->format('Y-m-d') : ''),
    ),
    new DataColumn(
        'end',
        header: $translator->translate('end.date'),
        content: static fn (InvRecurring $model)
        => Html::encode(!is_string($recurringEnd = $model->getEnd()) && null !== $recurringEnd
                     ? $recurringEnd->format('Y-m-d') : ''),
    ),
    new DataColumn(
        'frequency',
        header: $translator->translate('every'),
        content: static fn (InvRecurring $model)
        => Html::encode($translator->translate((string) $recur_frequencies[$model->getFrequency()])),
    ),
    new DataColumn(
        'next',
        header: $translator->translate('next.date'),
        content: static fn (InvRecurring $model)
        => Html::encode(!is_string($recurringNext = $model->getNext()) && null !== $recurringNext
                     ? $recurringNext->format('Y-m-d') : ''),
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: static function (InvRecurring $model): string {
                return null !== $model->getNext() ? '🛑' : '🏃';
            },
            url: static function (InvRecurring $model) use ($urlGenerator): string {
                $active = null !== $model->getNext();
                return $urlGenerator->generate($active ? 'invrecurring/stop' : 'invrecurring/start', ['id' => $model->reqId()]);
            },
            attributes: function (InvRecurring $model) use ($translator): array {
                return [
                    'data-bs-toggle' => 'tooltip',
                    'title' => $translator->translate(null !== $model->getNext() ? 'stop' : 'start'),
                ];
            },
        ),
        new ActionButton(
            content: '🔎',
            url: static function (InvRecurring $model) use ($urlGenerator): string {
                return $urlGenerator->generate('invrecurring/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (InvRecurring $model) use ($urlGenerator): string {
                return $urlGenerator->generate('invrecurring/delete', ['id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];

$toolbarString
    =  new Form()->post($urlGenerator->generate('invrecurring/index'))->csrf($csrf)->open()
    .  new Form()->close();
$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('invoices'),
    '',
);
// Without a URL creator the grid makes every page link "#page=N", which goes nowhere.
echo GridView::widget()
  ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-left'])
->tableAttributes(['class' => 'table table-striped table-responsive h-75', 'id' => 'table-invoice'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('recurring.invoices'))
->id('w31-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
