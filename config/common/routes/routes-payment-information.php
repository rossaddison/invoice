<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\PaymentInformation\AdyenPaymentController as APICLR;
use App\Invoice\PaymentInformation\BitPayPaymentController as BPPICLR;
use App\Invoice\PaymentInformation\CheckoutComPaymentController as CKPICLR;
use App\Invoice\PaymentInformation\GoCardlessPaymentController as GCPICLR;
use App\Invoice\PaymentInformation\MercadoPagoPaymentController as MERPICLR;
use App\Invoice\PaymentInformation\MolliePaymentController as MPICLR;
use App\Invoice\PaymentInformation\PaymentInformationController as PICLR;
use App\Invoice\PaymentInformation\PaymentRefundController as PRCLR;
use App\Invoice\PaymentInformation\PaypalPaymentController as PPPICLR;
use App\Invoice\PaymentInformation\PaystackPaymentController as PSPICLR;
use App\Invoice\PaymentInformation\RazorpayPaymentController as RZPICLR;
use App\Invoice\PaymentInformation\RobokassaPaymentController as RPICLR;
use App\Invoice\PaymentInformation\SquarePaymentController as SQPICLR;
use App\Invoice\PaymentInformation\TrueLayerPaymentController as TLPICLR;
use App\Invoice\PaymentInformation\YookassaPaymentController as YKPICLR;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route(
            '/paymentinformation/adyenInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([APICLR::class, 'adyenInForm'])
                ->name('paymentinformation/adyenInForm'),
        new Route(
            '/paymentinformation/adyenComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([APICLR::class, 'adyenComplete'])
                ->name('paymentinformation/adyenComplete'),
        new Route(
            '/paymentinformation/goCardlessInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([GCPICLR::class, 'goCardlessInForm'])
                ->name('paymentinformation/goCardlessInForm'),
        new Route(
            '/paymentinformation/goCardlessComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([GCPICLR::class, 'goCardlessComplete'])
                ->name('paymentinformation/goCardlessComplete'),
        new Route(
            '/paymentinformation/robokassaInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RPICLR::class, 'robokassaInForm'])
                ->name('paymentinformation/robokassaInForm'),
        new Route(
            '/paymentinformation/robokassaComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RPICLR::class, 'robokassaComplete'])
                ->name('paymentinformation/robokassaComplete'),
        new Route(
            '/paymentinformation/yookassaInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([YKPICLR::class, 'yookassaInForm'])
                ->name('paymentinformation/yookassaInForm'),
        new Route(
            '/paymentinformation/yookassaComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([YKPICLR::class, 'yookassaComplete'])
                ->name('paymentinformation/yookassaComplete'),
        new Route(
            '/paymentinformation/paystackInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PSPICLR::class, 'paystackInForm'])
                ->name('paymentinformation/paystackInForm'),
        new Route(
            '/paymentinformation/paystackComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PSPICLR::class, 'paystackComplete'])
                ->name('paymentinformation/paystackComplete'),
        new Route(
            '/paymentinformation/razorpayInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RZPICLR::class, 'razorpayInForm'])
                ->name('paymentinformation/razorpayInForm'),
        new Route(
            '/paymentinformation/razorpayComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RZPICLR::class, 'razorpayComplete'])
                ->name('paymentinformation/razorpayComplete'),
        new Route(
            '/paymentinformation/mercadoPagoInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([MERPICLR::class, 'mercadoPagoInForm'])
                ->name('paymentinformation/mercadoPagoInForm'),
        new Route(
            '/paymentinformation/mercadoPagoComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([MERPICLR::class, 'mercadoPagoComplete'])
                ->name('paymentinformation/mercadoPagoComplete'),
        new Route(
            '/paymentinformation/paypalInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PPPICLR::class, 'paypalInForm'])
                ->name('paymentinformation/paypalInForm'),
        new Route(
            '/paymentinformation/paypalComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PPPICLR::class, 'paypalComplete'])
                ->name('paymentinformation/paypalComplete'),
        new Route(
            '/paymentinformation/squareInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([SQPICLR::class, 'squareInForm'])
                ->name('paymentinformation/squareInForm'),
        new Route(
            '/paymentinformation/squareComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([SQPICLR::class, 'squareComplete'])
                ->name('paymentinformation/squareComplete'),
        new Route(
            '/paymentinformation/checkoutComInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([CKPICLR::class, 'checkoutComInForm'])
                ->name('paymentinformation/checkoutComInForm'),
        new Route(
            '/paymentinformation/checkoutComComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([CKPICLR::class, 'checkoutComComplete'])
                ->name('paymentinformation/checkoutComComplete'),
        new Route(
            '/paymentinformation/trueLayerInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([TLPICLR::class, 'trueLayerInForm'])
                ->name('paymentinformation/trueLayerInForm'),

        // No {url_key} here, unlike every other gateway's own Complete()
        // route — TrueLayer requires the return_uri to exactly match a
        // Redirect URI pre-registered in Console, so it must be a fixed
        // URL; the invoice is resolved from the payment_id query
        // parameter TrueLayer appends automatically instead. See
        // TrueLayerPaymentController's own class docblock.
        new Route(
            '/paymentinformation/trueLayerComplete',
            [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
            ->action([TLPICLR::class, 'trueLayerComplete'])
            ->name('paymentinformation/trueLayerComplete'),
        new Route(
            '/paymentinformation/bitPayInForm/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([BPPICLR::class, 'bitPayInForm'])
                ->name('paymentinformation/bitPayInForm'),
        // No {url_key} here, unlike every other gateway's own Complete()
        // route and unlike bitPayInForm's own route above — BitPay's
        // redirect-URL allow-list (Dashboard > Settings > URL Redirect
        // Allow List) requires an exact, fixed URL registered in advance;
        // confirmed live 2026-09-05 that a per-invoice path segment was
        // rejected ("invalid redirectURL: url not whitelisted") and a
        // trailing wildcard was rejected outright too (silently reverted
        // to the same generic "Account not setup completely yet." shown
        // for an empty allow-list, suggesting the allow-list doesn't
        // recognise wildcard syntax at all). Same fundamental constraint
        // as TrueLayer's own fixed return_uri elsewhere in this file, for
        // an unrelated underlying reason. The invoice itself is resolved
        // from the ?url_key= query string BitPayPaymentController appends
        // when building this URL — see its own docblock.
        new Route('/paymentinformation/bitPayComplete', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([BPPICLR::class, 'bitPayComplete'])
                ->name('paymentinformation/bitPayComplete'),
        new Route(
            '/paymentinformation/braintreeComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'braintreeComplete'])
                ->name('paymentinformation/braintreeComplete'),
        new Route(
            '/paymentinformation/mollieComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'mollieComplete'])
                ->name('paymentinformation/mollieComplete'),
        new Route(
            '/paymentinformation/openbankingOauthComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'openbankingOauthComplete'])
                ->name('paymentinformation/openbankingOauthComplete'),
        new Route(
            '/paymentinformation/openbankingTokenComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'openbankingTokenComplete'])
                ->name('paymentinformation/openbankingTokenComplete'),
        new Route(
            '/paymentinformation/stripeComplete/{url_key}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'stripeComplete'])
                ->name('paymentinformation/stripeComplete'),
        new Route(
            '/paymentinformation/wonderfulComplete/{url_key}/{ref}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'wonderfulComplete'])
                ->name('paymentinformation/wonderfulComplete'),
        new Route(
            '/paymentinformation/tinkComplete/{url_key}/{payment_request_id}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'tinkComplete'])
                ->name('paymentinformation/tinkComplete'),
        new Route('/paymentinformation/fetch', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'fetch'])
                ->name('paymentinformation/fetch'),
        new Route(
            '/paymentinformation/inform/{url_key}/{gateway}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'inform'])
                ->name('paymentinformation/inform'),
        new Route(
            '/paymentinformation/refund/{payment_id}/{gateway}',
            [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_PAYMENT))
                ->action([PRCLR::class, 'refund'])
                ->name('paymentinformation/refund'),
    ), // invoice

    // Not under RoutePermission::invoiceGroup(): Stripe's servers must be able
    // to POST here with no app session. Secured by Stripe-Signature
    // verification in the controller, not RBAC — see
    // StripePaymentService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware (this path is also exempt from the
    // global CSRF check, which would otherwise reject every such call before
    // it reaches the controller).
    new Route('/paymentinformation/stripeWebhook', [Method::POST])
        ->action([PICLR::class, 'stripeWebhook'])
        ->name('paymentinformation/stripeWebhook'),

    // Not under RoutePermission::invoiceGroup(): Adyen's servers must be able
    // to POST here with no app session. Secured by HMAC signature
    // verification in the controller, not RBAC — see
    // AdyenPaymentService::verifyWebhookNotification() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/adyenWebhook', [Method::POST])
        ->action([APICLR::class, 'adyenWebhook'])
        ->name('paymentinformation/adyenWebhook'),

    // Not under RoutePermission::invoiceGroup(): GoCardless's servers must
    // be able to POST here with no app session. Secured by
    // Webhook-Signature verification in the handler, not RBAC — see
    // GoCardlessPaymentService::isValidWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/goCardlessWebhook', [Method::POST])
        ->action([GCPICLR::class, 'goCardlessWebhook'])
        ->name('paymentinformation/goCardlessWebhook'),

    // Not under RoutePermission::invoiceGroup(): Robokassa's servers must be
    // able to POST here with no app session. Secured by signature
    // verification in the controller, not RBAC — see
    // RobokassaPaymentService::verifyResultUrlCallback() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/robokassaWebhook', [Method::POST])
        ->action([RPICLR::class, 'robokassaWebhook'])
        ->name('paymentinformation/robokassaWebhook'),

    // Not under RoutePermission::invoiceGroup(): YooKassa's servers must be
    // able to POST here with no app session. Unlike every other gateway
    // webhook above, YooKassa's notifications carry no cryptographic
    // signature at all — secured here by an IP allowlist pre-filter plus a
    // mandatory authenticated GET-back confirmation before trusting the
    // notification, not RBAC. See YookassaWebhookIpVerifier's docblock and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/yookassaWebhook', [Method::POST])
        ->action([YKPICLR::class, 'yookassaWebhook'])
        ->name('paymentinformation/yookassaWebhook'),

    // Not under RoutePermission::invoiceGroup(): Mollie's servers must be
    // able to POST here with no app session. Mollie's classic per-payment
    // webhook carries no signature at all — secured here by calling back
    // GET /payments/{id} with this app's own API key and trusting only
    // that response, never the POST body itself, not RBAC. See
    // MollieWebhookHandler's docblock and App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/mollieWebhook', [Method::POST])
        ->action([MPICLR::class, 'mollieWebhook'])
        ->name('paymentinformation/mollieWebhook'),

    // Not under RoutePermission::invoiceGroup(): Paystack's servers must be
    // able to POST here with no app session. Secured by X-Paystack-Signature
    // verification in the handler, not RBAC — see
    // PaystackSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/paystackWebhook', [Method::POST])
        ->action([PSPICLR::class, 'paystackWebhook'])
        ->name('paymentinformation/paystackWebhook'),

    // Not under RoutePermission::invoiceGroup(): Razorpay's servers must be
    // able to POST here with no app session. Secured by X-Razorpay-Signature
    // verification in the handler, not RBAC — see
    // RazorpaySignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/razorpayWebhook', [Method::POST])
        ->action([RZPICLR::class, 'razorpayWebhook'])
        ->name('paymentinformation/razorpayWebhook'),

    // Not under RoutePermission::invoiceGroup(): Mercado Pago's servers
    // must be able to POST here with no app session. Secured by
    // x-signature/x-request-id HMAC verification in the handler, not RBAC —
    // see MercadoPagoSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/mercadoPagoWebhook', [Method::POST])
        ->action([MERPICLR::class, 'mercadoPagoWebhook'])
        ->name('paymentinformation/mercadoPagoWebhook'),

    // Not under RoutePermission::invoiceGroup(): PayPal's servers must be
    // able to POST here with no app session. Secured by PayPal's own
    // Verify Webhook Signature API call in the handler, not RBAC — see
    // PaypalPaymentService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/paypalWebhook', [Method::POST])
        ->action([PPPICLR::class, 'paypalWebhook'])
        ->name('paymentinformation/paypalWebhook'),

    // Not under RoutePermission::invoiceGroup(): Square's servers must be
    // able to POST here with no app session. Secured by
    // x-square-hmacsha256-signature verification in the handler, not RBAC —
    // see SquareSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/squareWebhook', [Method::POST])
        ->action([SQPICLR::class, 'squareWebhook'])
        ->name('paymentinformation/squareWebhook'),

    // Not under RoutePermission::invoiceGroup(): Checkout.com's servers
    // must be able to POST here with no app session. Secured by
    // Cko-Signature HMAC verification in the handler, not RBAC — see
    // CheckoutComSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/checkoutComWebhook', [Method::POST])
        ->action([CKPICLR::class, 'checkoutComWebhook'])
        ->name('paymentinformation/checkoutComWebhook'),

    // Not under RoutePermission::invoiceGroup(): TrueLayer's servers must
    // be able to POST here with no app session. Secured by Tl-Signature
    // JWS verification in the handler (against TrueLayer's own published
    // JWKS, not a shared secret), not RBAC — see TrueLayerWebhookHandler
    // and App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/trueLayerWebhook', [Method::POST])
        ->action([TLPICLR::class, 'trueLayerWebhook'])
        ->name('paymentinformation/trueLayerWebhook'),

    // Not under RoutePermission::invoiceGroup(): BitPay's servers must be
    // able to POST here with no app session. Secured by x-signature HMAC
    // verification in the handler, not RBAC — see
    // BitPayPaymentService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route('/paymentinformation/bitPayWebhook', [Method::POST])
        ->action([BPPICLR::class, 'bitPayWebhook'])
        ->name('paymentinformation/bitPayWebhook'),
];
