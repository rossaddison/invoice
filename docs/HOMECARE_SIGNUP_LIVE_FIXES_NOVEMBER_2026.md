# HomeCare sign-up: what the first live run found (28 November 2026)

The sign-up (`/homecare-signup`, then the emailed link) was run end to end on the live server for the first time. It
failed three times before it worked, and the run also showed that two residents of one house were never matched. This
page records each finding, what was changed, and what was and was not checked on the live site. Everything marked
**verified** was seen by the person running the test; nothing was proved by an automated test of the whole flow, because
none exists (the controller tests stop before the client and invoice are made).

## What happened, in order

| # | What was seen | Cause | Change | Verified live |
|---|---|---|---|---|
| 1 | "The email was NOT sent successfully" | Gmail refused the login: `535 5.7.8 Username and Password not accepted`. The `SYMFONY_MAILER_PASSWORD` in `.env` was not a valid **app password**. A configuration problem, not a code one | A Google app password (needs 2-Step Verification), entered without spaces, then a restart | Yes: "Email successfully sent", the email arrived |
| 2 | 500 on pressing **Confirm my account** | `Relation invAmount.inv can not be null`. `Inv`'s constructor creates its `InvAmount` without the link back to the invoice. The sign-up recalculates the invoice in the same request, so the ORM still held that unlinked amount and refused to save it. On other paths the amount is reloaded first. Present since the first sign-up commit | `createInvoice()` links it: `$saved->getInvAmount()->setInv($saved)` (`283dc969`) | Yes |
| 3 | 500 again, right after the invoice was made | `Route public/homecare-scan expects ... [_language, token], but received [token]`. Every route sits under `/{_language}`, and the QR link was built with only the token | The language is read from the current route and passed, as the sign-up email link already did. The same fix is in the staff **print QR code** (`ClientController::printQrCode`) and the guest **print my QR code** (`inv/guest/qr`), which built the link the same way (`4397d2bf`) | Yes, all three: the sign-up page, `/invoice/client/printQrCode/{id}` and `/invoice/client_invoices/qr` showed a QR code |
| 4 | The first invoice showed **Date Tax Point 2024-01-01** and a **Payment Method** of "Card / Direct Debit - Customer Ready for Payment" although it was paid in cash | The client made by the sign-up has an empty VAT id, which `InvService::setTaxPoint()` counts as VAT-registered; it then compares two date objects with `===`, finds nothing and returns no date, so the invoice kept the fake date `Inv`'s constructor writes. The payment method was never set | The sign-up passes today's date as the tax point, and a recorded cash payment sets the invoice's method to **Cash** (`68b575b5`). `setTaxPoint()` itself is **not** changed: `InvServiceTest` pins that behaviour on purpose | **No.** The fix was pushed after the live invoice (INV188) was made. A new cash sign-up is needed to see it |
| 5 | A second resident of the same house was **not** refused | "My area is not listed" made a new placeholder area every time, and a street is found by its name **and** area, so each sign-up got a street and a house of its own. Two residents never met | A street that already sits under a `not_set_yet_` placeholder reuses it (`HomeCareAreaPlaceholder`, `16ac72da`) | **No.** Pushed last; needs the two-sign-up check below |

## The cash case (verified live)

The sign-up **always** creates its first invoice, whether the client is new or joined. If the resident chose **I have
already paid cash**, a payment of the full amount is recorded against it with the method **Cash** and the note
"HomeCare signup — paid cash", and the invoice is marked paid and read-only. A resident who chose "I will pay today"
gets the same invoice, sent and unpaid.

On the live site INV188 showed a £5.00 Cash payment dated that day, status Paid, the PAID stamp, and the confirm page
said "your first invoice is marked paid" with the QR code. It needs a payment method named exactly **Cash**
(`PaymentMethodRepository::repoPaymentMethodByNameQuery('Cash')`) and a total above zero; without either, the invoice
stays unpaid and nothing is said.

## One house, one client: create, join or "house taken"

After the street and house are resolved, `HomeCareHouseClient::decide()` looks at the clients that hold the house:

| The house has | Outcome |
|---|---|
| No client | A new client is made |
| Exactly one client, **no user** yet, and **no email or the same email** | The account **joins** that client. Only what the client is missing is filled in from the sign-up; nothing staff entered is replaced. The client's existing invoices are given to the new user, so a guest can open them |
| Several clients, or one that already has a user, or one with a **different** email | **House taken**: the account is switched off again and the page says "This house is already registered to another account, so your account has not been activated. Please contact us and we will sort it out." No client, user link or invoice is made (the street and house are resolved first, so they may already exist) |

**House taken was verified live:** a second sign-up for the same listed area, street and number got that page. The
**join** outcome was **not** tried live, because it needs a client that already holds a dwelling, and the way those are
made is being replaced (below).

### The street is matched on exact text

`ZZTest` and `ZZTest Street` are different streets, and so would two spellings that differ by more than case. A
resident who types the street differently from the first resident gets a house of their own. This showed up in the live
test, where the first attempt used `ZZTest` and the second `ZZTest Street`, and the second was correctly not matched.
A fuzzier match was not built.

### "My area is not listed" now reuses a placeholder

The placeholder area is named `not_set_yet_<time>` and is for staff to rename later. Before, every such sign-up made a
new one, so the house-taken check could never fire for them. Now `HomeCareAreaPlaceholder::existingFor()` looks for a
street of the same name that already sits under a placeholder and uses that area. Rules:

- Only a **placeholder** is reused, never a listed area. A resident who says their area is not listed does not live in
  the listed area that has a street of the same name.
- The first matching placeholder wins when several streets share the name; a blank street never matches.
- Two towns that each have an unfiled "High Street" would share one placeholder until staff file them.
- Once a placeholder is renamed to a real area it stops matching, and the next "not listed" sign-up for that street
  makes a new placeholder.

To check it live (not yet done): sign up twice with "My area is not listed", the same street and number, and different
logins and emails. The first should get the paid or unpaid page and the second the house-taken page; the street should
exist once.

## Not covered

- **Clients made by the old multiple-product generator** (a client linked to a house **product**, with no dwelling) are
  never joined: the join looks at dwellings only. A household set up that way which then signs up gets a second client.
  The plan is a multiple-**dwelling** generator under the family index, which would replace the product one; the join
  case should be tested against that.
- Invoices made **before** a fix keep their old values (the tax point and payment method of INV188, for example).
- `setTaxPoint()` may leave the `2024-01-01` default on other paths that send no tax point, such as the API or recurring
  invoices. That was not checked.
- Test data from the live run (users `hc1` to `hc7`, their clients, streets and invoices) was left in place on purpose:
  the site also serves two real clients. The test logins could be set inactive on `/invoice/userinv`.

## Testing the email

Use an inbox you control. A Gmail address accepts `name+anything@gmail.com`, which arrives in the same inbox and counts
as a different address to the form. Disposable inbox sites often hide HTML-only mail; the confirmation email now has a
plain-text part and the address written out, so they may work, but that was not tried. See
[the signup email notes](SIGNUP_CONFIRMATION_EMAIL_AND_MAIL_TO_FILE_NOVEMBER_2026.md). When a live run misbehaves,
`runtime/logs/app.log` on the server has the exception: look for the lines marked `[error]`.

## Where it lives

`HomeCareSignupController` (`confirm()`, `createInvoice()`, `recordCashPayment()`, `resolveSecondaryCategoryId()`),
`HomeCareHouseClient` and `HomeCareHouseDecision`, `HomeCareAreaPlaceholder`, `FamilyRepository::repoFamiliesByNameQuery()`,
`HomeCareSignupConfirmDeps`. Tests: `HomeCareHouseClientTest`, `HomeCareAreaPlaceholderTest`,
`HomeCareSignupControllerTest` (token handling only). See also [the sign-up flow](HOMECARE_SIGNUP_PUBLIC_FLOW.md).
