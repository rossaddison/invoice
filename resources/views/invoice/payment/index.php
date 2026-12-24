<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Payment\Payment;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\Form;
use Yiisoft\Html\Tag\I;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;

/**
 * @var App\Invoice\Helpers\DateHelper $dateHelper
 * @var App\Invoice\InvAmount\InvAmountRepository $iaR
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\GridComponents $gridComponents
 * @var App\Widget\Button $button
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Yii\DataView\YiiRouter\UrlCreator $urlCreator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var int $defaultPageSizeOffsetPaginator
 * @var bool $canEdit
 * @var bool $canView
 * @var string $alert
 * @var string $csrf
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$gridSummary = $s->gridSummary(
    $paginator,
    $translator,
    (int) $s->getSetting('default_list_limit'),
    $translator->translate('payments'),
    '',
);

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'payment/index'))
    ->id('btn-reset')
    ->render();

// Build enabled payment gateways list once for use in the refund column
$enabledGateways = $s->paymentGatewaysEnabledDriverList();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Payment $model): int => $model->reqId(),
    ),
    new DataColumn(
        header: $translator->translate('refund'),
        visible: $canEdit && !empty($enabledGateways),
        content: static function (Payment $model) use ($urlGenerator, $enabledGateways, $translator): string {
            $dropdownId = 'refund-drop-' . Html::encode((string) $model->reqId());
            $items = '';
            foreach ($enabledGateways as $gateway) {
                $displayName = str_replace('_', ' ', (string) $gateway);
                $url = $urlGenerator->generate('paymentinformation/refund', [
                    'payment_id' => $model->reqId(),
                    'gateway' => $gateway,
                ]);
                $confirmText = sprintf(
                    $translator->translate('refund.confirm'), $displayName);
                $items .= '<li><a class="dropdown-item" href="'
                    . Html::encode($url) . '" onclick="return confirm(\''
                    . Html::encode($confirmText)
                    . '\');">' . Html::encode($displayName) . '</a></li>';
            }
            return '<div class="dropdown d-inline-block">'
                . '<button class="btn btn-sm btn-outline-danger dropdown-toggle"'
                . ' type="button" id="' . $dropdownId . '"'
                . ' data-bs-toggle="dropdown" aria-expanded="false">'
                . '↩️ ' . Html::encode($translator->translate('refund'))
                . '</button>'
                . '<ul class="dropdown-menu" aria-labelledby="'
                . $dropdownId . '">' . $items . '</ul></div>';
        },
        encodeContent: false,
    ),
    new DataColumn(
        property: 'paymentDateFilter',
        header: $translator->translate('payment.date'),
        content: static fn (Payment $model): string|DateTimeImmutable => !is_string(
                $date = $model->getPaymentDate()) ? $date->format('Y-m-d') : '',
        filter: true,
    ),
    new DataColumn(
        property: 'paymentAmountFilter',
        header: $translator->translate('amount'),
        content: static function (Payment $model) use ($s): string {
            return $s->formatCurrency($model->getAmount() >= 0.00
                                       ? $model->getAmount() : 0.00);
        },
        filter: true,
    ),
    new DataColumn(
        'note',
        header: $translator->translate('note'),
        content: static fn (Payment $model): string => Html::encode($model->getNote()),
    ),
    new DataColumn(
        'inv_id',
        header: $translator->translate('invoice'),
        content: static function (Payment $model) use ($urlGenerator): A {
            return Html::a($model->getInv()?->getNumber() ?? '',
                    $urlGenerator->generate('inv/view',
                            ['id' => $model->reqInvId()]),
                    ['class' => 'text-decoration-none',
                     'data-bs-toggle' => 'tooltip',
                     'title' => $model->getInv()?->getClient()?->getClientFullName()]);
        },
        encodeContent: false,
    ),
    new DataColumn(
        'inv_id',
        header: $translator->translate('total'),
        content: static function (Payment $model) use ($s, $iaR): string {
            $inv_amount = (($iaR->repoInvAmountCount($model->reqInvId()) > 0) ?
                    $iaR->repoInvquery($model->reqInvId()) : null);
            return $s->formatCurrency(null !== $inv_amount ?
                    $inv_amount->getTotal() : 0.00);
        },
    ),
    new DataColumn(
        header: $translator->translate('paid'),
        content: static function (Payment $model) use ($s, $iaR): string {
            $inv_amount = (($iaR->repoInvAmountCount($model->reqInvId()) > 0) ?
                    $iaR->repoInvquery($model->reqInvId()) : null);
            return $s->formatCurrency(null !== $inv_amount ? $inv_amount->getPaid() : 0.00);
        },
    ),
    new DataColumn(
        'id',
        header: $translator->translate('balance'),
        content: static function (Payment $model) use ($s, $iaR): string {
            $inv_amount = (($iaR->repoInvAmountCount($model->reqInvId()) > 0) ?
                    $iaR->repoInvquery($model->reqInvId()) : null);
            return $s->formatCurrency(null !== $inv_amount ? $inv_amount->getBalance() : 0.00);
        },
    ),
    new DataColumn(
        'payment_method_id',
        header: $translator->translate('payment.method'),
        content: static function (Payment $model): string {
            return $model->getPaymentMethod()?->getName() ?? '';
        },
    ),
    new DataColumn(
        header: $translator->translate('view'),
        visible: $canView,
        content: static function (Payment $model) use ($urlGenerator): A {
            return Html::a(
                Html::tag('i', '', ['class' => 'bi-eye']),
                $urlGenerator->generate(
                    'payment/view',
                    ['id' => $model->reqId()],
                ),
                [],
            );
        },
        encodeContent: false,
    ),
    new DataColumn(
        header: $translator->translate('edit'),
        visible: $canEdit,
        content: static function (Payment $model) use ($urlGenerator): A {
            return Html::a(
                Html::tag('i', '', ['class' => 'bi-pencil-square']),
                $urlGenerator->generate('payment/edit', ['id' => $model->reqId()]),
                [],
            );
        },
        encodeContent: false,
    ),
    new DataColumn(
        header: $translator->translate('delete'),
        visible: $canEdit,
        content: static function (Payment $model) use ($translator, $urlGenerator): A {
            return Html::a(
                Html::tag('i', '', ['class' => 'bi-trash']),
                $urlGenerator->generate('payment/delete', ['id' => $model->reqId()]),
                [
                    'onclick' => "return confirm('"
                        . $translator->translate('delete.record.warning')
                        . "');",
                ],
            );
        },
        encodeContent: false,
    ),
];

$toolbarString =  new Form()->post($urlGenerator->generate('payment/index'))->csrf($csrf)->open()
. $canEdit && $canView ?  new A()
    ->href($urlGenerator->generate('payment/add'))
    ->addClass('btn btn-info')
    ->content('➕')
    ->render() : ''
.  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
.  new Form()->close();

echo GridView::widget()
->accessibility(true)
->bodyRowAttributes(['class' => 'align-middle'])
->tableAttributes([
    'class' => 'table table-striped text-center h-75',
    'id' => 'table-payment-index'])
->columns(...$columns)
->dataReader($paginator)
->headerRowAttributes(['class' => 'card-header bg-info text-black'])
->header($translator->translate('payment'))
->id('w147-grid')
->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
->urlCreator($urlCreator)
->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
->summaryTemplate($gridSummary)
->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
->noResultsText($translator->translate('no.records'))
->toolbar($toolbarString);
