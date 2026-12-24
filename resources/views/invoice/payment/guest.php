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
 * @var Yiisoft\Data\Paginator\OffsetPaginator $paginator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\CurrentRoute $currentRoute
 * @var Yiisoft\Yii\DataView\YiiRouter\UrlCreator $urlCreator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var string $alert
 * @var string $csrf
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$toolbarReset =  new A()
    ->addAttributes(['type' => 'reset'])
    ->addClass('btn btn-danger me-1 ajax-loader')
    ->content( new I()->addClass('bi bi-bootstrap-reboot'))
    ->href($urlGenerator->generate($currentRoute->getName() ?? 'payment/guest'))
    ->id('btn-reset')
    ->render();

echo new Div();

$columns = [
    new DataColumn(
        'id',
        header: $translator->translate('id'),
        content: static fn (Payment $model): string => Html::encode($model->reqId()),
    ),
    new DataColumn(
        property: 'paymentDateFilter',
        header: $translator->translate('payment.date'),
        content: static fn (Payment $model): string|DateTimeImmutable => !is_string($date = $model->getPaymentDate())
                                                                        ? $date->format('Y-m-d') : '',
        filter: true,
    ),
    new DataColumn(
        property: 'paymentAmountFilter',
        header: $translator->translate('amount'),
        content: static function (Payment $model) use ($s): string {
            return $s->formatCurrency($model->getAmount() >= 0.00
                                       ? $model->getAmount() : 0.00);
        },
        encodeContent: false,
        filter: true,
    ),
    new DataColumn(
        'note',
        header: $translator->translate('note'),
        content: static fn (Payment $model): string => Html::encode($model->getNote()),
        encodeContent: false,
    ),
    new DataColumn(
        'inv_id',
        header: $translator->translate('invoice'),
        content: static function (Payment $model) use ($urlGenerator): A {
            return Html::a($model->getInv()?->getNumber() ?? '', $urlGenerator->generate('inv/view', ['id' => $model->reqInvId()]), ['class' => 'text-decoration-none']);
        },
        encodeContent: false,
    ),
    new DataColumn(
        'inv_id',
        header: $translator->translate('total'),
        content: static function (Payment $model) use ($s, $iaR): string {
            $inv_amount = (($iaR->repoInvAmountCount($model->reqInvId()) > 0) ? $iaR->repoInvquery($model->reqInvId()) : null);
            return $s->formatCurrency(null !== $inv_amount ? $inv_amount->getTotal() : 0.00);
        },
        encodeContent: false,
    ),
    new DataColumn(
        header: $translator->translate('paid'),
        content: static function (Payment $model) use ($s, $iaR): string {
            $inv_amount = (($iaR->repoInvAmountCount($model->reqInvId()) > 0) ? $iaR->repoInvquery($model->reqInvId()) : null);
            return $s->formatCurrency(null !== $inv_amount ? $inv_amount->getPaid() : 0.00);
        },
        encodeContent: false,
    ),
    new DataColumn(
        'id',
        header: $translator->translate('balance'),
        content: static function (Payment $model) use ($s, $iaR): string {
            $inv_amount = (($iaR->repoInvAmountCount($model->reqInvId()) > 0) ? $iaR->repoInvquery($model->reqInvId()) : null);
            return $s->formatCurrency(null !== $inv_amount ? $inv_amount->getBalance() : 0.00);
        },
        encodeContent: false,
    ),
    new DataColumn(
        'payment_method_id',
        header: $translator->translate('payment.method'),
        content: static function (Payment $model): string {
            return $model->getPaymentMethod()?->getName() ?? '';
        },
        encodeContent: false,
    ),
];

$toolbarString =  new Form()->post($urlGenerator->generate('payment/guest'))->csrf($csrf)->open()
        .  new Div()->addClass('float-end m-3')->content($toolbarReset)->encode(false)->render()
        .  new Form()->close();

echo GridView::widget()
    ->accessibility(true)
    ->bodyRowAttributes(['class' => 'align-middle'])
    ->tableAttributes(['class' => 'table table-striped text-center h-75','id' => 'table-payment-guest'])
    ->columns(...$columns)
    ->dataReader($paginator)
    ->headerRowAttributes(['class' => 'card-header bg-info text-black'])
    ->header($translator->translate('payment'))
    ->id('w148-grid')
    ->paginationWidget($gridComponents->offsetPaginationWidget($paginator))
    ->urlCreator($urlCreator)
    ->summaryAttributes(['class' => 'mt-3 me-3 summary text-end'])
    ->noResultsCellAttributes(['class' => 'card-header bg-warning text-black'])
    ->noResultsText($translator->translate('no.records'))
    ->toolbar($toolbarString);
