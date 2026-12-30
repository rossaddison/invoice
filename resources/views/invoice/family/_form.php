<?php

declare(strict_types=1);

use App\Invoice\Family\FamilyLabel;
use App\Widget\PostCodeFinderLabel;
use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

// Include CSS for the number picker
echo Html::cssFile('/assets/css/family-commalist-picker.css');

/**
 * @var App\Invoice\Family\FamilyForm $form
 * @var App\Invoice\FamilyCustom\FamilyCustomForm $familyCustomForm
 * @var App\Infrastructure\Persistence\Family\Family $family
 *
 * Related logic: see config\common\params.php 'cvH'
 * @var App\Invoice\Helpers\CustomValuesHelper $cvH
 *
 * @var App\Invoice\Setting\SettingRepository $s
 * @var App\Widget\Button $button
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var App\Infrastructure\Persistence\Family\Family|null $family
 * @var array $customValues
 * @var array $customFields
 * @var string $csrf
 * @var array $familyCustomValues
 * @var string $actionName
 * @var string $title
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<string,list<string>> $errors
 * @psalm-var array<string,list<string>> $errorsCustom
 * @psalm-var array<array-key, array<array-key, string>|string> $categoryPrimaries
 * @psalm-var array<array-key, array<array-key, string>|string> $categorySecondaries
 *
 */


$postcode = $translator->translate('dwelling.postcode');
$postCodeFinder = new PostCodeFinderLabel($s, $urlGenerator, $translator);
?>

<?=  new Form()
    ->post($urlGenerator->generate($actionName, $actionArguments))
    ->enctypeMultipartFormData()
    ->csrf($csrf)
    ->id('FamilyForm')
    ->addAttributes([
        // "__ID__" is replaced by the chosen category primary's id
        'data-secondaries-url' => $urlGenerator->generate(
            'family/secondaries',
            ['category_primary_id' => '__ID__']
        ),
    ])
    ->open() ?>

<?= Html::openTag('div', ['class' => 'container-fluid py-3']); ?>
  <?= Html::openTag('div', ['class' => 'row justify-content-center']); ?>
    <?= Html::openTag('div', ['class' => 'col-12 col-lg-10 col-xl-10']); ?>
      <?= Html::openTag('div', ['class' => 'card border border-dark shadow-2-strong rounded-3']); ?>
        <?= Html::openTag('div', ['class' => 'card-header']); ?>
          <?= Html::openTag('h1', ['class' => 'fw-normal h3 text-center']); ?>
            <?= Html::encode($title) ?>
          <?= Html::closeTag('h1'); ?>
          <?= Html::openTag('div', ['id' => 'headerbar']); ?>
            <?= $button::backSave(); ?>
            <?= Html::openTag('div', ['id' => 'content']); ?>
              <?= Html::openTag('div', ['class' => 'row']); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::errorSummary($form)
                    ->errors($errors)
                    ->header($translator->translate('error.summary'))
                    ->onlyProperties(...['family_name', 'category_primary_id', 'category_secondary_id'])
                    ->onlyCommonErrors()
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::text($form, 'family_name')
                    ->label(FamilyLabel::forSettings($translator, $s, 'family.name'))
                    ->addInputAttributes([
                        'placeholder' => FamilyLabel::forSettings($translator, $s, 'family.name'),
                        'value' => Html::encode($form->getFamilyName() ?? ''),
                        'class' => 'form-control form-control-lg',
                        'id' => 'family_name',
                    ])
                    ->hint($translator->translate('hint.this.field.is.required'));
                  ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?php
                  // Street order info — read-only; managed via the drag-and-drop page
                  $sortOrder = isset($family) ? $family->getStreetSortOrder() : null;
                  ?>
                  <?= Html::openTag('div', ['class' => 'alert alert-light border d-flex align-items-center gap-3 py-2']); ?>
                    <?= Html::tag('i', '', ['class' => 'bi bi-signpost-split fs-5 text-secondary']); ?>
                    <?= Html::openTag('div'); ?>
                      <?php if ($sortOrder !== null): ?>
                        <?= Html::encode($translator->translate('street.order.position')) ?>
                        <?= Html::openTag('strong'); ?>
                          <?= Html::encode((string) $sortOrder) ?>
                        <?= Html::closeTag('strong'); ?>
                        &nbsp;&mdash;&nbsp;
                      <?php endif; ?>
                      <?= Html::openTag('a', [
                          'href'  => $urlGenerator->generate(
                              'family/streetOrder',
                              [],
                              // opens on this street's category and area, so only its neighbours are listed
                              (null !== $form->getCategoryPrimaryId() && $form->getCategoryPrimaryId() > 0
                                  ? ['category_primary_id' => (string) $form->getCategoryPrimaryId()]
                                  : [])
                              + (null !== $form->getCategorySecondaryId() && $form->getCategorySecondaryId() > 0
                                  ? ['category_secondary_id' => (string) $form->getCategorySecondaryId()]
                                  : []),
                          ),
                          'class' => 'alert-link',
                      ]); ?>
                        <?= Html::encode($translator->translate('street.order.manage.link')) ?>
                      <?= Html::closeTag('a'); ?>
                    <?= Html::closeTag('div'); ?>
                  <?= Html::closeTag('div'); ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::text($form, 'postcode')
                    ->label($postCodeFinder->label($postcode))
                    ->labelConfig(['encode()' => [false]])
                    ->addInputAttributes([
                        'class' => 'form-control form-control-lg',
                        'maxlength' => 10,
                    ])
                    ->value($form->getPostcode() ?? '')
                    ->placeholder($translator->translate('dwelling.postcode'))
                    ->hint($translator->translate('hint.this.field.is.not.required'));
                  ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::checkbox($form, 'contracted')
                    ->inputLabelAttributes(['class' => 'form-check-label'])
                    ->inputClass('form-check-input')
                    ->label($translator->translate('contracted'));
                  ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::select($form, 'category_primary_id')
    ->label($translator->translate('category.primary'))
    ->addInputAttributes([
        'class' => 'form-control  alert alert-warning',
    ])
    ->value($form->getCategoryPrimaryId())
    ->prompt($translator->translate('none'))
    ->addInputAttributes(['id' => 'family-form-category-primary-id'])
    ->optionsData($categoryPrimaries);
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::select($form, 'category_secondary_id')
    ->label($translator->translate('category.secondary'))
    ->addInputAttributes([
        'class' => 'form-control  alert alert-warning',
    ])
    ->value($form->getCategorySecondaryId())
    ->prompt($translator->translate('none'))
    ->addInputAttributes(['id' => 'family-form-category-secondary-id'])
    ->optionsData($categorySecondaries);
?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::textarea($form, 'family_commalist')
                    ->label($translator->translate('family.comma.list'))
                    ->addInputAttributes([
                        'placeholder' => $translator->translate('family.comma.list'),
                        'value' => Html::encode($form->getFamilyCommalist() ?? ''),
                        'class' => 'form-control form-control-lg',
                        'id' => 'family_commalist',
                        'rows' => '3',
                    ])
                    ->hint($translator->translate('hint.this.field.is.not.required'));
                  ?>

                  <!-- Angular Number Picker Container -->
                  <div class="mt-2">
                    <button type="button" class="btn btn-outline-primary btn-sm"
                            data-action="toggle-commalist-picker" id="toggle-picker-btn">
                      <i class="bi bi-grid-3x3-gap"></i> Show Number Picker
                    </button>
                  </div>

                  <div id="commalist-picker-container" class="mt-3" style="display: none;">
                    <div class="alert alert-info">
                      <small><i class="bi bi-info-circle"></i> Click numbers below to add them to your comma list. The textarea above will be automatically updated.</small>
                    </div>
                    <!-- Angular app will be mounted here -->
                  </div>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                  <?= Field::text($form, 'family_productprefix')
                    ->label($translator->translate('family.product.prefix'))
                    ->addInputAttributes([
                        'placeholder' => $translator->translate('family.product.prefix'),
                        'value' => Html::encode($form->getFamilyProductprefix() ?? ''),
                        'class' => 'form-control form-control-lg',
                        'id' => 'family_productprefix',
                    ])
                    ->hint($translator->translate('hint.this.field.is.not.required'));
                  ?>
                <?= Html::closeTag('div'); ?>
                <?= Html::openTag('div', ['class' => 'mb-3']); ?>
                <?php
                    /**
                     * @var App\Infrastructure\Persistence\CustomField\CustomField $customField
                     */
                    foreach ($customFields as $customField): ?>
                        <?php
                            if ($customField->getLocation() !== 0) {
                                continue;
                            }
                        ?>
                        <?php $cvH->printFieldForForm(
                            $customField,
                            $familyCustomForm,
                            $translator,
                            $urlGenerator,
                            $familyCustomValues,
                            $customValues); ?>
                    <?php endforeach; ?>
                <?= Html::closeTag('div'); ?>
              <?= Html::closeTag('div'); ?>
            <?= Html::closeTag('div'); ?>
<?php
/**
 * Prefix-required-on-submit validation moved to
 * src/typescript/family-form-validation.ts (bundled into
 * invoice-typescript-iife.js) so script-src no longer needs 'unsafe-inline'.
 * It self-initializes unconditionally from index.ts.
 */
?>
          <?= Html::closeTag('div'); ?>
        <?= Html::closeTag('div'); ?>
      <?= Html::closeTag('div'); ?>
    <?= Html::closeTag('div'); ?>
  <?= Html::closeTag('div'); ?>
<?= Html::closeTag('div'); ?>

<?=  new Form()->close() ?>