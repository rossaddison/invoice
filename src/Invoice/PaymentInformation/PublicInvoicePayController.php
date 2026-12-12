<?php

declare(strict_types=1);

namespace App\Invoice\PaymentInformation;

use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvAmount\InvAmount;
use App\Infrastructure\Persistence\InvItem\InvItem;
use App\Invoice\Inv\InvRepository as iR;
use App\Invoice\InvAmount\InvAmountRepository as iaR;
use App\Invoice\InvItem\InvItemRepository as iiR;
use App\Invoice\PaymentInformation\Service\StripePaymentService;
use App\Invoice\Setting\SettingRepository as sR;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Json\Json;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Translator\TranslatorInterface as Translator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Pay an invoice by Stripe from the link sent by WhatsApp or SMS, with no login. The 32-character random url_key
 * in the address is the only credential, as for Inv\Trait\UrlKey::publicUrlKey().
 *
 * It only starts the payment: the invoice is marked paid exclusively by PaymentInformationController::stripeWebhook(),
 * which is driven by a Stripe-signed event. The done page below only reads the state and never writes. Like the
 * public invoice page, the customer's name is masked and no phone or VAT id is shown, and the responses carry
 * headers that keep the key out of caches, search engines and Referer headers.
 *
 * Kept apart from PaymentInformationController, which is already at SonarQube's php:S1448 method-count ceiling.
 *
 * @api
 */
final class PublicInvoicePayController
{
    private WebViewRenderer $webViewRenderer;

    public function __construct(
        private readonly StripePaymentService $stripePaymentService,
        private readonly PaymentInformationLogoRenderer $logoRenderer,
        private readonly iR $iR,
        private readonly iaR $iaR,
        private readonly iiR $iiR,
        private readonly sR $sR,
        private readonly Translator $translator,
        private readonly WebControllerService $webService,
        WebViewRenderer $webViewRenderer,
    ) {
        $this->webViewRenderer = $webViewRenderer
            ->withControllerName('invoice/paymentinformation')
            ->withLayout('@views/layout/templates/public.php');
    }

    public function stripe(
        #[RouteArgument('url_key')]
        string $urlKey,
    ): Response {
        $invoice = '' === $urlKey ? null : $this->iR->repoUrlKeyGuestLoaded($urlKey);
        if (null === $invoice || null === $invoice->getNumber() || !$this->stripeOffered()) {
            return $this->webService->getNotFoundResponse();
        }
        $invoiceId = $invoice->reqId();
        $amount = $this->iaR->repoInvquery($invoiceId);
        if (!($amount instanceof InvAmount) || $amount->getBalance() <= 0.00 || ($amount->getTotal() ?? 0.00) <= 0.00) {
            // nothing to pay, so send them back to the invoice rather than create a payment for it
            return $this->webService->getRedirectResponse('inv/publicUrlKey', ['url_key' => $urlKey]);
        }
        return $this->payPage($invoice, $amount, $urlKey);
    }

    private function payPage(Inv $invoice, InvAmount $amount, string $urlKey): Response
    {
        $invoiceId = $invoice->reqId();
        $client = $invoice->getClient();
        if (null === $client) {
            return $this->webService->getNotFoundResponse();
        }
        $items = [];
        /** @var InvItem $item */
        foreach ($this->iiR->repoInvquery($invoiceId) as $item) {
            $items[] = (string) $item->reqId() . ' ' . ($item->getName() ?? '');
        }
        $currency = $this->sR->getSetting('currency_code');
        $clientSecret = $this->stripePaymentService->createPaymentIntent([
            'id' => $invoiceId,
            'balance' => $amount->getBalance(),
            'customer_id' => $invoice->reqClientId(),
            'currency' => '' !== $currency ? strtolower($currency) : 'gbp',
            'customer_email' => $client->getClientEmail(),
            'number' => $invoice->getNumber(),
            'url_key' => $urlKey,
        ]);
        $view = $this->webViewRenderer->render('payment_information_stripe_pci', [
            'alert' => '',
            'return_route' => 'inv/publicStripeDone',
            'maskPersonalData' => true,
            'balance' => $amount->getBalance(),
            'client_on_invoice' => $client,
            'pci_client_publishable_key' => $this->stripePaymentService->getPublishableKey(),
            'json_encoded_items' => Json::encode($items),
            'client_secret' => $clientSecret,
            'disable_form' => false,
            'client_chosen_gateway' => 'Stripe',
            'invoice' => $invoice,
            'inv_url_key' => $urlKey,
            'is_overdue' => $invoice->getDateDue() < new \DateTimeImmutable('now'),
            'partial_client_address' => $this->webViewRenderer->renderPartialAsString(
                '//invoice/client/partial_client_address',
                ['client' => $client],
            ),
            'payment_method' => 'None',
            'total' => $amount->getTotal(),
            'companyLogo' => $this->logoRenderer->companyLogo(),
            'stripeLogo' => $this->logoRenderer->stripeLogo(),
            'stripe_mode' => $this->stripePaymentService->secretKeyMode(),
            'title' => $this->translator->translate('pay.now'),
        ]);
        return self::private($view);
    }

    /**
     * Where Stripe returns the customer after they pay or cancel. Read-only: it reports the invoice's state as the
     * webhook last left it, and offers the way back to the invoice.
     */
    public function stripeDone(
        Request $request,
        #[RouteArgument('url_key')]
        string $urlKey,
    ): Response {
        $invoice = '' === $urlKey ? null : $this->iR->repoUrlKeyGuestLoaded($urlKey);
        if (null === $invoice) {
            return $this->webService->getNotFoundResponse();
        }
        $amount = $this->iaR->repoInvquery($invoice->reqId());
        $isPaid = $amount instanceof InvAmount && 0.00 === $amount->getBalance();
        $heading = PaymentInformationQueryHelper::stripeCompleteHeading(
            $this->translator,
            $isPaid,
            $invoice->getNumber() ?? 'unknown',
            (string) ($request->getQueryParams()['redirect_status'] ?? ''),
        );
        $view = $this->webViewRenderer->render('public_payment_done', [
            'heading' => $heading,
            'inv_url_key' => $urlKey,
        ]);
        return self::private($view);
    }

    private function stripeOffered(): bool
    {
        return '1' === $this->sR->getSetting('enable_online_payments')
            && '1' === $this->sR->getSetting('gateway_stripe_enabled')
            && $this->stripePaymentService->isConfigured();
    }

    private static function private(Response $response): Response
    {
        return $response
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow')
            ->withHeader('Referrer-Policy', 'no-referrer');
    }
}
