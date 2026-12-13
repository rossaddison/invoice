<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\CustomField\CustomField;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;

/**
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var array $custom_value_fields
 * @var array $custom_tables
 * @var int $defaultPageSizeOffsetPaginator
 * @var string $alert
 * @var string $csrf
 * @var string $page
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static function (CustomField $model): string {
            return Html::encode($model->reqId());
        },
    ),
    new DataColumn(
        'table',
        header: $translator->translate('table'),
        content: static function (CustomField $model) use ($s, $custom_tables): string {
            if (strlen($table = $model->getTable() ?? '') > 0) {
                return Html::encode(ucfirst($s->lang((string) $custom_tables[$table])));
            }
            return '';
        },
    ),
    new DataColumn(
        'label',
        header: $translator->translate('label'),
        content: static function (CustomField $model): string {
            return Html::encode(ucfirst($model->getLabel() ?? '#'));
        },
    ),
    new DataColumn(
        'type',
        header: $translator->translate('type'),
        content: static function (CustomField $model) use ($translator): string {
            $alpha = str_replace("-", ".", strtolower($model->getType()));
            return Html::encode($translator->translate('' . $alpha . ''));
        },
    ),
    new DataColumn(
        'order',
        header: $translator->translate('order'),
        content: static function (CustomField $model): string {
            return Html::encode($model->getOrder());
        },
    ),
    new DataColumn(
        'type',
        header: $translator->translate('values'),
        content: static function (CustomField $model) use ($custom_value_fields,
                $urlGenerator): string|A {
            if (in_array($model->getType(), $custom_value_fields)) {
                return  new A()
                       ->href($urlGenerator->generate('customvalue/field', ['id' => $model->reqId()]))
                       ->addClass('btn btn-secondary text-decoration-none')
                       ->addAttributes([
                           'style' => 'background:lightblue',
                       ])
                       ->content('| | |');
            }
            return '';
        },
        encodeContent: false,
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (CustomField $model) use ($urlGenerator): string {
                return $urlGenerator->generate('customfield/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (CustomField $model) use ($urlGenerator): string {
                return $urlGenerator->generate('customfield/edit', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (CustomField $model) use ($urlGenerator): string {
                return $urlGenerator->generate('customfield/delete', ['id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];

$toolbarString
    =  new Form()->post($urlGenerator->generate('customfield/index', ['page' => $page]))
               ->csrf($csrf)
               ->open()
                .  new A()
                    ->href($urlGenerator->generate('customfield/add'))
                    ->addClass('btn btn-info')
                    ->content('➕')
                    ->render()
                .  new Div()
                    ->addClass('float-end m-3')
                    ->content($gridComponents->toolbarReset($urlGenerator))
                    ->encode(false)->render()
                .  new Form()->close();

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('custom.fields'),
    '',
);
// No URL creator: page links would be "#page=N".
echo GridView::widget()
    ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-customfield'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('custom.fields'))
->multiSort(true)
->id('w75-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
