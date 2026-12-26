<?php

declare(strict_types=1);

use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 * @var App\Invoice\CompanyPrivate\CompanyPrivateForm $form
 * @var App\Invoice\Helpers\DateHelper $dateHelper
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var App\Widget\CompanyPrivateFormFields $formFields
 * @var Yiisoft\View\View $this
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var array $companies
 * @var string $alert
 * @var string $company_public
 * @var string $csrf
 * @var string $actionName
 * @var string $title
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<array-key, array<array-key, string>|string> $optionsDataCompany
 * @psalm-var array<string,list<string>> $errors
 */

?>
<?= Html::openTag('div', ['class' => 'container-fluid py-3']); ?>
<?= Html::openTag('div', ['class' => 'row justify-content-center']); ?>
<?= Html::openTag('div', ['class' => 'col-12 col-lg-10 col-xl-10']); ?>
<?= Html::openTag('div', ['class' => 'card border border-dark shadow-2-strong rounded-3']); ?>
<?= Html::openTag('div', ['class' => 'card-header']); ?>
<?= Html::openTag('h1', ['class' => 'fw-normal h3 text-center']); ?>
<?= $translator->translate('setting.company.private'); ?>
<?= Html::closeTag('h1'); ?>

<?=  new Form()
    ->post($urlGenerator->generate($actionName, $actionArguments))
    ->enctypeMultipartFormData()
    ->csrf($csrf)
    ->id('CompanyPrivateForm')
    ->open() ?>
<?=
    // LooseEqualityComparison
    $s->getSetting('disable_flash_messages') === '0' ? $alert : '';
?>

    <?= Html::openTag('div', ['id' => 'headerbar']); ?>
        <?= Html::openTag('h1', ['class' => 'headerbar-title']); ?>
            <?= $title; ?>
        <?= Html::closeTag('h1'); ?>
        <?= Html::openTag('div', ['id' => 'content']); ?>
            <?= Html::openTag('div', ['class' => 'row']); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= Field::errorSummary($form)
                        ->errors($errors)
                        ->header($translator->translate('error.summary'))
                        ->onlyCommonErrors()
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?php
    $optionsDataCompany = [];
/**
 * @var App\Infrastructure\Persistence\Company\Company $company
 */
foreach ($companies as $company) {
    if (null !== ($companyName = $company->getName())) {
        $optionsDataCompany[(string) $company->reqId()] = $companyName;
    }
}
?>
                    <?= $formFields->companyPrivateCompanySelect($form, $optionsDataCompany, $company_public); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateTextField($form, 'tax_code', 'tax.code'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateTextField($form, 'iban', 'user.iban', false, 34); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateBacsSortCodeField($form); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateBacsAccountNumberField($form); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateTextField($form, 'gln', 'gln', false, 14); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= Html::openTag('label'); ?>
                        <?= Html::encode($form->getLogoFilename()); ?>
                    <?= Html::closeTag('label'); ?>
                    <?= $formFields->companyPrivateFileField($form, 'logo_filename'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateTextField($form, 'logo_width', 'company.private.logo.width'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateTextField($form, 'logo_height', 'company.private.logo.height'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateTextField($form, 'logo_margin', 'company.private.logo.margin'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateDateField($form, 'start_date', ' (' . $dateHelper->display() . ')'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyPrivateDateField($form, 'end_date', ' (' . $dateHelper->display() . ')'); ?>
                <?= Html::closeTag('div'); ?>
            <?= Html::closeTag('div'); ?>
        <?= Html::closeTag('div'); ?>
    <?= Html::closeTag('div'); ?>
<?= $button::backSave(); ?>
<?=  new Form()->close() ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>
