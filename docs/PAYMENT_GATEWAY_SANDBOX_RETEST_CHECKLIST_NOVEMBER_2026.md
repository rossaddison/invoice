# Payment Gateway Sandbox Retest Checklist — November 2026

## Why

The gateways were last tested live in **August 2026**. Since then the dependencies moved a lot: Symfony 8.2,
Cycle ORM 2.19, `yiisoft/data` 2.0.1, `yiisoft/html` 4.3.0, `phptg/bot-api` 0.24, and the Node tooling. The unit
tests mock every gateway, so they cannot show that a real payment still works. This list is what to run, in what
order, and what counts as a pass.

Use **sandbox/test credentials only**, never live. Use virtual data only (customer `Virtual Test`, an email on
`example.test`). Record each result in the table at the end and in `resources/gateway-status/gateways.json`
(`live_tested_at`).

## What is already automated, and what it does not prove

`php yii gateway-status/check-sandboxes` (the weekly `gateway-status` workflow) pings each sandbox with a read-only
call (balance, payment methods, creditors, locations, merchant account). It last passed on 2026-10-26 for Stripe,
Braintree, Mollie, Adyen, GoCardless and Square. That proves the **credential and the SDK can reach the sandbox**.
It does not prove the checkout page, the return or webhook handling, the `Payment` record, or the refund. Those are
what this checklist covers.

Gateways with no automated check: PayPal, TrueLayer, BitPay, Checkout.com, Mercado Pago, Paystack, Razorpay,
Robokassa, Yookassa. Four of them (Robokassa, Yookassa, Paystack, Razorpay) have never been tested at all.

## Before you start

- [ ] Pull and restart the site; run `composer install` on live. Take a database backup first.
- [ ] Sign-in, the invoice list and its pagination, and a client edit/save all work (the updated packages touch all three).
- [ ] **Settings → Online Payment**: each gateway you test is switched on, and has its sandbox keys. Each section title has a
      "Get credentials" link to the provider's dashboard.
- [ ] Make a fresh invoice of a small amount (for example 1.25) for a virtual client. Send it so it has a **URL key**.
- [ ] Open the invoice from the client's side (the guest link or the client's own login), choose **Pay online**.
- [ ] Keep the browser console open: several past failures showed only there (Adyen's `askDonation` error was one).

## The same steps for every gateway

For each gateway below, do all of these and tick them off:

1. **Form loads.** The gateway's own widget or redirect page appears, with no console error and no blocked content
   (CSP errors show in the console).
2. **Pay with the provider's test card or test account** (take the number from the provider's own test-data page).
3. **Return.** You land back on the app's "complete" page and see a success message, not a raw error.
4. **Payment record.** A `Payment` row exists for the invoice: right amount, the right payment method and channel, the
   provider's reference in the note. The invoice balance drops and its status moves (paid, or partly paid).
5. **No duplicate.** Reload the complete page, and where there is a webhook let it fire twice. There must still be one
   `Payment`.
6. **Failure.** Pay with a declining test card (or cancel on the provider's page). The invoice is unchanged, and the
   message is a clear one.
7. **Refund** (where the gateway supports it): **Payments → refund**, full amount. The provider shows the refund, and the
   `Payment` note records the refund reference.
8. **Log.** Nothing new in `runtime/logs` for the run except what you caused.

## Gateway by gateway

Order: the ones with automated checks and past live tests first, then the rest.

### 1. Stripe (`stripe/stripe-php` 22.1)
- [ ] Steps 1–8, using the Payment Element (card, and a redirect method if one is switched on).
- [ ] **Webhook** (`paymentinformation/stripeWebhook`): the signature is verified and `charge.refunded` /
      `refund.created` return `200`. A bad signature is refused.
- [ ] Amazon Pay and Klarna through Stripe are only a dashboard switch; check them only if they are turned on.

### 2. Braintree (`braintree/braintree_php` 6.40)
- [ ] Steps 1–7. **Sandbox gotcha:** a sandbox transaction stays `submitted_for_settlement` and refuses a refund until it
      settles. Settle it with `Gateway::testing()->settle($id)` on the app's own configured gateway, **not** the SDK's
      global `Braintree\Test\Transaction::settle()` (that one tries to reach `localhost:443`).

### 3. Mollie (`mollie/mollie-api-php` 4.x)
- [ ] Steps 1–7. Redirect flow, no webhook. A refund can show `pending` for a while in the sandbox; that is normal.

### 4. Adyen (`adyen/php-api-library` 30.1, Web SDK 6.41)
- [ ] Drop-in loads (the `askDonation` console error must not return) and pays.
- [ ] Steps 3–7. **Webhook** (`paymentinformation/adyenWebhook`): the HMAC check passes for a real notification and fails
      for an altered one. Without a public webhook address, verify the payment and refund the way the July refund
      document describes.

### 5. GoCardless (`gocardless/gocardless-pro` 8.x)
- [ ] Steps 1–4 (a direct debit confirms later, so the `Payment` may only appear once GoCardless reports it). Check what
      the page tells the customer meanwhile.

### 6. Square
- [ ] Steps 1–7 with a Square sandbox seller and its sandbox card.

### 7. PayPal (tested live 9 Aug)
- [ ] Steps 1–7 with a sandbox personal account. Check the capture, not only the approval.

### 8. TrueLayer (`truelayer/client` 3.3, tested 17 Aug)
- [ ] Steps 1–4 and 6 with the sandbox bank. Check the payment status after the redirect back.

### 9. BitPay (`rossaddison/bitpay-client`, tested 5 Sept)
- [ ] Steps 1–4 and 6 on the BitPay test environment. This package is `dev-master` from your own repository, so check
      that the version in `composer.lock` is the one you expect.

### 10. Checkout.com (`checkout/checkout-sdk-php` 5.4)
- [ ] Steps 1–7. No automated check and no recorded live test.

### 11. Mercado Pago
- [ ] Steps 1–4 and 6. Never tested live; the automated check is wired but has no recorded result.

### 12. Never tested: Paystack, Razorpay, Robokassa, Yookassa
- [ ] First live pass for each: steps 1–4 and 6. Expect to find things. Do them last, one at a time, and write down
      anything that fails before fixing it.

## Things the updates make worth watching

- A **redirect or return URL** built wrongly: Symfony Routing/HttpKernel changed in 8.2, and every gateway depends on the
  "complete" URL it is given. Check the host and scheme in the return URL on the provider's side.
- **Translated messages** on the payment pages: the sweep added 270 keys; check that the success and failure texts read
  correctly in the language you test in, and show no `%s`.
- **Telegram**: if Telegram is switched on, a paid invoice message uses `phptg/bot-api` 0.24. `getMe()` now returns
  `BotFullInfo`; check the profile "link Telegram" and the test message too.

## Result table

Copy this into the notes and fill it in.

| Gateway | Date | Form | Pay | Return | Payment record | No duplicate | Failure | Refund | Notes |
|---|---|---|---|---|---|---|---|---|---|
| Stripe | | | | | | | | | |
| Braintree | | | | | | | | | |
| Mollie | | | | | | | | | |
| Adyen | | | | | | | | | |
| GoCardless | | | | | | | | | |
| Square | | | | | | | | | |
| PayPal | | | | | | | | | |
| TrueLayer | | | | | | | | | |
| BitPay | | | | | | | | | |
| Checkout.com | | | | | | | | | |
| Mercado Pago | | | | | | | | | |
| Paystack | | | | | | | | | |
| Razorpay | | | | | | | | | |
| Robokassa | | | | | | | | | |
| Yookassa | | | | | | | | | |

## Related

`docs/PAYMENT_GATEWAY_LIVE_TESTING_JULY_2026.md`, `docs/PAYMENT_GATEWAY_REFUND_LIVE_TESTING_JULY_2026.md`,
`docs/GATEWAY_STATUS_PAGE_AUGUST_2026.md`, `docs/GATEWAY_CREDENTIAL_URLS_AUGUST_2026.md`,
`docs/PAYMENT_GATEWAY_SDK_AUDIT_AUGUST_2026.md`.
