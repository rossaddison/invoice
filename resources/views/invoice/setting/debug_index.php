<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Setting\Setting;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Data\Reader\OrderHelper;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\Filter\Widget\DropdownFilter;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Data\Cycle\Reader\EntityReader $settings
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlFastRouteGenerator
 * @var Yiisoft\Yii\DataView\YiiRouter\UrlCreator $urlCreator
 * @var int $defaultPageSizeOffsetPaginator
 * @var string $alert
 * @var string $csrf
 * @var string $sortString
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsDataSettingsKeyDropDownFilter
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsDataSettingsValueDropDownFilter
 * @psalm-var positive-int $page
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

echo Html::openTag('div', ['class' => 'mb-3']);
echo (new \Yiisoft\Html\Tag\A())
    ->href($urlGenerator->generate('commonerrors/index'))
    ->addClass('btn btn-warning')
    ->content('⚙ Common Errors Check')
    ->render();
echo Html::closeTag('div');

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'setting/debugIndex'))
    ->id('btn-reset')
    ->render();

$toolbarFilter =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('setting_filters_submit')
    ->addClass('btn btn-info me-1')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href('#setting_filters_submit')
    ->id('setting_filters_submit')
    ->render();

// The Content-Security-Policy has no 'unsafe-inline' for scripts, so the inline onChange the dropdown filters render and
// an inline onclick="return confirm(...)" are both blocked. 'native-reset' (submitted by a delegated listener) and
// 'data-confirm' (confirmed by one) are this app's CSP-safe equivalents; see src/typescript/data-actions.ts.
$columns = [
    new DataColumn(
        property: 'id',
        header: $translator->translate('id'),
        content: static fn (Setting $model) => Html::encode($model->reqSettingId()),
        withSorting: true,
    ),
    new DataColumn(
        property: 'setting_key',
        header: $translator->translate('setting.key'),
        content: static fn (Setting $model) => Html::encode($model->getSettingKey()),
        // a long value wraps instead of stretching the table past the window, where the page clips it
        bodyClass: 'text-break',
        withSorting: true,
        filter:  DropdownFilter::widget()
            ->addAttributes(['class' => 'native-reset'])
            ->optionsData($optionsDataSettingsKeyDropDownFilter),
    ),
    new DataColumn(
        property: 'setting_value',
        header: $translator->translate('setting.value'),
        content: static fn (Setting $model) => Html::encode($model->getSettingValue()),
        // a long value wraps instead of stretching the table past the window, where the page clips it
        bodyClass: 'text-break',
        withSorting: true,
        filter:  DropdownFilter::widget()
            ->addAttributes(['class' => 'native-reset'])
            ->optionsData($optionsDataSettingsValueDropDownFilter),
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (Setting $model) use ($urlGenerator): string {
                return $urlGenerator->generate('setting/view', ['setting_id' => $model->reqSettingId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (Setting $model) use ($urlGenerator): string {
                return $urlGenerator->generate('setting/edit', ['setting_id' => $model->reqSettingId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (Setting $model) use ($urlGenerator): string {
                return $urlGenerator->generate('setting/delete', ['setting_id' => $model->reqSettingId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'data-confirm' => $translator->translate('delete.record.warning'),
            ],
        ),
    ]),
];

$urlCreator = new UrlCreator($urlGenerator);
$urlCreator->__invoke([], OrderHelper::stringToArray($sortString));
$sort = Sort::only(['id', 'setting_key', 'setting_value'])
        ->withOrderString($sortString);

$sortedAndPagedPaginator = (new OffsetPaginator($settings))
    ->withPageSize($s->positiveListLimit())
    ->withCurrentPage($page)
    ->withSort($sort)
    ->withToken(PageToken::next((string) $page));

$gridSummary = $s->gridSummary(
    $sortedAndPagedPaginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('settings'),
    '',
);

$toolbarString =  new Form()->post($urlGenerator->generate('setting/debugIndex'))->csrf($csrf)->open()
    .  new A()
    ->href($urlGenerator->generate('setting/add'))
    ->addClass('btn btn-info')
    ->content('➕')
    ->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarFilter)->encode(false)->render()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

echo GridView::widget()
->accessibility(true)
// base.css sets overflow-x: hidden on html, so a table wider than the window loses its right side, and with it the
// action buttons; inside this container it scrolls instead
->containerAttributes(['class' => 'table-responsive'])
// align-top, not align-middle: a long value makes its row tall, and the buttons stay beside the setting's name
->bodyRowAttributes(['class' => 'align-top'])
->tableAttributes(['class' => 'table table-striped text-start h-75','id' => 'table-setting'])
->columns(...$columns)
->dataReader($sortedAndPagedPaginator)
->urlCreator($urlCreator)
// the up and down symbol will appear at first indicating that the column can be sorted
// Ir also appears in this state if another column has been sorted
->sortableHeaderPrepend('<div class="float-end text-secondary text-opacity-50">⭥</div>')
// the up arrow will appear if column values are ascending
->sortableHeaderAscPrepend('<div class="float-end fw-bold">⭡</div>')
// the down arrow will appear if column values are descending
->sortableHeaderDescPrepend('<div class="float-end fw-bold">⭣</div>')
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->urlQueryParameters(['filter_setting_key', 'filter_setting_value'])
->emptyCell($translator->translate('not.set'))
->emptyCellAttributes(['style' => 'color:red'])
->header($translator->translate('setting'))
->id('w439-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($sortedAndPagedPaginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
