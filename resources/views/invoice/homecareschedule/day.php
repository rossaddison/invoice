<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;
use Yiisoft\Html\Tag\Form;

/**
 * Add or edit one day of the run calendar: the area, then a sub-area inside
 * it (the sub-area list is reloaded when the area changes, see
 * typescript/homecare-day-form.ts), the crew and notes.
 *
 * @var App\Invoice\Setting\SettingRepository $s
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var string $csrf
 * @var string $date
 * @var int $areaId
 * @var int $runId
 * @var list<int> $crewIds
 * @var string $notes
 * @var array<array-key, string> $areas
 * @var array<array-key, string> $runs
 * @var array<int, string> $workers
 * @var bool $replaces
 * @var string|null $error
 * @var int $maxCrew
 * @var string $minDate
 * @var string $maxDate
 * @var string $alert
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

$back = $urlGenerator->generate('homecareschedule/index', [], [
    'year' => substr($date, 0, 4),
    'month' => (string) (int) substr($date, 5, 2),
]);

$label = static fn (string $text, string $for): string
    => H::tag('label', $text, ['class' => 'form-label', 'for' => $for])
        ->render();

$title = $translator->translate(
    $replaces ? 'homecare.schedule.day.edit' : 'homecare.schedule.day.add'
);
// "__ID__" is replaced by the chosen area's id: the same sub-area list as
// the family form
$secondariesUrl = $urlGenerator->generate(
    'family/secondaries',
    ['category_primary_id' => '__ID__']
);

echo H::openTag('div', ['class' => 'row justify-content-center']);
 echo H::openTag('div', ['class' => 'col-12 col-lg-6']);
  echo H::openTag('div', ['class' => 'card']);
   echo H::tag('div', $title, ['class' => 'card-header']);
   echo H::openTag('div', ['class' => 'card-body']);
    if (null !== $error) {
        echo H::tag(
            'div',
            $error,
            ['class' => 'alert alert-danger', 'role' => 'alert']
        );
    }
    if ($replaces) {
        echo H::tag(
            'div',
            $translator->translate('homecare.schedule.day.replaces'),
            ['class' => 'alert alert-warning']
        );
    }
    echo new Form()
        ->post($urlGenerator->generate('homecareschedule/day'))
        ->csrf($csrf)
        ->id('homecare-day-form')
        ->addAttributes(['data-secondaries-url' => $secondariesUrl])
        ->open();

    echo H::openTag('div', ['class' => 'mb-3']);
     echo $label(
         $translator->translate('homecare.schedule.date'),
         'homecare-day-date'
     );
     echo H::input('date', 'date', $date)
         ->id('homecare-day-date')
         ->addAttributes([
             'class' => 'form-control',
             'required' => true,
             'min' => $minDate,
             'max' => $maxDate,
         ])
         ->render();
    echo H::closeTag('div');

    echo H::openTag('div', ['class' => 'mb-3']);
     echo $label(
         $translator->translate('homecare.schedule.area'),
         'homecare-day-area'
     );
     echo H::select('area')
         ->id('homecare-day-area')
         ->optionsData($areas)
         ->prompt('—')
         ->value($areaId > 0 ? (string) $areaId : '')
         ->addAttributes(['class' => 'form-select', 'required' => true])
         ->render();
    echo H::closeTag('div');

    echo H::openTag('div', ['class' => 'mb-3']);
     echo $label(
         $translator->translate('homecare.schedule.run'),
         'homecare-day-run'
     );
     echo H::select('run')
         ->id('homecare-day-run')
         ->optionsData($runs)
         ->prompt('—')
         ->value($runId > 0 ? (string) $runId : '')
         ->addAttributes(['class' => 'form-select', 'required' => true])
         ->render();
    echo H::closeTag('div');

    for ($i = 0; $i < $maxCrew; $i++) {
        echo H::openTag('div', ['class' => 'mb-2']);
         echo $label(
             $translator->translate('homecare.schedule.crew') . ' ' . ($i + 1),
             'homecare-day-worker-' . $i
         );
         echo H::select('worker[' . $i . ']')
             ->id('homecare-day-worker-' . $i)
             ->optionsData($workers)
             ->prompt('—')
             ->value(isset($crewIds[$i]) ? (string) $crewIds[$i] : '')
             ->addAttributes(['class' => 'form-select'])
             ->render();
        echo H::closeTag('div');
    }

    echo H::openTag('div', ['class' => 'mb-3 mt-3']);
     echo $label(
         $translator->translate('homecare.schedule.notes'),
         'homecare-day-notes'
     );
     echo H::input('text', 'notes', $notes)
         ->id('homecare-day-notes')
         ->addAttributes(['class' => 'form-control', 'maxlength' => '255'])
         ->render();
    echo H::closeTag('div');

    echo H::submitButton($translator->translate('save'))
        ->addAttributes(['class' => 'btn btn-success me-2'])
        ->render();
    echo H::a(
        $translator->translate('cancel'),
        $back,
        ['class' => 'btn btn-outline-secondary']
    )->render();
    echo new Form()->close();
   echo H::closeTag('div');
  echo H::closeTag('div');
 echo H::closeTag('div');
echo H::closeTag('div');
