<?php

declare(strict_types=1);

use App\Widget\PostCodeFinderLinks;
use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 * @var App\Invoice\Company\CompanyForm $form
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var App\Widget\CompanyFormFields $formFields
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var string $companyPublic
 * @var string $csrf
 * @var string $actionName
 * @var string $title
 * @var array $countries
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<string,list<string>> $errors
 */

?>

<?= Html::openTag('h1'); ?>
    <?= Html::encode($title . ' ' . $companyPublic); ?>
<?= Html::closeTag('h1'); ?>

<?php
$postCodeFinder = new PostCodeFinderLinks($s, $urlGenerator, $translator);
$postCodeLinks = $postCodeFinder->links();
?>

<?=  new Form()
    ->post($urlGenerator->generate($actionName, $actionArguments))
    ->enctypeMultipartFormData()
    ->csrf($csrf)
    ->id('CompanyForm')
    ->open() ?>

    <?= Html::openTag('div', ['class' => 'headerbar']); ?>
        <?= $button::backSave(); ?>
        <?= Html::openTag('div', ['id' => 'content']); ?>
            <?= Html::openTag('div', ['class' => 'row']); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= Field::errorSummary($form)
                        ->errors($errors)
                        ->header($translator->translate('client.error.summary'))
                        ->onlyCommonErrors()
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'form-check form-switch']); ?>
                    <?= $formFields->companyCheckboxField($form, 'current', 'active'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'name', 'name', true); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyEmailField($form); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'web', 'web', false); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'seo_description', 'company.seo', false); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'address_1', 'street.address', false); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'address_2', 'street.address.2', false); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'city', 'city', false); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'state', 'state', false); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField(
                        $form,
                        'zip',
                        'zip',
                        false,
                        $postCodeLinks,
                    ); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTextField($form, 'country', 'country', false); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?php
                        $phoneDefaultRegionKey = array_search($form->country ?? '', $countries, true);
                        $phoneDefaultRegion = $phoneDefaultRegionKey === false ? '' : (string) $phoneDefaultRegionKey;
                    ?>
                    <?= $formFields->companyTelephoneField($form, 'phone', 'phone', [
                        'data-e164' => '1',
                        'data-e164-default-region' => $phoneDefaultRegion,
                    ]); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                    <?= $formFields->companyTelephoneField($form, 'fax', 'fax'); ?>
                <?= Html::closeTag('div'); ?>
            <?= Html::closeTag('div'); ?>
        <?= Html::closeTag('div'); ?>
    <?= Html::closeTag('div'); ?>
<?=  new Form()->close() ?>
