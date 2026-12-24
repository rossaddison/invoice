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
            pattern: '/paymentinformation/adyenInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([APICLR::class, 'adyenInForm'])
                ->name('paymentinformation/adyenInForm'),
        new Route(
            pattern: '/paymentinformation/adyenComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([APICLR::class, 'adyenComplete'])
                ->name('paymentinformation/adyenComplete'),
        new Route(
            pattern: '/paymentinformation/goCardlessInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([GCPICLR::class, 'goCardlessInForm'])
                ->name('paymentinformation/goCardlessInForm'),
        new Route(
            pattern: '/paymentinformation/goCardlessComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([GCPICLR::class, 'goCardlessComplete'])
                ->name('paymentinformation/goCardlessComplete'),
        new Route(
            pattern: '/paymentinformation/robokassaInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RPICLR::class, 'robokassaInForm'])
                ->name('paymentinformation/robokassaInForm'),
        new Route(
            pattern: '/paymentinformation/robokassaComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RPICLR::class, 'robokassaComplete'])
                ->name('paymentinformation/robokassaComplete'),
        new Route(
            pattern: '/paymentinformation/yookassaInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([YKPICLR::class, 'yookassaInForm'])
                ->name('paymentinformation/yookassaInForm'),
        new Route(
            pattern: '/paymentinformation/yookassaComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([YKPICLR::class, 'yookassaComplete'])
                ->name('paymentinformation/yookassaComplete'),
        new Route(
            pattern: '/paymentinformation/paystackInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PSPICLR::class, 'paystackInForm'])
                ->name('paymentinformation/paystackInForm'),
        new Route(
            pattern: '/paymentinformation/paystackComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PSPICLR::class, 'paystackComplete'])
                ->name('paymentinformation/paystackComplete'),
        new Route(
            pattern: '/paymentinformation/razorpayInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RZPICLR::class, 'razorpayInForm'])
                ->name('paymentinformation/razorpayInForm'),
        new Route(
            pattern: '/paymentinformation/razorpayComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([RZPICLR::class, 'razorpayComplete'])
                ->name('paymentinformation/razorpayComplete'),
        new Route(
            pattern: '/paymentinformation/mercadoPagoInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([MERPICLR::class, 'mercadoPagoInForm'])
                ->name('paymentinformation/mercadoPagoInForm'),
        new Route(
            pattern: '/paymentinformation/mercadoPagoComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([MERPICLR::class, 'mercadoPagoComplete'])
                ->name('paymentinformation/mercadoPagoComplete'),
        new Route(
            pattern: '/paymentinformation/paypalInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PPPICLR::class, 'paypalInForm'])
                ->name('paymentinformation/paypalInForm'),
        new Route(
            pattern: '/paymentinformation/paypalComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PPPICLR::class, 'paypalComplete'])
                ->name('paymentinformation/paypalComplete'),
        new Route(
            pattern: '/paymentinformation/squareInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([SQPICLR::class, 'squareInForm'])
                ->name('paymentinformation/squareInForm'),
        new Route(
            pattern: '/paymentinformation/squareComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([SQPICLR::class, 'squareComplete'])
                ->name('paymentinformation/squareComplete'),
        new Route(
            pattern: '/paymentinformation/checkoutComInForm/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([CKPICLR::class, 'checkoutComInForm'])
                ->name('paymentinformation/checkoutComInForm'),
        new Route(
            pattern: '/paymentinformation/checkoutComComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([CKPICLR::class, 'checkoutComComplete'])
                ->name('paymentinformation/checkoutComComplete'),
        new Route(
            pattern: '/paymentinformation/trueLayerInForm/{url_key}',
            methods: [Method::GET, Method::POST],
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
            pattern: '/paymentinformation/trueLayerComplete',
            methods: [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
            ->action([TLPICLR::class, 'trueLayerComplete'])
            ->name('paymentinformation/trueLayerComplete'),
        new Route(
            pattern: '/paymentinformation/bitPayInForm/{url_key}',
            methods: [Method::GET, Method::POST],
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
        new Route(
            pattern: '/paymentinformation/bitPayComplete',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([BPPICLR::class, 'bitPayComplete'])
                ->name('paymentinformation/bitPayComplete'),
        new Route(
            pattern: '/paymentinformation/braintreeComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'braintreeComplete'])
                ->name('paymentinformation/braintreeComplete'),
        new Route(
            pattern: '/paymentinformation/mollieComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'mollieComplete'])
                ->name('paymentinformation/mollieComplete'),
        new Route(
            pattern: '/paymentinformation/openbankingOauthComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'openbankingOauthComplete'])
                ->name('paymentinformation/openbankingOauthComplete'),
        new Route(
            pattern: '/paymentinformation/openbankingTokenComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'openbankingTokenComplete'])
                ->name('paymentinformation/openbankingTokenComplete'),
        new Route(
            pattern: '/paymentinformation/stripeComplete/{url_key}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'stripeComplete'])
                ->name('paymentinformation/stripeComplete'),
        new Route(
            pattern: '/paymentinformation/wonderfulComplete/{url_key}/{ref}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'wonderfulComplete'])
                ->name('paymentinformation/wonderfulComplete'),
        new Route(
            pattern: '/paymentinformation/tinkComplete/{url_key}/{payment_request_id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'tinkComplete'])
                ->name('paymentinformation/tinkComplete'),
        new Route(
            pattern: '/paymentinformation/fetch',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'fetch'])
                ->name('paymentinformation/fetch'),
        new Route(
            pattern: '/paymentinformation/inform/{url_key}/{gateway}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::VIEW_PAYMENT))
                ->action([PICLR::class, 'inform'])
                ->name('paymentinformation/inform'),
        new Route(
            pattern: '/paymentinformation/refund/{payment_id}/{gateway}',
            methods: [Method::GET, Method::POST],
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
    new Route(
        pattern: '/paymentinformation/stripeWebhook',
        methods: [Method::POST],
    )
        ->action([PICLR::class, 'stripeWebhook'])
        ->name('paymentinformation/stripeWebhook'),

    // Not under RoutePermission::invoiceGroup(): Adyen's servers must be able
    // to POST here with no app session. Secured by HMAC signature
    // verification in the controller, not RBAC — see
    // AdyenPaymentService::verifyWebhookNotification() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/adyenWebhook',
        methods: [Method::POST],
    )
        ->action([APICLR::class, 'adyenWebhook'])
        ->name('paymentinformation/adyenWebhook'),

    // Not under RoutePermission::invoiceGroup(): GoCardless's servers must
    // be able to POST here with no app session. Secured by
    // Webhook-Signature verification in the handler, not RBAC — see
    // GoCardlessPaymentService::isValidWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/goCardlessWebhook',
        methods: [Method::POST],
    )
        ->action([GCPICLR::class, 'goCardlessWebhook'])
        ->name('paymentinformation/goCardlessWebhook'),

    // Not under RoutePermission::invoiceGroup(): Robokassa's servers must be
    // able to POST here with no app session. Secured by signature
    // verification in the controller, not RBAC — see
    // RobokassaPaymentService::verifyResultUrlCallback() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/robokassaWebhook',
        methods: [Method::POST],
    )
        ->action([RPICLR::class, 'robokassaWebhook'])
        ->name('paymentinformation/robokassaWebhook'),

    // Not under RoutePermission::invoiceGroup(): YooKassa's servers must be
    // able to POST here with no app session. Unlike every other gateway
    // webhook above, YooKassa's notifications carry no cryptographic
    // signature at all — secured here by an IP allowlist pre-filter plus a
    // mandatory authenticated GET-back confirmation before trusting the
    // notification, not RBAC. See YookassaWebhookIpVerifier's docblock and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/yookassaWebhook',
        methods: [Method::POST],
    )
        ->action([YKPICLR::class, 'yookassaWebhook'])
        ->name('paymentinformation/yookassaWebhook'),

    // Not under RoutePermission::invoiceGroup(): Mollie's servers must be
    // able to POST here with no app session. Mollie's classic per-payment
    // webhook carries no signature at all — secured here by calling back
    // GET /payments/{id} with this app's own API key and trusting only
    // that response, never the POST body itself, not RBAC. See
    // MollieWebhookHandler's docblock and App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/mollieWebhook',
        methods: [Method::POST],
    )
        ->action([MPICLR::class, 'mollieWebhook'])
        ->name('paymentinformation/mollieWebhook'),

    // Not under RoutePermission::invoiceGroup(): Paystack's servers must be
    // able to POST here with no app session. Secured by X-Paystack-Signature
    // verification in the handler, not RBAC — see
    // PaystackSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/paystackWebhook',
        methods: [Method::POST],
    )
        ->action([PSPICLR::class, 'paystackWebhook'])
        ->name('paymentinformation/paystackWebhook'),

    // Not under RoutePermission::invoiceGroup(): Razorpay's servers must be
    // able to POST here with no app session. Secured by X-Razorpay-Signature
    // verification in the handler, not RBAC — see
    // RazorpaySignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/razorpayWebhook',
        methods: [Method::POST],
    )
        ->action([RZPICLR::class, 'razorpayWebhook'])
        ->name('paymentinformation/razorpayWebhook'),

    // Not under RoutePermission::invoiceGroup(): Mercado Pago's servers
    // must be able to POST here with no app session. Secured by
    // x-signature/x-request-id HMAC verification in the handler, not RBAC —
    // see MercadoPagoSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/mercadoPagoWebhook',
        methods: [Method::POST],
    )
        ->action([MERPICLR::class, 'mercadoPagoWebhook'])
        ->name('paymentinformation/mercadoPagoWebhook'),

    // Not under RoutePermission::invoiceGroup(): PayPal's servers must be
    // able to POST here with no app session. Secured by PayPal's own
    // Verify Webhook Signature API call in the handler, not RBAC — see
    // PaypalPaymentService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/paypalWebhook',
        methods: [Method::POST],
    )
        ->action([PPPICLR::class, 'paypalWebhook'])
        ->name('paymentinformation/paypalWebhook'),

    // Not under RoutePermission::invoiceGroup(): Square's servers must be
    // able to POST here with no app session. Secured by
    // x-square-hmacsha256-signature verification in the handler, not RBAC —
    // see SquareSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/squareWebhook',
        methods: [Method::POST],
    )
        ->action([SQPICLR::class, 'squareWebhook'])
        ->name('paymentinformation/squareWebhook'),

    // Not under RoutePermission::invoiceGroup(): Checkout.com's servers
    // must be able to POST here with no app session. Secured by
    // Cko-Signature HMAC verification in the handler, not RBAC — see
    // CheckoutComSignatureService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/checkoutComWebhook',
        methods: [Method::POST],
    )
        ->action([CKPICLR::class, 'checkoutComWebhook'])
        ->name('paymentinformation/checkoutComWebhook'),

    // Not under RoutePermission::invoiceGroup(): TrueLayer's servers must
    // be able to POST here with no app session. Secured by Tl-Signature
    // JWS verification in the handler (against TrueLayer's own published
    // JWKS, not a shared secret), not RBAC — see TrueLayerWebhookHandler
    // and App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/trueLayerWebhook',
        methods: [Method::POST],
    )
        ->action([TLPICLR::class, 'trueLayerWebhook'])
        ->name('paymentinformation/trueLayerWebhook'),

    // Not under RoutePermission::invoiceGroup(): BitPay's servers must be
    // able to POST here with no app session. Secured by x-signature HMAC
    // verification in the handler, not RBAC — see
    // BitPayPaymentService::verifyWebhookSignature() and
    // App\Middleware\CsrfExemptMiddleware.
    new Route(
        pattern: '/paymentinformation/bitPayWebhook',
        methods: [Method::POST],
    )
        ->action([BPPICLR::class, 'bitPayWebhook'])
        ->name('paymentinformation/bitPayWebhook'),
];
