<?php

declare(strict_types=1);

use App\Invoice\Asset\pciAsset\StripeVersionTenAsset;
use App\Invoice\PaymentInformation\Service\StripeKeyMode;
use Yiisoft\Html\Html as H;

/**
 * Related logic: see PaymentInformationController function stripeInForm
 * @var App\Infrastructure\Persistence\Client\Client $client_on_invoice
 * @var App\Infrastructure\Persistence\Inv\Inv $invoice
 * @var Yiisoft\Assets\AssetManager $assetManager
 *
 * Related logic: see config\common\params 'yiisoft/view'
 *  => ['parameters' => ['clientHelper' => Reference::to(ClientHelper::class)]]
 * @var App\Invoice\Helpers\ClientHelper $clientHelper
 *
 * Related logic: see config\common\params 'yiisoft/view'
 *  => ['parameters' => ['dateHelper' => Reference::to(DateHelper::class)]]
 * @var App\Invoice\Helpers\DateHelper $dateHelper
 *
 * Related logic: see config\common\params 'yiisoft/view'
 *  => ['parameters' => ['numberHelper' => Reference::to(NumberHelper::class)]]
 * @var App\Invoice\Helpers\NumberHelper $numberHelper
 *
 * Related logic: see config\common\params 'yiisoft/view'
 *  => ['parameters' => ['s' => Reference::to(SettingRepository::class)]]
 * @var App\Invoice\Setting\SettingRepository $s
 *
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var bool $disable_form
 * @var bool $is_overdue
 * @var float $balance
 * @var float $total
 * @var string $alert
 * @var string $client_secret
 * @var string $companyLogo
 * @var string $json_encoded_items
 * @var string $inv_url_key
 * @var string $return_route route Stripe returns the customer to
 * @var bool $maskPersonalData true on the page opened from a sent invoice link, which has no login
 * @var string $partial_client_address
 * @var string $payment_method
 * @var string $pci_client_publishable_key
 * @var string $stripeLogo
 * @var string $title
 * @var StripeKeyMode $stripe_mode
 */

$assetManager->register(StripeVersionTenAsset::class);

if ($disable_form === false) {
    echo H::openTag('div', ['class' => 'container py-5 h-100']);
     echo H::openTag('div',
        ['class' => 'row d-flex justify-content-center align-items-center h-100']);
      echo H::openTag('div', ['class' => 'col-12 col-md-8 col-lg-6 col-xl-8']);
       echo H::openTag('div',
               ['class' => 'card border border-dark shadow-2-strong rounded-3']);
        echo H::openTag('div', ['class' => 'card-header bg-dark text-white']);
         echo H::openTag('h2', ['class' => 'fw-normal h3 text-center']);
          echo H::openTag('div', ['class' => 'row gy-4']);
           echo H::openTag('div', ['class' => 'col-4']);
            echo H::tag('br');
            echo $companyLogo;
           echo H::closeTag('div');
           echo H::openTag('div', ['class' => 'col-8']);
            echo $translator->translate('online.payment.for.invoice') . ' # ';
            echo H::encode($invoice->getNumber() ?? '') . ' => '
             . H::encode($maskPersonalData
                 ? $clientHelper->formatClientMasked($invoice->getClient())
                 : $clientHelper->formatClient($invoice->getClient())) . ' '
             . $numberHelper->formatCurrency($balance);
           echo H::closeTag('div');
          echo H::closeTag('div');
         echo H::closeTag('h2');
         // the PDF routes need a login: not offered on the page opened from an invoice link
         if (!$maskPersonalData) {
         echo H::openTag('a', [
             'href' => $urlGenerator->generate('inv/pdfDownloadIncludeCf',
                     ['url_key' => $inv_url_key]),
             'class' => 'btn btn-sm btn-primary fw-normal h3 text-center text-decoration-none',
         ]);
          echo H::openTag('i', ['class' => 'bi bi-file-pdf']);
          echo H::closeTag('i');
          echo ' ' . $translator->translate('download.pdf')
                  . '=>' . $translator->translate('yes')
                  . ' ' . $translator->translate('custom.fields');
         echo H::closeTag('a');
         echo H::openTag('a', [
             'href' => $urlGenerator->generate('inv/pdfDownloadExcludeCf',
                     ['url_key' => $inv_url_key]),
             'class' => 'btn btn-sm btn-danger fw-normal h3 text-center text-decoration-none',
         ]);
          echo H::openTag('i', ['class' => 'bi bi-file-pdf']);
          echo H::closeTag('i');
          echo ' ' . $translator->translate('download.pdf')
                  . '=>' . $translator->translate('no')
                  . ' ' . $translator->translate('custom.fields');
         echo H::closeTag('a');
         }
        echo H::closeTag('div');
        echo H::tag('br');
        echo H::tag('Div', H::tag('H4', $title));
        // Stripe's mode is the key prefix, so say which one is in use.
        echo H::tag('div', H::tag('span', $stripe_mode->label(), [
            'class' => 'badge fs-6 '
                . ($stripe_mode === StripeKeyMode::Live ? 'text-bg-danger' : 'text-bg-warning'),
        ]), ['class' => 'text-center']);
        echo H::openTag('div', ['class' => 'text-center']);
         echo $stripeLogo;
        echo H::closeTag('div');
        echo H::tag('br');
        echo H::openTag('div', ['class' => 'card-body p-5 text-center']);
         echo H::openTag('form', ['method' => 'post',
             'enctype' => 'multipart/form-data', 'id' => 'payment-form']);
          echo $alert;
          // Stripe injects the payment element here
          echo H::tag('Div', '', ['id' => 'payment-element']);
          // Stripe payment message
          echo H::tag('Div', '', ['id' => 'payment-message', 'class' => 'hidden']);
          echo H::openTag('button', [
              'type' => 'submit',
              'id' => 'submit',
              'class' => 'btn btn-lg btn-success bi bi-credit-card'
          ]);
           echo H::openTag('div', ['class' => 'spinner hidden', 'id' => 'spinner']);
           echo H::closeTag('div');
           echo H::openTag('span', ['id' => 'button-text']);
            echo ' ' . $translator->translate('pay.now')
                    . ': ' . $numberHelper->formatCurrency($balance);
           echo H::closeTag('span');
          echo H::closeTag('button');
          echo H::encode($maskPersonalData
              ? $clientHelper->formatClientMasked($client_on_invoice)
              : $clientHelper->formatClient($client_on_invoice));
          echo $partial_client_address;
          echo H::tag('br');
          echo H::openTag('div', ['class' => 'table-responsive']);
           echo H::openTag('table',
                   ['class' => 'table table-bordered table-condensed m-0']);
            echo H::openTag('tbody');
             echo H::openTag('tr');
              echo H::openTag('th', ['scope' => 'col']);
                echo $translator->translate('item');
              echo H::closeTag('th');
              echo H::openTag('th', ['scope' => 'col']);
                echo $translator->translate('value');
              echo H::closeTag('th');
             echo H::closeTag('tr');
             echo H::openTag('tr');
              echo H::openTag('td');
               echo $translator->translate('date');
              echo H::closeTag('td');
              echo H::openTag('td', ['class' => 'text-end']);
               echo H::encode($invoice->getDateCreated()->format('Y-m-d'));
              echo H::closeTag('td');
             echo H::closeTag('tr');
             echo H::openTag('tr', ['class' => ($is_overdue ? 'overdue' : '')]);
              echo H::openTag('td');
               echo $translator->translate('due.date');
              echo H::closeTag('td');
              echo H::openTag('td', ['class' => 'text-end']);
               echo H::encode($invoice->getDateDue()->format('Y-m-d'));
              echo H::closeTag('td');
             echo H::closeTag('tr');
             echo H::openTag('tr', ['class' => ($is_overdue ? 'overdue' : '')]);
              echo H::openTag('td');
               echo $translator->translate('total');
              echo H::closeTag('td');
              echo H::openTag('td', ['class' => 'text-end']);
               echo H::encode($numberHelper->formatCurrency($total));
              echo H::closeTag('td');
             echo H::closeTag('tr');
             echo H::openTag('tr', ['class' => ($is_overdue ? 'overdue' : '')]);
              echo H::openTag('td');
               echo $translator->translate('balance');
              echo H::closeTag('td');
              echo H::openTag('td', ['class' => 'text-end']);
               echo H::encode($numberHelper->formatCurrency($balance));
              echo H::closeTag('td');
             echo H::closeTag('tr');
             echo H::openTag('tr');
              echo H::openTag('td');
               echo $translator->translate('payment.method') . ': ';
              echo H::closeTag('td');
              echo H::openTag('td', ['class' => 'text-end']);
               echo 'Card / Direct Debit - Customer Ready for Payment';
              echo H::closeTag('td');
             echo H::closeTag('tr');
            echo H::closeTag('tbody');
           echo H::closeTag('table');
          echo H::closeTag('div');
          if (!empty($invoice->getTerms())) {
              echo H::openTag('div', ['class' => 'col-12 text-muted']);
               echo H::tag('br');
               echo H::openTag('h4');
                echo $translator->translate('terms');
               echo H::closeTag('h4');
               $paymentTermArray = $s->getPaymentTermArray($translator);
               echo H::openTag('div');
                echo nl2br(H::encode($paymentTermArray[$invoice->getTerms()] ?? ''));
               echo H::closeTag('div');
              echo H::closeTag('div');
          }
         echo H::closeTag('form');
        echo H::closeTag('div');
       echo H::closeTag('div');
      echo H::closeTag('div');
     echo H::closeTag('div');
    echo H::closeTag('div');
}
// Supply server-side values to the TypeScript payment-stripe module via
// data-* attributes. The IIFE bundle (invoice-typescript-iife.js) reads these
// on DOMContentLoaded and initialises Stripe Elements — no inline JS required.
echo H::tag('div', '', [
    'id'                   => 'stripe-payment-config',
    'data-publishable-key' => $pci_client_publishable_key,
    'data-client-secret'   => $client_secret,
    'data-return-url'      => $urlGenerator->generateAbsolute(
        $return_route,
        ['url_key' => $inv_url_key],
    ),
    'class' => 'd-none',
]);
