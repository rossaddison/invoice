<?php

declare(strict_types=1);

/**
 * Related logic: see GeneratorController function form
 * @var App\Infrastructure\Persistence\Gentor\Gentor $generator
 * @var Cycle\Database\Table $orm_schema
 * @var array $relations
 */

echo "<?php\n";
// Same snake_case -> PascalCase accessor-name helper as _view.php/Entity.php/
// Form.php/Service.php -- $form's getters (on the Form model) are named from
// this, not the raw column name.
$toPascalCase = static fn (string $name): string => str_replace('_', '', ucwords($name, '_'));
?>

declare(strict_types=1);

use Yiisoft\FormModel\Field;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Form;

/**
 * @var App\Invoice\<?= $generator->getCamelcaseCapitalName(); ?>\<?= $generator->getCamelcaseCapitalName(); ?>Form $form
 * @var App\Invoice\Setting\SettingRepository $s
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var string $csrf
 * @var string $actionName
 * @var string $title
 * @psalm-var array<string, Stringable|null|scalar> $actionArguments
 * @psalm-var array<string,list<string>> $errors
 * @psalm-var array<array-key, array<array-key, string>|string> $<?= $generator->getSmallSingularName(); ?>
 */

<?php
    echo "?>";
echo '<?= Html::openTag(\'h1\'); ?><?= Html::encode($title) ?><?= Html::closeTag(\'h1\'); ?>';
echo "<?= Html::openTag('div',['class'=>'container-fluid py-3']); ?>";
echo "<?= Html::openTag('div',['class'=>'row justify-content-center']); ?>";
echo "<?= Html::openTag('div',['class'=>'col-12 col-lg-10 col-xl-10']); ?>";
echo "<?= Html::openTag('div',['class'=>'card border border-dark shadow-2-strong rounded-3']); ?>";
echo "<?= Html::openTag('div',['class'=>'card-header']); ?>";

echo "<?= Html::openTag('h1',['class'=>'fw-normal h3 text-center']); ?>";
echo '<?= $title; ?>';
echo "<?= Html::closeTag('h1'); ?>";

echo "<?=  new Form()";
echo '->post($urlGenerator->generate($actionName, $actionArguments))';
echo "->enctypeMultipartFormData()";
echo '->csrf($csrf)';
echo "->id('" . $generator->getCamelcaseCapitalName() . "Form')";
echo "->open()";
echo "?>";
echo '<?= $button::backSave(); ?>';
echo "<?= Html::openTag('div', ['class' => 'container']); ?>";
echo "<?= Html::openTag('div', ['class' => 'row']); ?>";
echo "<?= Html::openTag('div', ['class' => 'col card mb-3']); ?>";
echo "<?= Html::openTag('div',['class' => 'card-header']); ?>";
echo "      <?= Html::openTag('h5'); ?>";
echo              '<?= Html::encode($title) ?>; ?>';
echo "      <?= Html::closeTag('h5'); ?>";

/**
 * @var App\Infrastructure\Persistence\GentorRelation\GentorRelation $relation
 */
foreach ($relations as $relation) {
    echo "    <?= Html::openTag('div'); ?>";
    echo '    <?= Field::select($' . 'form, ' . "'" . ($relation->getLowercaseName() ?? '') . "_id')";
    echo "      ->addInputAttributes([";
    echo "           'class' => 'form-control form-control-lg',";
    echo "      ])";
    echo '      ->value($form->get' . ucfirst($relation->getLowercaseName() ?? '') . "_id())";
    echo '      ->prompt($translator->translate(\'i.none\'))';
    echo '      ->optionsData($' . ($relation->getLowercaseName() ?? '') . 's)';
    echo '    ?>';
}
echo '      <?= Html::closeTag(\'div\'); ?>';

// exclude relations or fields ending in '_id'
foreach ($orm_schema->getColumns() as $column) {
    /**
     * If the column is not a relation column ending in _id
     * Related logic: see src/Invoice/Entity/Product
     * Related logic: see #[Column(type: 'integer(11)', nullable: true)]
     * Related logic: see private ?int $family_id = null;
     */
    if (substr($column->getName(), -3) !== '_id') { // LooseEqualityComparison
        /**
         * Related logic: see src/Invoice/Entity/Client
         * Related logic: see #[Column(type: 'bool', default: false)]
         * Related logic: see private bool $client_active = false;
         */
        if (($column->getType() === 'bool') && ($column->getAbstractType() === 'bool')) {
            echo "<?= Html::openTag('div'); ?>";
            echo '<?= Field::checkbox($form,' . "'" . $column->getName() . "')";
            echo "    ->inputLabelAttributes(['class' => 'form-check-label'])";
            echo "    ->inputClass('form-check-input')";
            echo '    ->ariaDescribedBy($translator->translate(' . "'" . $column->getName() . '))';
            echo '?>';
            echo '<?= Html::closeTag(\'div\'); ?>';
        }
        /**
         * Related logic: see src/Invoice/Entity/ClientNote
         * Related logic: see #[Column(type: 'date', nullable: false)]
         * Related logic: see private mixed $date_note;
         */
        if (($column->getType() === 'mixed') && (($column->getAbstractType() === 'date'))) {
            echo "<?= Html::openTag('div'); ?>";
            echo '<?= Field::date($form,' . "'" . $column->getName() . "')";
            echo "    ->label()";
            echo "    ->addInputAttributes(['data-action' => 'show-picker'])";
            echo '    ->value($form->get' . ucfirst($toPascalCase($column->getName())) . '() ? ($form->get' . ucfirst($toPascalCase($column->getName())) . '())->format(\'Y-m-d\') : \'\')';
            echo '?>';
            echo '<?= Html::closeTag(\'div\'); ?>';
        }
        /**
         * Related logic: see src/Invoice/Entity/Product
         * Related logic: see #[Column(type: 'decimal(20,2)', nullable: true)]
         * Related logic: see private ?float $purchase_price = null;
         */
        if (($column->getType() === 'float') && ($column->getAbstractType() === 'decimal')) {
            echo "<?= Html::openTag('div'); ?>";
            echo '<?= Field::text($form,' . "'" . $column->getName() . "')";
            echo '    ->label($translator->translate(' . "'" . $column->getName() . '))';
            echo '    ->addInputAttributes([';
            echo "        'class' => 'form-control form-control-lg',";
            echo '    ])';
            echo '    ->value($s->formatAmount((float)($form->get' . ucfirst($toPascalCase($column->getName())) . '() ?? 0.00)))';
            echo '    ->placeholder($translator->translate(' . "'" . $column->getName() . '))';
            echo '?>';
            echo '<?= Html::closeTag(\'div\'); ?>';
        }
        /**
         * Related logic: see src/Invoice/Entity/ClientNote
         * Related logic: see #[Column(type: 'longText', nullable:false)]
         * Related logic: see private string $note =  '';
         */
        // LooseEqualityComparison
        if (($column->getType() === 'string')
            && ($column->getAbstractType() !== 'date')) {
            echo "<?= Html::openTag('div'); ?>";
            echo '<?= Field::text($form,' . "'" . $column->getName() . "')";
            echo '    ->label($translator->translate(' . "'" . $column->getName() . '))';
            echo '    ->addInputAttributes([';
            echo "        'class' => 'form-control form-control-lg',";
            echo '    ])';
            echo '    ->value(Html::encode(' . '$' . 'form->get' . ucfirst($toPascalCase($column->getName())) . '()' . '))';
            echo '    ->placeholder($' . 'translator->translate(' . "'" . $column->getName() . '))';
            echo '?>';
            echo '<?= Html::closeTag(\'div\'); ?>';
        }

        // LooseEqualityComparison
        if (($column->getType() === 'int') && ($column->getAbstractType() !== 'date')
            && ($column->getAbstractType() !== 'primary')) {
            echo "<?= Html::openTag('div'); ?>";
            echo '<?= Field::text($form,' . "'" . $column->getName() . "')";
            echo '    ->label($translator->translate(' . "'" . $column->getName() . '))';
            echo '    ->addInputAttributes([';
            echo "        'class' => 'form-control form-control-lg',";
            echo '    ])';
            echo '    ->value(Html::encode(' . '$' . 'form->get' . ucfirst($toPascalCase($column->getName())) . '()' . '))';
            echo '    ->placeholder($' . 'translator->translate(' . "'" . $column->getName() . '))';
            echo '?>';
            echo '<?= Html::closeTag(\'div\'); ?>';
        }
    } // if substr
} // foreach columns

echo "<?= Html::closeTag('form'); ?>";

echo '<?= Html::closeTag(\'div\'); ?>';
echo '<?= Html::closeTag(\'div\'); ?>';
echo '<?= Html::closeTag(\'div\'); ?>';
echo '<?= Html::closeTag(\'div\'); ?>';
echo '<?= Html::closeTag(\'div\'); ?>';
