<?php

declare(strict_types=1);

use App\Invoice\Dwelling\DwellingMapsPicker;
use App\Widget\PostCodeFinderLinks;
use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 * @var App\Invoice\Dwelling\DwellingForm $form
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var string $csrf
 * @var string $actionName
 * @var string $title
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<string, string> $actionQuery the list's filter, put back on the address (see DwellingListReturn)
 * @psalm-var array<string,list<string>> $errors
 * @psalm-var array<array-key, array<array-key, string>|string> $families
 */

// built here, where the indentation is shallow, and echoed in the form below
$postCodeFinder = new PostCodeFinderLinks($s, $urlGenerator, $translator);
$postCodeLinks = $postCodeFinder->links();
$mapsPicker = DwellingMapsPicker::html($form, $translator);
$postcodeText = $translator->translate('dwelling.postcode');
$vert = PostCodeFinderLinks::THEME;
$postcodeField = Field::text($form, 'postcode', [], $vert);
$inputClass = 'form-control form-control-lg';
$postcodeAttributes = [
    'class' => $inputClass,
    'maxlength' => 10,
    'id' => DwellingMapsPicker::POSTCODE_ID,
];
$numberAttributes = ['class' => $inputClass, 'type' => 'number', 'step' => 'any'];
$latitudeAttributes = $numberAttributes + ['id' => DwellingMapsPicker::LATITUDE_ID];
$longitudeAttributes = $numberAttributes + ['id' => DwellingMapsPicker::LONGITUDE_ID];
$contractedField = Field::checkbox($form, 'contracted')
    ->inputLabelAttributes(['class' => 'form-check-label'])
    ->inputClass('form-check-input')
    ->label($translator->translate('contracted'));
?>
<?= Html::openTag('div', ['class' => 'container-fluid py-3']); ?>
    <?= Html::openTag('div', ['class' => 'row justify-content-center']); ?>
        <?= Html::openTag('div', ['class' => 'col-12 col-lg-10 col-xl-10']); ?>
            <?= Html::openTag('div', ['class' => 'card border border-dark shadow-2-strong rounded-3']); ?>
                <?= Html::openTag('div', ['class' => 'card-header']); ?>
                    <?= Html::openTag('h1', ['class' => 'fw-normal h3 text-center']); ?>
                        <?= $title; ?>
                    <?= Html::closeTag('h1'); ?>
                    <?=  new Form()
                        ->post($urlGenerator->generate($actionName, $actionArguments, $actionQuery))
                        ->enctypeMultipartFormData()
                        ->csrf($csrf)
                        ->id('DwellingForm')
                        ->open(); ?>
                        <?= Field::errorSummary($form)->errors($errors)->header($translator->translate('error.summary')); ?>
                        <?= $button::backSave(); ?>
                        <?= Html::openTag('div', ['class' => 'container']); ?>
                            <?= Html::openTag('div', ['class' => 'row']); ?>
                                <?= Html::openTag('div', ['class' => 'col card mb-3']); ?>
                                    <?= Html::openTag('div', ['class' => 'card-header']); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= Field::select($form, 'family_id')
                                               ->addInputAttributes(['class' => 'form-control form-control-lg',])
                                               ->value($form->getFamilyId())
                                               ->label($translator->translate('dwelling.family'))
                                               ->prompt($translator->translate('none'))
                                               ->optionsData($families); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'house_number_numeric')
                                                ->label($translator->translate('dwelling.house.number'))
                                                ->addInputAttributes(['class' => 'form-control form-control-lg', 'type' => 'number'])
                                                ->value((string) ($form->getHouseNumberNumeric() ?? '')); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'house_number_suffix')
                                                ->label($translator->translate('dwelling.house.number.suffix'))
                                                ->addInputAttributes(['class' => 'form-control form-control-lg', 'maxlength' => 5])
                                                ->value(Html::encode($form->getHouseNumberSuffix() ?? ''))
                                                ->placeholder('A'); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'flat_unit')
                                                ->label($translator->translate('dwelling.flat.unit'))
                                                ->addInputAttributes(['class' => 'form-control form-control-lg'])
                                                ->value(Html::encode($form->getFlatUnit() ?? ''))
                                                ->placeholder($translator->translate('dwelling.flat.unit')); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'note')
                                                ->label($translator->translate('note'))
                                                ->addInputAttributes(['class' => 'form-control form-control-lg', 'maxlength' => 255])
                                                ->value($form->getNote() ?? '')
                                                ->placeholder($translator->translate('note')); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= $postcodeField
                                                ->label($postcodeText)
                                                ->beforeInput($postCodeLinks)
                                                ->addInputAttributes($postcodeAttributes)
                                                ->value(Html::encode($form->getPostcode() ?? ''))
                                                ->placeholder($translator->translate('dwelling.postcode')); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'latitude')
                                                ->label($translator->translate('dwelling.latitude'))
                                                ->addInputAttributes($latitudeAttributes)
                                                ->value($form->getLatitude() !== null ? (string) $form->getLatitude() : ''); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'longitude')
                                                ->label($translator->translate('dwelling.longitude'))
                                                ->addInputAttributes($longitudeAttributes)
                                                ->value($form->getLongitude() !== null ? (string) $form->getLongitude() : ''); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= $mapsPicker; ?>
                                       <?= Html::openTag('div', ['class' => 'mt-2']); ?>
                                            <?= Field::checkbox($form, 'water_point')
                                                ->inputLabelAttributes(['class' => 'form-check-label'])
                                                ->inputClass('form-check-input')
                                                ->label($translator->translate('dwelling.water.point')); ?>
                                            <?= $contractedField; ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div', ['class' => 'mt-2']); ?>
                                            <?= Field::checkbox($form, 'active')
                                                ->inputLabelAttributes(['class' => 'form-check-label'])
                                                ->inputClass('form-check-input')
                                                ->label($translator->translate('active')); ?>
                                       <?= Html::closeTag('div'); ?>
                                       <?= Html::openTag('div', ['class' => 'mt-2']); ?>
                                            <?= Field::checkbox($form, 'pull_point')
                                                ->inputLabelAttributes(['class' => 'form-check-label'])
                                                ->inputClass('form-check-input')
                                                ->label($translator->translate('dwelling.pull.point'))
                                                ->hint($translator->translate('dwelling.pull.point.hint')); ?>
                                       <?= Html::closeTag('div'); ?>
                                    <?= Html::closeTag('div'); ?>
                                <?= Html::closeTag('div'); ?>
                            <?= Html::closeTag('div'); ?>
                        <?= Html::closeTag('div'); ?>
                    <?= Html::closeTag('form'); ?>
                 <?= Html::closeTag('div'); ?>
             <?= Html::closeTag('div'); ?>
         <?= Html::closeTag('div'); ?>
     <?= Html::closeTag('div'); ?>
 <?= Html::closeTag('div'); ?>
