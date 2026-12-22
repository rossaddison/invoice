# VAT and non-VAT documents in one database (December 2026)

The settings page warns that VAT quotes and invoices belong on a separate
database from non-VAT ones: with VAT registration no added tax is charged
and some invoice items are flagged `belongs_to_vat_invoice`. Nothing enforced
it. Now, once a VAT document exists, no document can be added without VAT
registration.

"Added tax" is the tax the app's "Add Quote Tax" and "Add Invoice Tax" put on a
document, applied before or after the item tax. The item tax is the tax on each
line. Under VAT registration both labels become VAT.

## The rule

`App\Invoice\Setting\VatModeGuard`:

- Only an explicit `0` in `enable_vat_registration` is "without VAT
  registration", as `NumberHelper` has it (a setting that is not set charges no
  added tax, so it counts as VAT registered). Anything else allows every
  new document.
- Without VAT registration a new document is refused with a
  `VatDocumentExistsException` when a VAT document exists.
- A database that never held a VAT document is not affected, so it can still
  move to VAT registration.

A VAT document exists when either

- the setting `vat_document_created` = `1`: left behind by the first quote,
  sales order or invoice saved under VAT registration; or
- any invoice item has `belongs_to_vat_invoice` = 1: how databases from before
  that setting existed are recognised.

## Where it is applied

Each service asks the guard before saving a new document and tells it just
before the save. The marker is therefore written first: a save that fails can
only leave the database over-protected, never holding a VAT document with no
marker.

| Service | Methods |
|---|---|
| `QuoteService` | `saveQuote` |
| `SalesOrderService` | `addSo`, `saveSo` |
| `InvService` | `saveInv`, `copyInv`, `saveInvFromRecurring` |

Only a new document (one without an id) is checked; saving an existing one
never is. Quotes, sales orders and invoices made by conversion, copy,
recurring and credit all go through these methods.

## Not covered

- Code that saves a document without the service: the AS4 invoice and order
  imports, the demo seeders and the Peppol fixture command. (The API order
  service saves its invoice through `InvService::saveInv`, so it is covered.)
- The refusal is an exception. Its message is the translated
  `vat.document.exists.no.non.vat`, but no controller turns it into a flash
  message yet, so a user adding a document will see an error page.
- A database that already holds both kinds is not repaired.

## Tests

`Tests/Testo/Invoice/Setting/VatModeGuardTest.php`: the rule with mocks, and
on databases of their own (the real schema) each of the six entry points
records the first VAT document and, once a VAT document exists, refuses a new
one without VAT registration. Also: a non-VAT database can still move to VAT;
a setting that is not set counts as VAT; a save that fails still leaves the
marker; and a database with only flagged items is refused.
