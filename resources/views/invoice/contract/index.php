<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Contract\Contract;
use App\Infrastructure\Persistence\Inv\Inv;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\YiiRouter\UrlCreator;

/**
 * @var App\Invoice\Client\ClientRepository $cR
 * @var App\Invoice\Helpers\DateHelper $dateHelper
 * @var App\Invoice\Inv\InvRepository $iR
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var string $alert
 * @var string $csrf
 */

echo $s->getSetting('disable_flash_messages') == '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'contract/index'))
    ->id('btn-reset')
    ->render();

echo new Div();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Contract $model) => Html::encode($model->reqId()),
    ),
    new DataColumn(
        'id',
        header: $translator->translate('contract.index.button.list'),
        content: static function (Contract $model) use ($urlGenerator, $iR): string {
            $modelId = $model->reqId();
            $invoices = $iR->findAllWithContract($modelId);
            $buttons = '';
            /**
             * @var Inv $invoice
             */
            foreach ($invoices as $invoice) {
                $button = (string) Html::a(
                    $invoice->getNumber() ?? '#',
                    $urlGenerator->generate('inv/view', ['id' => $invoice->reqId()]),
                    ['class' => 'btn btn-primary btn-sm',
                        'data-bs-toggle' => 'tooltip',
                        'title' => $model->getReference(),
                    ],
                );
                $buttons .= $button . str_repeat("&nbsp;", 1);
            }
            return $buttons;
        },
        encodeContent: false,
    ),
    new DataColumn(
        'client_id',
        header: $translator->translate('client'),
        content: static function (Contract $model) use ($cR): string {
            $client = ($cR->repoClientCount($model->reqClientId()) > 0 ?
                    ($cR->repoClientquery($model->reqClientId()))->getClientName() : '');
            return $client;
        },
    ),
    new DataColumn(
        'name',
        header: $translator->translate('contract.name'),
        content: static fn (Contract $model): string => Html::encode($model->getName()),
    ),
    new DataColumn(
        'reference',
        header: $translator->translate('contract.reference'),
        content: static fn (Contract $model): string => Html::encode($model->getReference()),
    ),
    new DataColumn(
        'period_start',
        header: $translator->translate('contract.period.start'),
        content: static fn (Contract $model): string => ($model->getPeriodStart())->format('Y-m-d'),
    ),
    new DataColumn(
        'period_end',
        header: $translator->translate('contract.period.end'),
        content: static fn (Contract $model): string => ($model->getPeriodEnd())->format('Y-m-d'),
    ),
    new ActionColumn(buttons: [
        new ActionButton(
            content: '🔎',
            url: static function (Contract $model) use ($urlGenerator): string {
                return $urlGenerator->generate('contract/view', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('view'),
            ],
        ),
        new ActionButton(
            content: '✎',
            url: static function (Contract $model) use ($urlGenerator): string {
                return $urlGenerator->generate('contract/edit', ['id' => $model->reqId()]);
            },
            attributes: [
                'data-bs-toggle' => 'tooltip',
                'title' => $translator->translate('edit'),
            ],
        ),
        new ActionButton(
            content: '❌',
            url: static function (Contract $model) use ($urlGenerator): string {
                return $urlGenerator->generate('contract/delete', ['id' => $model->reqId()]);
            },
            attributes: [
                'title' => $translator->translate('delete'),
                'onclick' => "return confirm(" . "'" . $translator->translate('delete.record.warning') . "');",
            ],
        ),
    ]),
];

$toolbarString
    =  new Form()->post($urlGenerator->generate('contract/index'))->csrf($csrf)->open()
    .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
    .  new Form()->close();

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('contracts'),
    '',
);

// No URL creator: page links would be "#page=N".
echo GridView::widget()
    ->urlCreator(new UrlCreator($urlGenerator))
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-contract'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('contract.contracts'))
->id('w11-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
