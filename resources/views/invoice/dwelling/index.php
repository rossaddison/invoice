<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Dwelling\DwellingListReturn;
use App\Invoice\Dwelling\DwellingStatusFilter;
use App\Invoice\Inv\Widget\HomeCareCardHtml;
use App\Invoice\Inv\Widget\HomeCareCardLabels;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Input\Checkbox;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\Base\DataContext;
use Yiisoft\Yii\DataView\GridView\Column\CheckboxColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Infrastructure\Persistence\Dwelling\Dwelling $dwelling
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var int $defaultPageSizeOffsetPaginator
 * @var string $alert
 * @var string $csrf
 * @psalm-var array<int, string> $families
 * @var int $filterFamilyId 0 = every street
 * @var bool $pullPointsOnly only the pull points
 * @var App\Invoice\Dwelling\DwellingStatusFilter $status the active dwellings (the default), the inactive ones or all
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$toolbarReset =  new A()
  ->addAttributes(['type' => 'reset'])
  ->addClass('btn btn-danger me-1 ajax-loader')
  ->content( new I()->addClass('bi bi-bootstrap-reboot'))
  ->href($urlGenerator->generate($currentRoute->getName() ?? 'dwelling/index'))
  ->id('btn-reset')
  ->render();

// The street, Active/Inactive choice and page this list is on: put on each edit link, so after the save the person lands
// back here, not on the unfiltered first page.
$listReturn = DwellingListReturn::build(
    $filterFamilyId,
    $status,
    $paginator->getCurrentPage(),
    $pullPointsOnly,
);

// The ticked dwellings and the Active and Inactive buttons belong to a form of their own by its id, so it can sit
// outside the toolbar form. The street, Active/Inactive/All choice and page ride on its address, to come back here.
$activeFormId = 'dwelling-active-form';
$activeForm = new Form()
    ->post($urlGenerator->generate('dwelling/setActive', [], $listReturn))
    ->csrf($csrf)
    ->id($activeFormId)
    ->addAttributes(['hx-boost' => 'false'])
    ->open()
    . new Form()->close();
// Emoji, so the buttons read the same in every language; the tooltip is the translated word.
$activeButtons = Html::tag(
    'div',
    Html::button('🏃✅', [
        'type' => 'submit',
        'form' => $activeFormId,
        'name' => 'set_active',
        'value' => '1',
        'class' => 'btn btn-success',
        'id' => 'btn-dwellings-active',
        'data-bs-toggle' => 'tooltip',
        'title' => $translator->translate('active'),
        'aria-label' => $translator->translate('active'),
    ])->render()
    . Html::button('⚰️⬜', [
        'type' => 'submit',
        'form' => $activeFormId,
        'name' => 'set_active',
        'value' => '0',
        'class' => 'btn btn-secondary',
        'id' => 'btn-dwellings-inactive',
        'data-bs-toggle' => 'tooltip',
        'title' => $translator->translate('inactive'),
        'aria-label' => $translator->translate('inactive'),
    ])->render(),
    ['class' => 'btn-group me-2', 'role' => 'group'],
)->encode(false)->render();

// The pull point column also carries the GPS button of the invoice index cards.
$gpsLabels = HomeCareCardLabels::fromTranslator($translator);
$gpsUrl = $urlGenerator->generate('dwelling/setGps');
$gpsCell = static fn (Dwelling $model): string => HomeCareCardHtml::gpsControl(
    $model->reqId(),
    null !== $model->getLatitude() && null !== $model->getLongitude(),
    $gpsLabels,
    $gpsUrl,
    $csrf,
);

$columns = [
    new CheckboxColumn(
        content: static function (Checkbox $input, DataContext $context) use ($activeFormId): string {
            $dwelling = $context->data;
            if (!$dwelling instanceof Dwelling) {
                return '';
            }
            return $input
                ->addAttributes([
                    'id' => 'dwelling-' . $dwelling->reqId(),
                    'name' => 'dwelling_ids[]',
                    'form' => $activeFormId,
                ])
                ->value($dwelling->reqId())
                ->render();
        },
        multiple: false,
    ),
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Dwelling $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        'family_id',
        header: $translator->translate('dwelling.family'),
        content: static fn (Dwelling $model) => Html::encode($families[$model->getFamilyId() ?? 0] ?? ''),
    ),
    new DataColumn(
        'house_number_numeric',
        header: $translator->translate('dwelling.house.number'),
        content: static fn (Dwelling $model) => Html::encode($model->getHouseNumberDisplay()),
    ),
    new DataColumn(
        'flat_unit',
        header: $translator->translate('dwelling.flat.unit'),
        content: static fn (Dwelling $model) => Html::encode($model->getFlatUnit() ?? ''),
    ),
    new DataColumn(
        'note',
        header: $translator->translate('note'),
        content: static fn (Dwelling $model) => Html::encode($model->getNote() ?? ''),
    ),
    new DataColumn(
        'postcode',
        header: $translator->translate('dwelling.postcode'),
        content: static fn (Dwelling $model) => Html::encode($model->getPostcode()),
    ),
    new DataColumn(
        'water_point',
        header: $translator->translate('dwelling.water.point'),
        content: static fn (Dwelling $model) => $model->hasWaterPoint() ? '✔' : '',
    ),
    new DataColumn(
        'contracted',
        header: $translator->translate('contracted'),
        content: static fn (Dwelling $model) => $model->isContracted() ? '✔' : '',
    ),
    new DataColumn(
        'active',
        header: $translator->translate('active'),
        content: static fn (Dwelling $model) => $model->isActive() ? '✔' : '',
    ),
    new DataColumn(
        'pull_point',
        header: $translator->translate('dwelling.pull.point'),
        content: static function (Dwelling $model) use ($gpsCell): string {
            return $model->isPullPoint() ? '✔ ' . $gpsCell($model) : '';
        },
        encodeContent: false,
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: function (Dwelling $model) use ($urlGenerator): string {
                /** @psalm-suppress InvalidArgument */
                return $urlGenerator->generate('dwelling/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: function (Dwelling $model) use ($urlGenerator, $listReturn): string {
                /** @psalm-suppress InvalidArgument */
                return $urlGenerator->generate('dwelling/edit', ['id' => $model->reqId()], $listReturn);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: function (Dwelling $model) use ($urlGenerator, $listReturn): string {
                /** @psalm-suppress InvalidArgument */
                return $urlGenerator->generate('dwelling/delete', ['id' => $model->reqId()], $listReturn);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                // not an inline onclick: the CSP (script-src 'self') ignores it; data-actions.ts asks before following
                'data-confirm' => $translator->translate('delete.record.warning'),
                'hx-boost' => 'false',
            ],
        ),
    ]),
];

// A plain GET form: choosing a street reloads the list with ?family_id=N (the blank choice shows every street), and the
// Active/Inactive/All choice with ?active=1, ?active=0 or ?active=all. Active is the default.
$familyOptions = Html::tag('option', $translator->translate('all'), ['value' => ''])->render();
foreach ($families as $familyId => $familyName) {
    $familyOptions .= Html::tag('option', Html::encode($familyName), [
        'value' => (string) $familyId,
        'selected' => $familyId === $filterFamilyId,
    ])->encode(false)->render();
}
$activeOptions = '';
foreach (DwellingStatusFilter::cases() as $choice) {
    $activeOptions .= Html::tag('option', $translator->translate($choice->labelKey()), [
        'value' => $choice->value,
        'selected' => $choice === $status,
    ])->render();
}
$pullPointCheckbox = Html::tag('label', Html::checkbox('pull_point', '1')
    ->checked($pullPointsOnly)->addClass('form-check-input me-1')->render()
    . Html::encode($translator->translate('dwelling.pull.point.only')), [
    'class' => 'ms-2 me-1',
])->encode(false)->render();
$familyFilter = new Form()
    ->get($urlGenerator->generate('dwelling/index'))
    ->addClass('d-inline-block ms-2')
    ->open()
    . Html::tag('select', $familyOptions, [
        'name' => 'family_id',
        'class' => 'form-select d-inline-block w-auto',
        'aria-label' => $translator->translate('dwelling.family'),
    ])->encode(false)->render()
    . Html::tag('select', $activeOptions, [
        'name' => 'active',
        'class' => 'form-select d-inline-block w-auto ms-1',
        'aria-label' => $translator->translate('active'),
    ])->encode(false)->render()
    . $pullPointCheckbox
    . Html::submitButton('🔍', ['class' => 'btn btn-primary ms-1'])
    . new Form()->close();

$toolbarString =  new Form()->post($urlGenerator->generate('dwelling/index'))->csrf($csrf)->open()
    .  new A()
        ->href($urlGenerator->generate('dwelling/add'))
        ->addClass('text-decoration-none')
        ->content('➕')
        ->render()
    .  new Div()->addClass('float-end m-3')->content($activeButtons . $toolbarReset)->encode(false)->render()
    .  new Form()->close()
    . $familyFilter
    . $activeForm;

$gridSummary = $s->gridSummary($paginator, $translator, (int) $s->getSetting('default_list_limit'), $translator->translate('dwelling.plural'), '');

// Without a URL creator the grid makes every page link "#page=N", which goes nowhere. The chosen street rides along in
// each page link (urlQueryParameters) so page 2 of a street is still that street, and likewise the inactive choice.
$urlCreator = new UrlCreator($urlGenerator);

echo GridView::widget()
  ->urlCreator($urlCreator)
  ->urlQueryParameters(
      ($filterFamilyId > 0 ? ['family_id' => (string) $filterFamilyId] : [])
      + $status->query()
      + ($pullPointsOnly ? ['pull_point' => '1'] : []),
  )
  ->accessibility(true)
  ->bodyRowAttributes(['class' => 'align-middle'])
  ->tableAttributes(['class' => 'table table-striped text-center', 'id' => 'table-dwelling'])
  ->columns(...$columns)
  ->dataReader($paginator)
  ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
  ->header($translator->translate('dwelling.plural'))
  ->id('w372-grid')
  ->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
  ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
  ->summaryTemplate($gridSummary)
  ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
  ->noResultsText($translator->translate('no.records'))
  ->toolbar($toolbarString);
