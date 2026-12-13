<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * Related logic: see id="modal-copy-inv-multiple" triggered by
 *  <a href="#modal-copy-inv-multiple" data-bs-toggle="modal">
 * Related logic: see InvController index function
 *
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var iterable $clients
 * @var string $csrf
 */

echo H::openTag('div', ['id' => 'modal-copy-inv-multiple', 'class' => 'modal',
    'tabindex' => '-1', 'aria-labelledby' => 'modal-copy-inv-multiple-title']); //0
 echo H::openTag('div', ['class' => 'modal-dialog']); //1
  echo H::openTag('div', ['class' => 'modal-content']); //2
   echo H::openTag('div', ['class' => 'modal-header']); //3
    echo H::openTag('h5', ['class' => 'modal-title', 'id' => 'modal-copy-inv-multiple-title']); //4
     echo $translator->translate('copy.invoice');
    echo H::closeTag('h5'); //4
    echo H::tag('button', '', [
     'type'             => 'button',
     'class'            => 'btn-close',
     'data-bs-dismiss'  => 'modal',
     'aria-label'       => 'Close',
    ]);
   echo H::closeTag('div'); //3
   echo H::openTag('div', ['class' => 'modal-body']); //3
    echo H::openTag('form'); //4
     echo H::hiddenInput('_csrf', $csrf);
     echo H::openTag('div', ['class' => 'mb-3']); //5
      echo H::openTag('label', ['id' => 'modal_created_dates_label']); //6
       echo $translator->translate('date.created');
      echo H::closeTag('label'); //6
      // Multi-day calendar: see typescript/multi-date-picker.ts. Each selected
      // day produces one copy of every ticked invoice (none selected = today).
      echo H::tag('div', '', [
       'id'         => 'modal_created_dates_calendar',
       'role'       => 'group',
       'aria-labelledby' => 'modal_created_dates_label',
       // rounded-3, not rounded: .rounded is a 50% radius in this app's utilities.css, which drew an ellipse
       'class'      => 'border rounded-3 p-2',
       'data-summary-id' => 'modal_created_dates_summary',
       // the scheduled HomeCare run days and their two-letter area codes, shown on the days (display only)
       'data-run-codes-url' => $urlGenerator->generate('homecareschedule/codes'),
      ]);
      echo H::tag('small', '', [
       'id'    => 'modal_created_dates_summary',
       'class' => 'text-muted d-block mt-1',
       'aria-live' => 'polite',
      ]);
     echo H::closeTag('div'); //5
     // Checked = left empty on the copies. Terms and document description are
     // copied by default; note and the client PO fields are suppressed.
     echo H::openTag('div', ['class' => 'mb-3', 'id' => 'modal_copy_inv_suppress_fields']); //5
      echo H::tag('small', $translator->translate('copy.invoice.suppress.fields'), ['class' => 'text-muted d-block']);
      foreach ([
       'terms'                => ['terms', false],
       'note'                 => ['note', true],
       'document_description' => ['document.description', false],
       'client_po_number'     => ['client.po.number', true],
       'client_po_person'     => ['client.po.person', true],
      ] as $field => [$labelKey, $checked]) {
       echo H::openTag('div', ['class' => 'form-check']); //6
        echo H::tag('input', '', [
         'class'   => 'form-check-input',
         'type'    => 'checkbox',
         'name'    => 'copy_inv_suppress_fields[]',
         'value'   => $field,
         'id'      => 'copy_inv_suppress_' . $field,
         'checked' => $checked,
        ]);
        echo H::tag('label', $translator->translate($labelKey), [
         'class' => 'form-check-label',
         'for'   => 'copy_inv_suppress_' . $field,
        ]);
       echo H::closeTag('div'); //6
      }
     echo H::closeTag('div'); //5
     echo H::openTag('div', ['class' => 'mb-2']); //5
      echo H::tag('input', '', [
       'type'         => 'text',
       'id'           => 'copy-inv-multiple-client-search',
       'class'        => 'form-control form-control-sm',
       'placeholder'  => $translator->translate('search') . '…',
       // WCAG 3.3.2: placeholder alone isn't a reliable label (it
       // disappears once the field has a value, and isn't announced
       // consistently by every screen reader) -- aria-label backs it.
       'aria-label'   => $translator->translate('search'),
       'autocomplete' => 'off',
      ]);
     echo H::closeTag('div'); //5
     echo H::openTag('div', ['id' => 'copy-inv-multiple-client-list',
         'style' => 'max-height:280px;overflow-y:auto;']); //5
      /**
       * @var App\Infrastructure\Persistence\Client\Client $client
       */
      foreach ($clients as $client) {
       $id = $client->reqId();
       echo H::openTag('div', ['class' => 'form-check']); //6
        echo H::tag('input', '', [
         'class' => 'form-check-input',
         'type'  => 'checkbox',
         'name'  => 'copy_inv_multiple_client_ids[]',
         'value' => $id,
         'id'    => 'copy_inv_multiple_client_' . $id,
        ]);
        echo H::openTag('label', ['class' => 'form-check-label',
            'for' => 'copy_inv_multiple_client_' . $id]); //7
         echo H::encode($client->getClientName());
        echo H::closeTag('label'); //7
       echo H::closeTag('div'); //6
      }
     echo H::closeTag('div'); //5
     echo H::tag('hr');
     echo H::openTag('div', ['class' => 'mb-2']); //5 spreadsheet section
      echo H::openTag('div', ['class' => 'd-flex align-items-center justify-content-between mb-1']); //6
       echo H::openTag('small', ['class' => 'text-muted fw-semibold']); //7
        echo $translator->translate('spreadsheet.import');
       echo H::closeTag('small'); //7
       echo H::openTag('a', [
        'href'   => '/invoice/inv/copycsvtemplate',
        'class'  => 'btn btn-outline-secondary btn-sm',
        'target' => '_blank',
       ]); //7
        echo H::tag('i', '', ['class' => 'bi bi-download']);
        echo ' ' . $translator->translate('download.template');
       echo H::closeTag('a'); //7
      echo H::closeTag('div'); //6
      echo H::tag('input', '', [
       'type'       => 'file',
       'id'         => 'copy_inv_csv_file',
       'accept'     => '.csv',
       'class'      => 'form-control form-control-sm mb-2',
       // WCAG 1.3.1: no visible <label> for this file input -- the
       // preceding text is a heading for the whole section, not a label
       // programmatically tied to this specific control.
       'aria-label' => $translator->translate('spreadsheet.import'),
      ]);
      echo H::openTag('div', ['id' => 'copy_inv_csv_preview', 'style' => 'display:none;max-height:160px;overflow-y:auto;']); //6
       echo H::openTag('table', ['class' => 'table table-sm table-bordered mb-0']); //7
        echo H::openTag('thead'); //8
         echo H::openTag('tr'); //9
          echo H::tag('th', 'date_created');
          echo H::tag('th', 'note');
          echo H::tag('th', 'same_amount');
          echo H::tag('th', 'payment_date');
         echo H::closeTag('tr'); //9
        echo H::closeTag('thead'); //8
        echo H::tag('tbody', '', ['id' => 'copy_inv_csv_tbody']);
       echo H::closeTag('table'); //7
      echo H::closeTag('div'); //6
     echo H::closeTag('div'); //5
    echo H::closeTag('form'); //4
   echo H::closeTag('div'); //3
   echo H::openTag('div', ['class' => 'modal-footer']); //3
    echo H::tag('button', $translator->translate('cancel'), [
     'type'            => 'button',
     'class'           => 'btn btn-secondary',
     'data-bs-dismiss' => 'modal',
    ]);
    echo H::openTag('button', [
     'type'  => 'button',
     'class' => 'btn btn-primary',
     'id'    => 'modal_copy_inv_spreadsheet_confirm',
     'style' => 'display:none;',
    ]); //3
     echo H::tag('i', '', ['class' => 'bi bi-table']);
     echo ' ' . $translator->translate('import.spreadsheet');
    echo H::closeTag('button'); //3
    echo H::openTag('button', [
     'type'  => 'button',
     'class' => 'modal_copy_inv_multiple_confirm btn btn-success',
     'id'    => 'modal_copy_inv_multiple_confirm',
    ]); //3
     echo H::tag('i', '', ['class' => 'bi bi-check-lg']);
     echo ' ' . $translator->translate('submit');
    echo H::closeTag('button'); //3
   echo H::closeTag('div'); //3
  echo H::closeTag('div'); //2
 echo H::closeTag('div'); //1
echo H::closeTag('div'); //0
