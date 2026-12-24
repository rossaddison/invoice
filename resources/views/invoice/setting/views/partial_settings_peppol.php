<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;
use Yiisoft\Html\Tag\Option;
use Yiisoft\Html\Tag\I;

/**
* @var App\Invoice\Setting\SettingRepository $s
* @var Yiisoft\Translator\TranslatorInterface $translator
* @var array $body
* @var array $stand_in_codes
* @var array $gateway_currency_codes
* @var string $config_tax_currency
*/

$kEnablePeppol = 'settings[enable_peppol]';
$kPeppolDebugEmojis = 'settings[peppol_debug_with_emojis]';
$kPeppolDebugValidator = 'settings[peppol_debug_with_internal_validator]';
$kPeppolValidateBeforeSend = 'settings[peppol_validate_before_send]';
$kPeppolXmlStream = 'settings[peppol_xml_stream]';
$kPeppolDocCurrency = 'settings[peppol_document_currency]';
$kCurrencyCodeFrom = 'settings[currency_code_from]';
$kCurrencyCodeTo = 'settings[currency_code_to]';
$kCurrencyFromTo = 'settings[currency_from_to]';
$kCurrencyToFrom = 'settings[currency_to_from]';
$kStandInCode = 'settings[stand_in_code]';
$kEnableClientPeppol = 'settings[enable_client_peppol_defaults]';
$kIncludeDelivery = 'settings[include_delivery_period]';
$kAutoUpdateExchangeRate = 'settings[auto_update_exchange_rate]';
$inputSmFormControl = 'form-select form-select-sm';

$row = ['class' => 'row'];
$colMd6 = ['class' => 'col-12 col-md-6'];
$colMd8 = ['class' => 'col-12 col-md-8 offset-md-2'];
$panel = ['class' => 'card'];
$panelHead = ['class' => 'card-header'];
$panelBody = ['class' => 'card-body'];
$formGroup = ['class' => 'mb-3'];
$checkbox = ['class' => 'form-check'];
$inputGroup = ['class' => 'mb-3'];
$inputGroupText = ['class' => 'btn btn-sm btn-outline-secondary ms-1'];
$iP = 'https://docs.peppol.eu/poacc/billing/3.0/'
        . 'syntax/ubl-invoice/cac-InvoicePeriod/';
echo H::openTag('div', $row); //1
 echo H::openTag('div', $colMd8); //2

  echo H::openTag('div', $panel); //3
   echo H::openTag('div', $panelHead); //4
    echo $translator->translate('peppol.electronic.invoicing');
   echo H::closeTag('div'); //4
   /* Enable Peppol */
   echo H::openTag('div', $panelBody); //4
    echo H::openTag('div', $row); //5
     echo H::openTag('div', $colMd6); //6
      echo H::openTag('div', $formGroup); //7
       echo H::openTag('div', $checkbox); //8
        $body[$kEnablePeppol] =
        $s->getSetting('enable_peppol');
        echo H::openTag('input', [
          'type' => 'hidden',
          'name' => $kEnablePeppol,
          'value' => '0'
         ]);
         echo H::openTag('input', [
          'type' => 'checkbox',
          'class' => 'form-check-input',
          'id' => 'enable_peppol',
          'name' => $kEnablePeppol,
          'value' => '1',
          'checked' => ($body[
          $kEnablePeppol
         ] === '1') ? 'checked' : null // LooseEqualityComparison
         ]);
         echo H::openTag('label', ['class' => 'form-check-label', 'for' => 'enable_peppol']);
          echo H::a(
           $translator->translate('peppol.enable'),
           'https://www.datypic.com/sc/ubl21/ss.html',
           [
           'class' => 'text-decoration-none'
          ]
          );
         echo H::closeTag('label');
       echo H::closeTag('div'); //8
      echo H::closeTag('div'); //7
     echo H::closeTag('div'); //6
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kPeppolDebugEmojis
      ]);
       echo $translator->translate(
        'peppol.debug.with.emojis'
       );
       echo $s->infoIcon('peppol_debug_with_emojis');
      echo H::closeTag('label');
      $body[$kPeppolDebugEmojis] =
      $s->getSetting(
       'peppol_debug_with_emojis'
      );
      echo H::openTag('select', [
       'name' => $kPeppolDebugEmojis,
       'id' => $kPeppolDebugEmojis,
       'class' => 'form-select',
      ]);
       echo  new Option()
        ->value('0')
        ->content($translator->translate('no'));
       echo  new Option()
        ->value('1')
        ->selected(
         $body[$kPeppolDebugEmojis]
         // LooseEqualityComparison
         === '1'
        )
        ->content($translator->translate('yes'));
      echo H::closeTag('select');
     echo H::closeTag('div'); //6
     /* Use Helpers\Peppol\PeppolValidator to validate the e-invoice using
     https://docs.peppol.eu/poacc/billing/3.0/2026-Q4/rules/ubl-peppol/ rules
     Defaults to Yes. Refer to */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' =>
       $kPeppolDebugValidator
      ]);
       echo $translator->translate(
        'peppol.debug.with.internal.validator'
       );
      echo H::closeTag('label');
      $body[
       $kPeppolDebugValidator
      ] = $s->getSetting(
      'peppol_debug_with_internal_validator'
      );
      echo H::openTag('select', [
       'name' =>
       $kPeppolDebugValidator,
       'id' =>
       $kPeppolDebugValidator,
       'class' => 'form-select',
      ]);
       echo  new Option()
        ->value('0')
        ->content($translator->translate('no'));
       echo  new Option()
        ->value('1')
        ->selected(
         $body[
         $kPeppolDebugValidator
        // LooseEqualityComparison
        ] === '1'
       )
        ->content($translator->translate('yes'));
      echo H::closeTag('select');
     echo H::closeTag('div'); //6
     /* Do not send an invoice that the same validator rejects. On unless
     the saved value is exactly '0', so an install that never saved it (an
     empty value) is shown as Yes and stays protected after a save. */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kPeppolValidateBeforeSend
      ]);
       echo $translator->translate('peppol.validate.before.send');
       echo $s->infoIcon('peppol_validate_before_send');
      echo H::closeTag('label');
      $body[$kPeppolValidateBeforeSend] =
       $s->getSetting('peppol_validate_before_send');
      echo H::openTag('select', [
       'name' => $kPeppolValidateBeforeSend,
       'id' => $kPeppolValidateBeforeSend,
       'class' => 'form-select',
      ]);
       echo  new Option()
        ->value('0')
        ->selected($body[$kPeppolValidateBeforeSend] === '0')
        ->content($translator->translate('no'));
       echo  new Option()
        ->value('1')
        ->selected($body[$kPeppolValidateBeforeSend] !== '0')
        ->content($translator->translate('yes'));
      echo H::closeTag('select');
     echo H::closeTag('div'); //6
     /* Fill Client Peppol Form with OpenPeppol defaults for testing */
     echo H::openTag('div', $colMd6); //6
      echo H::openTag('div', $formGroup); //7
       echo H::openTag('div', $checkbox); //8
        $body[$kEnableClientPeppol]
        = $s->getSetting(
         'enable_client_peppol_defaults'
        );
        echo H::openTag('input', [
          'type' => 'hidden',
          'name' =>
          $kEnableClientPeppol,
          'value' => '0'
         ]);
         echo H::openTag('input', [
          'type' => 'checkbox',
          'class' => 'form-check-input',
          'id' => 'enable_client_peppol_defaults',
          'name' =>
          $kEnableClientPeppol,
          'value' => '1',
          'checked' => ($body[
          $kEnableClientPeppol
         ] === '1') ? 'checked' : null // LooseEqualityComparison
         ]);
         echo H::openTag('label', ['class' => 'form-check-label', 'for' => 'enable_client_peppol_defaults']);
          echo $translator->translate(
           'peppol.client.defaults'
          );
         echo H::closeTag('label');
       echo H::closeTag('div'); //8
      echo H::closeTag('div'); //7
     echo H::closeTag('div'); //6
     /* Peppol From Currency e.g. GBP */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kCurrencyCodeFrom
      ]);
       echo $translator->translate(
        'peppol.currency.code.from'
       );
      echo H::closeTag('label');
      $body[$kCurrencyCodeFrom] =
      $s->getSetting('currency_code_from') ?:
      $config_tax_currency;
      echo H::openTag('select', [
       'name' => $kCurrencyCodeFrom,
       'disabled' => 'disabled',
       'id' => $kCurrencyCodeFrom,
       'class' => $inputSmFormControl
      ]);
       echo  new Option()
        ->value('0')
        ->content($translator->translate('none'));
       /**
       * @var string $val
       */
       foreach (array_keys($gateway_currency_codes) as $val) {
       echo  new Option()
        ->value($val)
        ->selected(
         $body[$kCurrencyCodeFrom]
         === $val // LooseEqualityComparison
        )
        ->content($val);
       }
      echo H::closeTag('select');
     echo H::closeTag('div'); //6
     /* Peppol To Currency e.g. ZAR */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kCurrencyCodeTo
      ]);
       echo $translator->translate(
        'peppol.currency.code.to'
       );
      echo H::closeTag('label');
      $body[$kCurrencyCodeTo] =
      $s->getSetting('currency_code_to') ?:
      $config_tax_currency;
      echo H::openTag('select', [
       'name' => $kCurrencyCodeTo,
       'id' => $kCurrencyCodeTo,
       'class' => $inputSmFormControl
      ]);
       echo  new Option()
        ->value('0')
        ->content($translator->translate('none'));
       /**
       * @var string $val
       */
       foreach (array_keys($gateway_currency_codes) as $val) {
       echo  new Option()
        ->value($val)
        ->selected(
         $body[$kCurrencyCodeTo]
         === $val // LooseEqualityComparison
        )
        ->content($val);
       }
      echo H::closeTag('select');
     echo H::closeTag('div'); //6
     /* Peppol Document Currency */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kPeppolDocCurrency
      ]);
       echo $translator->translate(
        'peppol.document.currency'
       );
       echo $s->infoIcon('peppol_document_currency');
      echo H::closeTag('label');
      $body[$kPeppolDocCurrency] = $s->getSetting('peppol_document_currency')
        ?: $config_tax_currency;
      echo H::openTag('select', [
       'name' => $kPeppolDocCurrency,
       'id' => $kPeppolDocCurrency,
       'class' => $inputSmFormControl
      ]);
       echo  new Option()
        ->value('0')
        ->content($translator->translate('none'));
       /**
       * @var string $val
       */
       foreach (array_keys($gateway_currency_codes) as $val) {
       echo  new Option()
        ->value($val)
        ->selected(
         $body[
         $kPeppolDocCurrency
        ] === $val // LooseEqualityComparison
       )
        ->content($val);
       }
      echo H::closeTag('select');
     echo H::closeTag('div'); //6
     /* One of 'From' Currency Today converts to this of 'To' Currency */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kCurrencyFromTo
      ]);
       echo $translator->translate(
        'peppol.currency.from.to'
       );
       echo '(' . (string) H::a('xe.com', 'https://www.xe.com/') . ')';
      echo H::closeTag('label');
      $body[$kCurrencyFromTo] =
      $s->getSetting('currency_from_to') ?:
      '1.00';
      echo H::openTag('input', [
       'type' => 'text',
       'name' => $kCurrencyFromTo,
       'id' => $kCurrencyFromTo,
       'class' => 'form-select',
       'value' => $body[$kCurrencyFromTo]
      ]);

     echo H::closeTag('div'); //6
     /* One of 'To' Currency Today converts to this of 'From' Currency */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kCurrencyToFrom
      ]);
       echo $translator->translate(
        'peppol.currency.to.from'
       );
      echo H::closeTag('label');
      $body[$kCurrencyToFrom] =
      $s->getSetting('currency_to_from') ?:
      '1.00';
      echo H::openTag('input', [
       'type' => 'text',
       'name' => $kCurrencyToFrom,
       'id' => $kCurrencyToFrom,
       'class' => 'form-select',
       'value' => $body[$kCurrencyToFrom]
      ]);

     echo H::closeTag('div'); //6
     /* Auto-update the two rates above from a live rate instead of xe.com */
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('div', $checkbox); //7
       $body[$kAutoUpdateExchangeRate] =
       $s->getSetting('auto_update_exchange_rate') ?: '0';
       echo H::openTag('input', [
        'type' => 'hidden',
        'name' => $kAutoUpdateExchangeRate,
        'value' => '0'
       ]);
       echo H::openTag('input', [
        'type' => 'checkbox',
        'class' => 'form-check-input',
        'id' => 'auto_update_exchange_rate',
        'name' => $kAutoUpdateExchangeRate,
        'value' => '1',
        // LooseEqualityComparison
        'checked' => ($body[$kAutoUpdateExchangeRate] === '1') ? 'checked' : null
       ]);
       echo H::openTag('label', ['class' => 'form-check-label', 'for' => 'auto_update_exchange_rate']);
        echo $translator->translate('peppol.auto.update.exchange.rate');
        echo $s->infoIcon('auto_update_exchange_rate');
       echo H::closeTag('label');
      echo H::closeTag('div'); //7
      $currencyRateUpdatedAt = $s->getSetting('currency_rate_updated_at');
      if ($currencyRateUpdatedAt !== '') {
          echo H::openTag('small', ['class' => 'text-muted d-block mt-1']);
          echo $translator->translate(
              'peppol.currency.rate.last.updated',
              ['date' => $currencyRateUpdatedAt],
          );
          echo H::closeTag('small');
      }
     echo H::closeTag('div'); //6
     echo H::openTag('div', $colMd6); //6
      echo H::openTag('div', $formGroup); //7
       echo H::openTag('div', $checkbox); //8
        $body[
         $kIncludeDelivery
        ] = ($s->getSetting(
         'include_delivery_period'
        ) ?: '0');
        echo H::openTag('input', [
          'type' => 'hidden',
          'name' =>
          $kIncludeDelivery,
          'value' => '0'
         ]);
         echo H::openTag('input', [
          'type' => 'checkbox',
          'class' => 'form-check-input',
          'id' => 'include_delivery_period',
          'name' =>
          $kIncludeDelivery,
          'value' => '1',
          'checked' => ($body[
          $kIncludeDelivery
         ] === '1') ? 'checked' : null // LooseEqualityComparison
         ]);
         echo H::openTag('label', ['class' => 'form-check-label', 'for' => 'include_delivery_period']);
          echo H::a(
           $translator->translate('peppol.include.delivery.period'), $iP,
           ['class' => 'text-decoration-none']
          );
          echo $s->infoIcon('include_delivery_period');
         echo H::closeTag('label');
       echo H::closeTag('div'); //8
      echo H::closeTag('div'); //7
     echo H::closeTag('div'); //6
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kStandInCode
      ]);
       echo H::a(
        $translator->translate('peppol.stand.in.code'), $iP,
        ['class' => 'text-decoration-none']
       );
       echo $s->infoIcon('stand_in_code');
      echo H::closeTag('label');
      echo H::openTag('div', $inputGroup); //7
       $body[$kStandInCode] =
       $s->getSetting('stand_in_code') ?: '';
       echo H::openTag('select', [
        'name' => $kStandInCode,
        'id' => $kStandInCode,
        'class' => $inputSmFormControl
       ]);
        /**
        * @var array $value
        * @var string $value['rdf:value']
        * @var string $value['rdf:comment']
        */
        foreach ($stand_in_codes as $value) {
        echo  new Option()
         ->value($value['rdf:value'])
         ->selected(
          ($body[$kStandInCode]
          ?? '') === $value['rdf:value'] // LooseEqualityComparison
         )
         ->content(
          $value['rdf:value'] . ' ' .
          (string) $value['rdfs:comment']
         );
        }
       echo H::closeTag('select');
       echo H::openTag('span', $inputGroupText);
        echo H::openTag('a', [
         'href' =>
         'https://invoice.local/w/Peppol-stand-in-code'
        ]);
         echo  new I()->class(
          'bi bi-question-circle'
         );
        echo H::closeTag('a');
       echo H::closeTag('span');
      echo H::closeTag('div'); //7
     echo H::closeTag('div'); //6
     echo H::openTag('div', $formGroup); //6
      echo H::openTag('label', [
       'for' => $kPeppolXmlStream
      ]);
       echo $translator->translate(
        'peppol.xml.stream'
       );
       echo $s->infoIcon('peppol_xml_stream');
      echo H::closeTag('label');
      $body[$kPeppolXmlStream] =
      $s->getSetting(
       'peppol_xml_stream'
      );
      echo H::openTag('select', [
       'name' => $kPeppolXmlStream,
       'id' => $kPeppolXmlStream,
       'class' => 'form-select',
      ]);
       echo  new Option()
        ->value('0')
        ->content($translator->translate('no'));
       echo  new Option()
        ->value('1')
        ->selected(
         // LooseEqualityComparison
         $body[$kPeppolXmlStream] === '1'
        )
        ->content($translator->translate('yes'));
      echo H::closeTag('select');
     echo H::closeTag('div'); //6
    echo H::closeTag('div'); //5
   echo H::closeTag('div'); //4
  echo H::closeTag('div'); //3
 echo H::closeTag('div'); //2
echo H::closeTag('div'); //1
