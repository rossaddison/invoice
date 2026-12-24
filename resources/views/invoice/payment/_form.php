<?php

declare(strict_types=1);

use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 *
 * @var App\Invoice\Client\ClientRepository $cR
 * @var App\Infrastructure\Persistence\InvAmount\InvAmount $invAmount
 * @var App\Invoice\Helpers\ClientHelper $clientHelper
 * @var App\Invoice\Helpers\CustomValuesHelper $cvH
 * @var App\Invoice\Helpers\NumberHelper $numberHelper
 * @var App\Invoice\InvAmount\InvAmountRepository $iaR
 * @var App\Invoice\Payment\PaymentForm $form
 * @var App\Invoice\PaymentCustom\PaymentCustomForm $paymentCustomForm
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var array $customFields
 * @var array $customValues
 * @var array $errorsCustom
 * @var array $openInvs
 * @var array $paymentCustomValues
 * @var array $paymentMethods
 * @var int $openInvsCount
 * @var string $alert
 * @var string $csrf
 * @var string $actionName
 * @var string $title
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<string,list<string>> $errors
 * @psalm-var array<string,list<string>> $errorsCustom
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsDataPaymentMethod
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsDataInvId
 *
 */

// If there are no invoices to make payment against give a warning
// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';
?>

<?=  new Form()
    ->post($urlGenerator->generate($actionName, $actionArguments))
    ->enctypeMultipartFormData()
    ->csrf($csrf)
    ->id('PaymentForm')
    ->open() ?>

<?= Html::openTag('div', ['class' => 'container-fluid py-3']); ?>
<?= Html::openTag('div', ['class' => 'row justify-content-center']); ?>
<?= Html::openTag('div', ['class' => 'col-12 col-lg-10 col-xl-10']); ?>
<?= Html::openTag('div', ['class' => 'card border border-dark shadow-2-strong rounded-3']); ?>
<?= Html::openTag('div', ['class' => 'card-header']); ?>

<?= Html::openTag('h1', ['class' => 'fw-normal h3 text-center']); ?>
    <?= Html::encode($translator->translate('payment.form')) ?>
<?= Html::closeTag('h1'); ?>
<?= Html::openTag('div', ['id' => 'headerbar']); ?>
    <?= $button::backSave(); ?>
    <?= Html::openTag('div', ['id' => 'content']); ?>
        <?= Html::openTag('div', ['class' => 'row']); ?>
            <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                <?= Field::errorSummary($form)
                    ->errors($errors)
                    ->header($translator->translate('error.summary'))
                    ->onlyCommonErrors()
?>
                <?= Field::errorSummary($form)
    ->errors($errorsCustom)
    ->header($translator->translate('error.summary'))
    ->onlyCommonErrors()
?>
                <?php
    $optionsDataPaymentMethod = [];
/**
 * @var App\Infrastructure\Persistence\PaymentMethod\PaymentMethod $paymentMethod
 */
foreach ($paymentMethods as $paymentMethod) {
    $paymentMethodId = $paymentMethod->reqId();
    $paymentMethodName = $paymentMethod->getName();
    if (($paymentMethodId > 0)
        && (strlen(($paymentMethodName ?? '')) > 0) && (null !== $paymentMethodName) && ($paymentMethod->getActive())) {
        $optionsDataPaymentMethod[$paymentMethodId] = $paymentMethodName;
    }
}
echo Field::select($form, 'payment_method_id')
->label($translator->translate('payment.method'))
->optionsData($optionsDataPaymentMethod)
->hint($translator->translate('hint.this.field.is.required'));
?>
                <?php
    $optionsDataInvId = [];
if ($openInvsCount > 0) {
    /**
     * @var App\Infrastructure\Persistence\Inv\Inv $inv
     */
    foreach ($openInvs as $inv) {
        $invAmount = $iaR->repoInvquery($inv->reqId());
        if (null !== $invAmount) {
            $optionsDataInvId[$inv->reqId()]
               = ($inv->getNumber() ?? $translator->translate('number.no'))
               . ' - '
               . ($clientHelper->formatClient($cR->repoClientquery($inv->reqClientId())))
               . ' - '
               . ($numberHelper->formatCurrency($invAmount->getBalance()));
        }
    }
} else {
    $optionsDataInvId[0] = $translator->translate('none');
}
?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?=
        Field::select($form, 'inv_id')
        ->label($translator->translate('invoice'))
        ->optionsData($optionsDataInvId)
        ->hint($translator->translate('hint.this.field.is.required'))
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= Field::date($form, 'payment_date')
    ->label($translator->translate('payment.date'))
    ->required(true)
    ->addInputAttributes(['data-action' => 'show-picker'])
    ->value($form->getPaymentDate() instanceof DateTimeImmutable ? $form->getPaymentDate()->format('Y-m-d') : '')
    ->hint($translator->translate('hint.this.field.is.required'));
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= Field::textarea($form, 'note')
    ->label($translator->translate('note'))
    ->addInputAttributes([
        'placeholder' => $translator->translate('note'),
        'value' => Html::encode($form->getNote() ?? ''),
        'class' => 'form-control form-control-lg',
        'id' => 'note',
    ])
    ->hint($translator->translate('hint.this.field.is.required'));
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= Field::text($form, 'amount')
    ->label($translator->translate('amount'))
    ->placeholder($translator->translate('amount'))
    ->value(Html::encode($form->getAmount() ?? ''))
    ->hint($translator->translate('hint.this.field.is.required'));
?>
                <?= Html::closeTag('div'); ?>
            <?= Html::closeTag('div'); ?>
            <?= Html::openTag('div'); ?>
                <?php
/**
 * @var App\Infrastructure\Persistence\CustomField\CustomField $customField
 */
foreach ($customFields as $customField): ?>
                        <?php $cvH->printFieldForForm($customField, $paymentCustomForm, $translator, $urlGenerator, $paymentCustomValues, $customValues); ?>
                <?php endforeach; ?>
            <?= Html::closeTag('div'); ?>
        <?= Html::closeTag('div'); ?>
    <?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?=  new Form()->close() ?>