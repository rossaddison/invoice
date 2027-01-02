<?php

declare(strict_types=1);

use App\Invoice\Family\FamilyLabel;
use App\Invoice\Helpers\StreetViewLink;
use App\Infrastructure\Persistence\Family\Family;
use Yiisoft\Html\Html as H;

/**
 * Cleaning run — drag-and-drop street order.
 *
 * @var App\Invoice\Setting\SettingRepository $s
 * @var Yiisoft\Data\Cycle\Reader\EntityReader $streets
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\FastRoute\UrlGenerator $urlGenerator
 * @var string $alert
 * @var string $csrf
 * @var string $reorderUrl
 * @psalm-var array<array-key, string> $secondaries secondary category (area) id => name
 * @var int $secondaryId 0 = every street, otherwise only the streets of that secondary category
 * @psalm-var array<array-key, string> $categories category (primary, a run) id => name
 * @var int $categoryId 0 = every category, otherwise only the streets of that category (run)
 * @psalm-var list<array{url: string, first: int, last: int}> $routeLegs Google Maps routes of the chosen category, empty until one is chosen
 */

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

echo H::openTag('div', ['class' => 'row']);
 echo H::openTag('div', ['class' => 'col-12 col-md-8 offset-md-2']);
  echo H::openTag('div', ['class' => 'card']);
   echo H::openTag('div', ['class' => 'card-header bg-info text-black']);
    echo H::openTag('h4', ['class' => 'mb-0']);
     echo H::tag('i', '', ['class' => 'bi bi-signpost-split me-2']);
     echo H::encode($translator->translate('street.order'));
    echo H::closeTag('h4');
   echo H::closeTag('div');
   echo H::openTag('div', ['class' => 'card-body']);
    echo H::openTag('p', ['class' => 'text-muted mb-3']);
     echo H::encode($translator->translate('street.order.drag.hint'));
    echo H::closeTag('p');

    // Choose a category (?category_primary_id=N, the run) and/or a secondary category (?category_secondary_id=N, an area of
    // the run) to order only those streets; the blank choices show every street. After a category is chosen and the page
    // reloaded, the secondary list holds only that category's areas.
    $secondaryOptions = H::tag('option', $translator->translate('all'), ['value' => ''])->render();
    foreach ($secondaries as $id => $name) {
        $secondaryOptions .= H::tag('option', H::encode($name), [
            'value'    => (string) $id,
            'selected' => (int) $id === $secondaryId,
        ])->encode(false)->render();
    }
    echo H::openTag('form', ['method' => 'get', 'action' => $urlGenerator->generate('family/streetOrder'), 'class' => 'mb-3']);
    $categoryOptions = H::tag('option', $translator->translate('all'), ['value' => ''])->render();
    foreach ($categories as $id => $name) {
        $categoryOptions .= H::tag('option', H::encode($name), [
            'value'    => (string) $id,
            'selected' => (int) $id === $categoryId,
        ])->encode(false)->render();
    }
    echo H::tag('select', $categoryOptions, [
        'name'       => 'category_primary_id',
        'class'      => 'form-select d-inline-block w-auto me-1',
        'aria-label' => $translator->translate('category.primary'),
    ])->encode(false)->render();
    echo H::tag('select', $secondaryOptions, [
        'name'       => 'category_secondary_id',
        'class'      => 'form-select d-inline-block w-auto',
        'aria-label' => $translator->translate('category.secondary'),
    ])->encode(false)->render();
    echo H::tag('button', '🔍', ['type' => 'submit', 'class' => 'btn btn-primary ms-1'])->render();
    // the run sheet PDF of what is listed here: the same category and area
    echo H::a(
        '📄 ' . $translator->translate('pdf'),
        $urlGenerator->generate(
            'family/streetOrderPdf',
            [],
            ($categoryId > 0 ? ['category_primary_id' => (string) $categoryId] : [])
            + ($secondaryId > 0 ? ['category_secondary_id' => (string) $secondaryId] : []),
        ),
        ['class' => 'btn btn-outline-secondary ms-1', 'target' => '_blank', 'rel' => 'noopener noreferrer', 'title' => $translator->translate('street.order.run.sheet')],
    )->render();
    echo H::closeTag('form');

    // The chosen category (run) as Google Maps routes for the phone: its streets and postcodes in street order, in legs
    // of 9 stops, each leg opening in the Maps app.
    if ($categoryId <= 0) {
        echo H::tag('p', H::encode($translator->translate('street.order.route.choose.category')), ['class' => 'text-muted'])->encode(false)->render();
    } elseif ([] !== $routeLegs) {
        echo H::openTag('div', ['class' => 'mb-3']);
        echo H::tag('div', H::encode($translator->translate('street.order.route.legs')), ['class' => 'fw-bold mb-1'])->encode(false)->render();
        foreach ($routeLegs as $legNumber => $leg) {
            echo H::a(
                '🧭 ' . $translator->translate('street.order.route.leg') . ' ' . ($legNumber + 1) . '/' . count($routeLegs)
                    . ' (' . $leg['first'] . '–' . $leg['last'] . ')',
                $leg['url'],
                ['target' => '_blank', 'rel' => 'noopener noreferrer', 'class' => 'btn btn-outline-primary btn-sm me-1 mb-1'],
            )->render();
        }
        echo H::closeTag('div');
    }

    // CSRF token read by family-street-order.ts
    echo H::input('hidden', '_csrf', $csrf, ['id' => 'street-order-csrf']);

    // Status feedback div updated by TypeScript
    echo H::openTag('div', [
        'id'    => 'street-order-status',
        'style' => 'display:none',
    ]);
    echo H::closeTag('div');

    // Drag-and-drop list
    echo H::openTag('ul', [
        'id'               => 'street-order-list',
        'class'            => 'list-group mt-3',
        'data-reorder-url' => $reorderUrl,
    ]);

    $position = 1;
    /** @var Family $street */
    foreach ($streets as $street) {
        echo H::openTag('li', [
            'class'     => 'list-group-item d-flex align-items-center gap-2',
            'draggable' => 'true',
            'data-id'   => (string) $street->reqId(),
            'style'     => 'cursor:grab',
        ]);
         echo H::tag('i', '', ['class' => 'bi bi-grip-vertical text-muted fs-5']);
         echo H::openTag('span', ['class' => 'badge bg-secondary street-position me-2']);
          echo (string) $position;
         echo H::closeTag('span');
         echo H::encode($street->getFamilyName() ?? '');
         // Street View at the start of the street: its postcode's coordinates, or a
         // postcode map search until homecare/fill-street-coordinates has run
         $streetView = StreetViewLink::at(
             $street->getLatitude(),
             $street->getLongitude(),
             $street->getPostcode(),
         );
         if ('' !== $streetView) {
             echo ' ' . H::a('👁', $streetView, [
                 'target' => '_blank',
                 'rel' => 'noopener noreferrer',
                 'draggable' => 'false',
                 'title' => $translator->translate('street.view'),
                 'aria-label' => $translator->translate('street.view'),
             ])->render();
         }
        echo H::closeTag('li');
        $position++;
    }

    echo H::closeTag('ul');

   echo H::closeTag('div'); // card-body
   echo H::openTag('div', ['class' => 'card-footer']);
    echo H::openTag('a', [
        'href'  => $urlGenerator->generate('family/index'),
        'class' => 'btn btn-secondary btn-sm',
    ]);
     echo H::encode(FamilyLabel::forSettings($translator, $s, 'street.order.back.to.families'));
    echo H::closeTag('a');
   echo H::closeTag('div'); // card-footer
  echo H::closeTag('div'); // card
 echo H::closeTag('div'); // col
echo H::closeTag('div'); // row
