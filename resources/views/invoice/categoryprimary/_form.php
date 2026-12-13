<?php

declare(strict_types=1);

use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 * @var App\Invoice\CategoryPrimary\CategoryPrimaryForm $form
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var string $csrf
 * @var string $actionName
 * @var string $title
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<string, list<string>> $errors
 * @var string|null $codeError
 * @psalm-var array<array-key, array<array-key, string>|string> $category_primaries
 */

?><?= Html::openTag('h1'); ?>
    <?= Html::encode($title) ?>
<?= Html::closeTag('h1'); ?>
<?= Html::openTag('div', ['class' => 'container-fluid py-3']); ?>
    <?= Html::openTag('div', ['class' => 'row justify-content-center']); ?>
        <?= Html::openTag('div', ['class' => 'col-12 col-lg-10 col-xl-10']); ?>
            <?= Html::openTag('div', ['class' => 'card border border-dark shadow-2-strong rounded-3']); ?>
                <?= Html::openTag('div', ['class' => 'card-header']); ?>
                    <?= Html::openTag('h1', ['class' => 'fw-normal h3 text-center']); ?>
                        <?= $translator->translate('add'); ?>
                    <?= Html::closeTag('h1'); ?>
                    <?=  new Form()->post($urlGenerator->generate($actionName, $actionArguments))->enctypeMultipartFormData()->csrf($csrf)->id('CategoryPrimaryForm')->open();?>
                        <?= $button::backSave(); ?>
                        <?= Html::openTag('div', ['class' => 'container']); ?>
                            <?= Html::openTag('div', ['class' => 'row']); ?>
                                <?= Html::openTag('div', ['class' => 'col card mb-3']); ?>
                                    <?= Html::openTag('div', ['class' => 'card-header']); ?>
                                        <?= Html::openTag('h5'); ?>
                                            <?= Html::encode($title) ?>
                                        <?= Html::closeTag('h5'); ?>
                                        <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'name')
                                                ->label($translator->translate('name'))
                                                ->addInputAttributes([
                                                    'class' => 'form-control form-control-lg',
                                                ])
                                                ->value(Html::encode($form->getname()))
                                                ->placeholder($translator->translate('name')); ?>
                                        <?= Html::closeTag('div'); ?>
                                        <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'postcode')
                                                ->label($translator->translate('category.primary.postcode'))
                                                ->addInputAttributes(['class' => 'form-control form-control-lg'])
                                                ->value(Html::encode($form->getPostcode() ?? ''))
                                                ->placeholder('AB1 2CD')
                                                ->hint($translator->translate('category.primary.postcode.hint')); ?>
                                        <?= Html::closeTag('div'); ?>
                                        <?= Html::openTag('div'); ?>
                                            <?= Field::text($form, 'abbreviated_name_code')
                                                ->label($translator->translate('category.primary.code'))
                                                ->addInputAttributes(['class' => 'form-control form-control-lg', 'maxlength' => 2])
                                                ->value(Html::encode($form->getAbbreviatedNameCode() ?? ''))
                                                ->placeholder('NE')
                                                ->hint($translator->translate('category.primary.code.hint')); ?>
                                            <?php if (isset($codeError)) : ?>
                                                <?= Html::div($codeError, ['class' => 'alert alert-danger mt-2', 'role' => 'alert']); ?>
                                            <?php endif; ?>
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