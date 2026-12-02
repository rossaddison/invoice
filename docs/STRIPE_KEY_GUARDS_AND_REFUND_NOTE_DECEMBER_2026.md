# Stripe: Guards Against a Live Key, and a Note When a Payment Is Refunded (December 2026)

## What happened

On 29 November 2026 the Stripe sandbox retest was run with `sk_live` keys saved by mistake. Stripe has **no sandbox host
and no sandbox checkbox**: the key's prefix (`sk_test_` or `sk_live_`) alone decides whether a payment is a test or takes
real money, which is why the other gateways have a sandbox setting and Stripe does not. A real payment was taken against
an invoice; it was refunded from the Stripe dashboard and the test keys were put back. Three changes now make a repeat
hard.

## 1. The pay page shows the mode and refuses a mixed pair

`StripeKeyMode` reads the mode from a key's prefix (secret `sk_`, publishable `pk_`, restricted `rk_`). The Stripe pay
page shows a **TEST MODE** or **LIVE MODE** badge (yellow for test, red for live). `StripePaymentService::isConfigured()`
now returns false, and logs an error, when the secret key's mode is unknown or differs from the publishable key's, so a
mixed pair cannot take a payment.

## 2. Settings refuse a wrong or mixed key when it is saved

The Settings form posts every setting on each save, and an empty password field means "leave unchanged". So
`StripeKeySettingsGuard` judges only the Stripe keys that **changed**, against the key that stays in force beside them.
A changed key is not saved when:

- the Secret Key is not `sk_test_`, `sk_live_` or a restricted `rk_test_` / `rk_live_` key;
- the Publishable Key is not `pk_test_` or `pk_live_` (this catches a secret key pasted into the publishable field and
  the reverse);
- the secret and publishable keys that would be in force are for different modes.

A red message says which. Every other setting on the form is still saved. A matching **live** pair is accepted, because
production needs it, but a yellow warning says that Stripe payments now take real money. A live key re-submitted
unchanged does not warn again. The messages are translation keys (`stripe.key.*`, `stripe.keys.mode.mismatch`), in the
English messages only.

## 3. A refund made in the Stripe dashboard leaves a note on the payment

The webhook used to ignore refunds. `StripeRefundNoteService` now handles `refund.created` (the object is the refund)
and `charge.refunded` (the object is the charge) and adds a line to the **Payment's note**, "Refunded via Stripe.
Provider reference: re_…", using the same text as a refund started from this application.

It is **note only**: it never changes the invoice's balance, status or stock. A refund is booked by a manually entered
**credit note**, the same rule `PaymentRefundController` follows. It finds the payment through the PaymentIntent id kept
on the successful Merchant record, then the invoice's latest Payment. It writes one note per refund id, so Stripe
redelivering an event, or sending both events for one refund, adds nothing twice. A failed or cancelled refund, an
event with no PaymentIntent and a payment it cannot match are ignored (the unmatched ones are logged as warnings), and
the webhook still answers `200`. A `charge.refunded` event without a refunds list (newer Stripe API versions leave it
out) is noted with the charge id.

**A step for you:** an endpoint only receives the event types it is subscribed to. In the Stripe dashboard add
`refund.created` (and `charge.refunded` if you want both) to the webhook endpoint, in test mode and again later in live
mode. Without that the handler never sees a refund.

## Where it lives

- `StripeKeyMode`, `StripePaymentService` (`src/Invoice/PaymentInformation/Service/`) and
  `payment_information_stripe_pci.php` (the badge).
- `StripeKeySettingsGuard`, `StripeKeyCheck`, `StripeKeyMessage` and `Setting\Trait\SettingStripeKeyTrait` (called from
  `SettingController::saveSubmittedSettings()`).
- `StripeRefundNoteService`, wired into `StripeWebhookHandler`; `MerchantRepository::repoMerchantLatestSuccessfulByProviderReference()`
  and `PaymentRepository::repoLatestPaymentForInvquery()`.

## Tested

Unit tests cover the key modes and the mixed-pair refusal, 15 for the settings guard (including that every message key
exists in the English messages), 9 for the refund note service, and one for the handler routing a refund event without
touching the invoice.

## Not checked

- The refund note has not been tried against a real Stripe event: a test-mode refund is the real check.
- The Stripe webhook endpoint has not yet been subscribed to `refund.created`.
- Not built: a key check for the other gateways (they have a sandbox checkbox and have not had this fault), and an
  application-level "this site is live" setting.
- A refund made before this change (the live-key one) cannot be replayed into a test-mode setup, so its payment has no
  note; a credit note is still needed for it.
