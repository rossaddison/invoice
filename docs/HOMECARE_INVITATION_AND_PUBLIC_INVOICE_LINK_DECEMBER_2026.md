# HomeCare: the public invoice link, and inviting a customer to a house (December 2026)

Window-cleaning-run customers are often elderly and not at ease with computers, but many have WhatsApp. They need to
see and pay an invoice from one tap, with no account and no password, and be signed up with almost no typing. This is
what was built for that, in the order a customer meets it. All examples use virtual data.

## 1. The invoice link (no login)

| Route | What it does |
|---|---|
| `GET /{lang}/invoice-link/{url_key}` | The invoice, read only. `{url_key}` is the invoice's existing 32-character random key. |
| `GET /{lang}/invoice-link/{url_key}/pay` | Pay by Stripe (Pay by Bank worked live). Creates the payment only. |
| `GET /{lang}/invoice-link/{url_key}/paid` | Where Stripe sends the customer back. Reads the state, writes nothing. |

- The invoice is marked paid **only** by the signed Stripe webhook (`paymentinformation/stripeWebhook`), never by these pages.
- The link shows the invoice masked: the name as first and last letter of each word (`Virtual Testerson` becomes
  `V…L T…N`; a two-letter word becomes `L…`), the phone as its last four digits, and no VAT id or tax code.
  Address and price stay visible. Masking applies **only** on the public link (`maskPersonalData`), not to a logged-in customer.
- The responses send `Cache-Control: no-store`, `X-Robots-Tag: noindex, nofollow` and `Referrer-Policy: no-referrer`,
  and the routes are rate limited (300 in total, 30 per IP per minute).
- Not built: a masked public PDF. The PDF routes still need a login, and the PDF buttons are hidden on public pages.
- Test Stripe pages with **test keys only**; the page shows the TEST or LIVE badge.

## 2. Public HomeCare signup accepts only addresses staff already entered

`HomeCareKnownAddress` looks the street and house number up among existing dwellings. An unknown address is refused
(`homecare.signup.address.unknown`) and no placeholder street or area is created any more. This stops bot waves from
filling the database with invented addresses. Public signup can be switched off entirely with the existing setting
`stop_homecare_signing_up` (Yes): the form redirects away and the front page hides its link, while emailed confirmation
links already sent keep working. It is a stored setting; the code never changes it.

## 3. The invitation route (staff side)

Permission `invite.customer` (`Permissions::INVITE_CUSTOMER`), given to the `admin` and `worker` roles. The worker role
is the cleaner's limited phone login. After changing `resources/rbac/items.php`, reload the RBAC items.

| Route | Purpose |
|---|---|
| `/homecare-invite` | Recent invitations and a "New invitation" button |
| `/homecare-invite/streets`, `/houses/{family_id}` | Big buttons: a street, then a house with its state (free, invited, customer, on the run list, ask the office) |
| `/homecare-invite/new/{dwelling_id}` | Name, surname, WhatsApp mobile, optional relative, price, payment |
| `/homecare-invite/view/{id}` | Status, the one-time link, send buttons, renew, cancel |
| `/homecare-invite/in-person/{id}` | The cleaner hands the phone over: a big "Yes, this is my house" button |

How it works:
- The house must be an existing, active `Dwelling`, with no open or confirmed invitation, and at most one client.
- The link token is 48 random hex characters. **Only its SHA-256 hash is stored**, so the link is shown once, on the
  screen that made or renewed it. "Send a new link" gives a new token and the old link stops working. An invitation
  lasts 14 days.
- Mobile numbers are stored in international form (`01632 960123` becomes `+441632960123`; `MobileNumber`).
- New Cycle table `HomeCareInvitation`: run your usual schema update.

## 4. The customer's confirm link

`/{lang}/homecare-invite/confirm/{token}`, no login. A GET shows only the house and one big button and changes
nothing, so a WhatsApp link preview cannot confirm it. The POST confirms, and that tap is the customer's WhatsApp
opt-in. Confirming creates a client on the dwelling, or adopts the single client already there without overwriting what
staff entered, then raises the first invoice (section 7). Cancelled, expired and already-confirmed links say so.

## 5. Sending the link

- **WhatsApp:** a Meta-approved template named in the setting `whatsapp_invite_template_name` (WhatsApp settings page).
  The body takes `{{1}}` the customer's first name and `{{2}}` the link. `WhatsAppService::sendTemplateMessage()` can
  now send a named template and drops the leading `+` from the number.
- **SMS fallback (Twilio):** `SmsService` posts to Twilio's REST API. Settings, on the same page: `enable_sms`,
  `sms_twilio_account_sid`, `sms_twilio_auth_token` (stored encoded), `sms_from`. The wording is the message key
  `homecare.invite.sms.body` (`{name}`, `{link}`).
- Each button appears only when its service is configured, only while the invitation is open, and only straight after
  the link was made or renewed. A send is recorded on the invitation only when the provider accepts it.

## 6. The relative

An invitation can carry a relative's name and mobile. Nothing is sent to the relative on the strength of the staff
member's entry. When the invitation has a relative, the customer's confirm page (their own link, or the cleaner's phone
in person) asks "May we also send copies of your invoices to {name}?" and offers two buttons, each a complete
confirmation: yes, or only me. The answer is stored on the invitation (`share_with_relative`, false unless the customer
said yes and a relative exists; `sharesWithRelative()`), and the invitation screen shows it to staff. Sending copies to
the relative is section 8. This needs the schema update again.

## 7. The first invoice

`HomeCareFirstInvoice` mirrors what the public signup raises: one line on the shared "HomeCare Service" product at the
invitation's price (and chosen service), status sent, left unpaid, or recorded as a cash payment when the invitation
said "has paid cash". The difference: the customer has no user account, so the invoice belongs to an admin, who
follows it up (a cleaner who made the invitation is only there to clean): the admin who made the invitation, else the
first admin by user id; with no admin at all it is not raised and staff retry. The customer reaches it through its
`url_key` link. If the invoice cannot be made (no default invoice group, tax rate or unit), the confirmation stands, the
error is logged, and the invitation screen shows "Make the first invoice" for staff to retry. The invitation stores the
invoice id (`inv_id`), so it is never raised twice. This needs the schema update again.

## 8. Sending the invoice, and the relative's copy

Once the invitation is confirmed and the first invoice raised, the invitation screen offers a send button
(`homecareinvite/sendInvoice`, POST, permission `invite.customer`). It sends the customer a WhatsApp template message
carrying the masked public invoice link. When the customer said yes to sharing and a relative exists, and the copy
template is configured, the relative gets a second message with the same link. The relative sees exactly the page the
customer sees: name masked, last four digits of the phone, no VAT id. Nothing goes to a relative who was not agreed to.

Two Meta-approved templates are needed, named in Settings > WhatsApp (`whatsapp_invoice_template_name`,
`whatsapp_invoice_copy_template_name`): the customer one takes `{{1}}` first name and `{{2}}` link; the copy one takes
`{{1}}` relative's name, `{{2}}` customer's first name and `{{3}}` link. Each send is recorded on the invitation
(`date_invoice_sent`, `date_relative_copy_sent`) and shown to staff. A failed copy does not undo the customer's send. This
needs the schema update again.

## Still to do

A masked public PDF; a copy-link button on the invoice screen; invoice notices for invoices after the first;
translations of the new `homecare.invite.*` keys, which are English only for now.

## Code

`src/Invoice/HomeCareInvitation/`, `src/Infrastructure/Persistence/HomeCareInvitation/`, `src/Invoice/Helpers/Sms/`,
`src/Invoice/Helpers/WhatsApp/`, `src/Invoice/PaymentInformation/PublicInvoicePayController.php`,
`src/Auth/HomeCareKnownAddress.php`; tests under `Tests/Testo/Invoice/HomeCareInvitation/`.
