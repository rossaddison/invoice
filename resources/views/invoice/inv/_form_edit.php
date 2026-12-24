<?php

declare(strict_types=1);

use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 * @var App\Infrastructure\Persistence\Inv\Inv $inv
 * @var App\Invoice\Helpers\CustomValuesHelper $cvH
 * @var App\Invoice\Inv\InvForm $form
 * @var App\Invoice\InvCustom\InvCustomForm $invCustomForm
 * @var App\Invoice\PostalAddress\PostalAddressRepository $paR
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var App\Widget\FormFields $formFields
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var array $customFields
 * @var array $customValues
 * @var array<string, mixed> $editInputAttributesPaymentMethod
 * @var array<string, mixed> $editInputAttributesUrlKey
 * @var array $invCustomValues
 * @var array $invs
 * @var array $users
 * @var int $contractCount
 * @var int $defaultGroupId
 * @var int $delCount
 * @var int $deliveryCount
 * @var string $originId
 * @var int $postalAddressCount
 * @var string $alert
 * @var string $csrf
 * @var string $actionName
 * @var string $noteOnTaxPoint
 * @var string $title
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<string,list<string>> $errors
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['client']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['contract']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['delivery']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['deliveryLocation']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['invoiceStatus']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['group']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['paymentMethod']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['paymentTerm']
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsData['postalAddress']
 */

// LooseEqualityComparison
$vat = $s->getSetting('enable_vat_registration') === '1' ? true : false;
if ($vat) {
    echo $noteOnTaxPoint;
}

?>
<?= Html::openTag('div', ['class' => 'container py-5 h-100']); ?>
<?= Html::openTag('div', ['class' => 'row d-flex justify-content-center align-items-center h-100']); ?>
<?= Html::openTag('div', ['class' => 'col-12 col-md-8 col-lg-6 col-xl-8']); ?>
<?= Html::openTag('div', ['class' => 'card border border-dark shadow-2-strong rounded-3']); ?>
<?= Html::openTag('div', ['class' => 'card-header']); ?>
    <?= Html::openTag('h1', ['class' => 'fw-normal h3 text-center']); ?><?= $translator->translate('edit'); ?><?= Html::closeTag('h1'); ?>
        <?=  new Form()
            ->post($urlGenerator->generate($actionName, $actionArguments))
            ->enctypeMultipartFormData()
            ->csrf($csrf)
            ->id('InvForm')
            ->open()?>
                <?= Html::openTag('div', ['class' => 'container']); ?>
                    <?= Html::openTag('div', ['class' => 'row']); ?>
                        <?= Html::openTag('div', ['class' => 'col card mb-3']); ?>
                            <?= Html::openTag('div', ['class' => 'card-header']); ?>
                                <?= Html::openTag('div'); ?>
                                     <?= Field::hidden($form, 'number')
                                         ->hideLabel(false)
                                         ->label($translator->translate('invoice'))
                                         ->addInputAttributes([
                                             'class' => 'form-control form-control-lg',
                                             'readonly' => 'readonly',
                                         ])
                                         ->value(Html::encode($form->number))
?>
                                <?= Html::closeTag('div'); ?>
                                <?= Html::openTag('div'); ?>
                                    <?= $formFields->clientSelect($form, $optionsData); ?>
                                <?= Html::closeTag('div'); ?>
                                <?= Html::openTag('div'); ?>
                                    <?= $formFields->groupSelect($form, $optionsData, $defaultGroupId); ?>
                                <?= Html::closeTag('div'); ?>

                            <?php if ($deliveryCount > 0) { ?>
                                <?= Html::openTag('div'); ?>
                                    <?= Field::select($form, 'delivery_id')

    ->label($translator->translate('delivery'))
    ->addInputAttributes(['class' => 'form-control form-control-lg',])
    ->value($form->delivery_id)
    ->prompt($translator->translate('none'))
    ->optionsData($optionsData['delivery'])
    ->hint($translator->translate('hint.this.field.is.required'));
                                ?>
                                <?= Html::closeTag('div'); ?>
                                <?php if (($deliveryId = $inv->getDeliveryId()) > 0) { ?>
                                <span class="btn btn-sm btn-outline-secondary mt-1">
                                    <a href="<?= $urlGenerator->generate('delivery/edit', ['id' => $deliveryId]); ?>"><i class="bi bi-pencil"></i>
                                        <?= $translator->translate('delivery'); ?>
                                    </a>
                                </span>
                                <?php } ?>
                                <span class="btn btn-sm btn-outline-secondary mt-1">
                                    <a href="<?= $s->href('stand_in_code'); ?>" <?= $s->where('stand_in_code'); ?>><i class="bi bi-question-circle"></i></a>
                                </span>
                                <?php
                            } else {
                                echo Html::a($translator->translate('delivery.add'), $urlGenerator->generate('delivery/add', ['inv_id' => $inv->reqId()]), ['class' => 'btn btn-danger btn-lg mt-3']);
                            }
?>
                            <?= html::br(); ?>
                            <?= html::br(); ?>
                            <?php if ($delCount > 0) { ?>
                                <?= Html::openTag('div'); ?>
                                    <?= Field::select($form, 'delivery_location_id')
            ->label($translator->translate('delivery.location'))
            ->addInputAttributes([
                'class' => 'form-control form-control-lg',
                'id' => 'delivery_location_id',
            ])
            ->value($form->delivery_location_id)
            ->prompt($translator->translate('none'))
            ->disabled(false)
            ->optionsData($optionsData['deliveryLocation'])
            ->hint($translator->translate('hint.this.field.is.not.required'));
                                ?>
                                <?= Html::closeTag('div'); ?>
                                <?php if (null !== $form->delivery_location_id
    && $form->delivery_location_id !== 0) { ?>

                                    <span class="btn btn-sm btn-outline-secondary mt-1">
                                    <a href="<?= $urlGenerator->generate(
                                        'del/edit',
                                        [
                                            'id' => $form->delivery_location_id,
                                        ],
                                        [
                                            /**
                                                 * Query parameters used to build a return url back to this form
                                                 * in DeliveryController edit function
                                                 * once the delivery location has been edited
                                                 * Related logic: see vendor\yiisoft\router\UrlGeneratorInterface;
                                                 */
                                            'origin' => 'inv',
                                            'origin_id' => $originId,
                                            'action' => 'edit',
                                        ],
                                    ); ?>"><i class="bi bi-pencil"></i><?= $translator->translate('delivery.location') ?>
                                    </a>
                                </span>
                                <?php } ?>
                                <?php
                            } else {
                                echo Html::a(
                                    $translator->translate('delivery.location.add'),
                                    $urlGenerator->generate(
                                        'del/add',
                                        [
                                            'client_id' => $inv->reqClientId(),
                                        ],
                                        [
                                            'origin' => 'inv',
                                            'origin_id' => $inv->reqId(),
                                            'action' => 'edit',
                                        ],
                                    ),
                                    ['class' => 'btn btn-danger btn-lg mt-3'],
                                );
                            }
?>
                        <?php if ($contractCount > 0) { ?>
                            <?= Html::openTag('div'); ?>
                                <?= Field::select($form, 'contract_id')
        ->label($form->contract_id === null
                ? $translator->translate('contract.none')
                : $translator->translate('contract'))
        ->addInputAttributes(['class' => 'form-control form-control-lg',])
        ->value($form->contract_id)
        ->prompt($translator->translate('none'))
        ->optionsData($optionsData['contract'])
        ->hint($translator->translate('hint.this.field.is.not.required'));
                            ?>
                            <?= Html::closeTag('div'); ?>
                            <?php
                        } ?>
                        <?php echo Html::a($translator->translate('contract.add'),
                            $urlGenerator->generate(
                                'contract/add',
                                ['client_id' => $inv->reqClientId()],
                            ),
                            ['class' => 'btn btn-info btn-lg mt-3']); ?>
                        <?php if ($postalAddressCount > 0) { ?>
                                <?= Html::openTag('div'); ?>
                                    <?= Field::select($form, 'postal_address_id')
                ->label($translator->translate('client.postaladdress.available'))
                ->addInputAttributes(['class' => 'form-control form-control-lg',])
                ->value($form->postal_address_id)
                ->prompt($translator->translate('none'))
                ->optionsData($optionsData['postalAddress'])
                ->disabled(false)
                ->hint($translator->translate('hint.this.field.is.not.required'));
                            ?>
                                <?= Html::closeTag('div'); ?>
                                <?php if (null !== $form->postal_address_id
    && $form->postal_address_id !== 0) { ?>
                                    <span class="btn btn-sm btn-outline-secondary mt-1">
                                    <a href="<?= $urlGenerator->generate(
                                        'postaladdress/edit',
                                        [
                                            'id' => $form->postal_address_id,
                                        ],
                                        [
                                            /**
                                                 * Query parameters used to build a return url back to this form
                                                 * in PostalAddressController edit function
                                                 * once the postal address location has been edited
                                                 * Related logic: see vendor\yiisoft\router\UrlGeneratorInterface;
                                                 */
                                            'origin' => 'inv',
                                            'origin_id' => $originId,
                                            'action' => 'edit',
                                        ],
                                    ); ?>"><i class="bi bi-pencil"></i><?= $translator->translate('client.postaladdress') ?>
                                    </a>
                                </span>
                                <?php } ?>
                                <?php
                        } else {
                            echo Html::a(
                                $translator->translate('client.postaladdress.add'),
                                $urlGenerator->generate(
                                    'postaladdress/add',
                                    [
                                        'client_id' => $inv->reqClientId(),
                                    ],
                                    [
                                        'origin' => 'inv',
                                        'origin_id' => $inv->reqId(),
                                        'action' => 'edit',
                                    ],
                                ),
                                ['class' => 'btn btn-danger btn-lg mt-3'],
                            );
                        }
?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::hidden($form, 'creditinvoice_parent_id')
    ->hideLabel(true)
    ->addInputAttributes(['class' => 'form-control form-control-lg',])
    ->value(Html::encode($form->creditinvoice_parent_id) ?: 0)
?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::Tag('br'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= $formFields->dateCreatedField($form); ?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::date($form, 'date_supplied')
    ->label($translator->translate('date.supplied'))
    ->addInputAttributes(['data-action' => 'show-picker'])
    ->value(!is_string($form->date_supplied) ? $form->date_supplied?->format('Y-m-d') : '')
    ->hint($translator->translate('hint.this.field.is.not.required'));
?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::date($form, 'date_tax_point')
    ->label($translator->translate('tax.point'))
    ->addInputAttributes(['data-action' => 'show-picker'])
    ->value(!is_string($form->date_tax_point) ? $form->date_tax_point?->format('Y-m-d') : '')
    ->hint($translator->translate('hint.this.field.is.not.required'));
?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= $formFields->passwordField($form); ?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= $formFields->statusSelect($form, $optionsData, 'invoiceStatus'); ?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::select($form, 'payment_method')
    ->hideLabel(false)
    ->label($translator->translate('payment.method'))
    ->value($form->payment_method)
    ->prompt($translator->translate('none'))
    ->optionsData($optionsData['paymentMethod'])
    ->addInputAttributes($editInputAttributesPaymentMethod)
?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::text($form, 'url_key')
    ->hideLabel(false)
    ->label(($form->getStatusId() ?? 1) > 1 ? $translator->translate('guest.url') : '')
    ->addInputAttributes($editInputAttributesUrlKey);
?>
                        <?= Html::closeTag('div'); ?>
                    <?php   if ($vat === false) { ?>
                        <?= $formFields->discountFields($form); ?>
                    <?php } ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::select($form, 'terms')
                            ->label($translator->translate('terms'))
                            ->addInputAttributes(['class' => 'form-control form-control-lg',])
                            ->value(Html::encode($form->terms))
                            ->prompt($translator->translate('none'))
                            ->optionsData($optionsData['paymentTerm'])
                            ->hint($translator->translate('hint.this.field.is.not.required'));
?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= $formFields->notesField($form); ?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::text($form, 'document_description')
    ->label($translator->translate('description.document'))
    ->addInputAttributes(['class' => 'form-control form-control-lg',])
    ->value(Html::encode($form->document_description))
    ->placeholder($translator->translate('description.document'))
    ->hint($translator->translate('hint.this.field.is.not.required'))
?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::text($form, 'client_po_number')
    ->label($translator->translate('client.po.number'))
    ->addInputAttributes(['class' => 'form-control form-control-lg',])
    ->value(Html::encode($form->client_po_number ?? ''))
    ->placeholder($translator->translate('client.po.number'))
    ->hint($translator->translate('hint.this.field.is.not.required'))
?>
                        <?= Html::closeTag('div'); ?>
                        <?= Html::openTag('div'); ?>
                            <?= Field::text($form, 'client_po_person')
    ->label($translator->translate('client.po.person'))
    ->addInputAttributes(['class' => 'form-control form-control-lg',])
    ->value(Html::encode($form->client_po_person ?? ''))
    ->placeholder($translator->translate('client.po.person'))
    ->hint($translator->translate('hint.this.field.is.not.required'))
?>
                        <?= Html::closeTag('div'); ?>
                    <?php
                        /**
                         * @var App\Infrastructure\Persistence\CustomField\CustomField $customField
                         */
                        foreach ($customFields as $customField): ?>
                        <?php $cvH->printFieldForForm($customField, $invCustomForm, $translator, $urlGenerator, $invCustomValues, $customValues); ?>
                    <?php endforeach; ?>
                    <?= Html::closeTag('div'); ?>
                <?= Html::closeTag('div'); ?>
            <?= Html::closeTag('div'); ?>
        <?= Html::closeTag('div'); ?>
    <?= Html::closeTag('div'); ?>

    <?= $button::backSave(); ?>

<?= Html::closeTag('div'); ?>

<?= Html::closeTag('form'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
