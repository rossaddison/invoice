# Item tax across quote, sales order and invoice (December 2026)

A manual test of how one item's tax is worked out on each document in the
quote, sales order, invoice chain, and what it showed. Credit notes were not
tested yet.

## Summary

The same item gives **different tax depending on which button was last
pressed**, on quotes and on invoices (the invoice only with VAT on; with VAT
off it stayed at 37.00 throughout). There are at least five separate formulas
in the code. They agree when a charge and allowance are first added,
and disagree as soon as an item or an existing charge is saved again.

Nothing in this document changes any behaviour. It records what was observed,
so that any later change is deliberate. Because totals already stored on
customers' quotes and invoices would move, the safest course is to pin today's
behaviour with tests first and treat any rule change as its own, versioned
decision.

## The test

Run against a local database on `main`, with invented data only. One item:
quantity 2, price 100, cash discount 10 per unit (20 in total), tax rate 20%,
with one charge of 10 (its own VAT 2.00) and one allowance of 5 (its own VAT
1.00). Each stage's stored `*_item_amount` and `*_amount` rows were read from
the database, not only the screen.

Expected on paper: the item is taxed on 200 - 20 = 180, giving 36.00, then
the charge VAT is added and the allowance VAT removed, giving **37.00**.

## Results

Tax total on the item, same data:

| Action | Quote (VAT on) | Invoice (VAT on) | Invoice (VAT off) |
|---|---|---|---|
| Item saved, no charge yet | 36.00 | 36.00 | 36.00 |
| Charge added | not run | 38.00 | 38.00 |
| Charge and allowance added | **37.00** | **37.00** | **37.00** |
| Item re-saved unchanged | **38.00** | **38.00** | 37.00 |
| Existing charge edited | **38.00** | **38.00** | 37.00 |
| Quote item quantity 3, re-saved | 56.00 (55.00 on paper) | not run | not run |
| Sales order converted to invoice | n/a | 37.00 | not run |

On the quote and the invoice the header totals followed the item every time.
The sales order header did not; see below.

How the edits were made: "item re-saved unchanged" means the item edit form was
opened and saved without changing any field. "Existing charge edited" means
the charge edit form was opened (base amount 50, multiplier 20, amount 10.00)
and saved without changing any field. The quantity 3 row changed only the
quantity, then saved the item.

## Where each figure comes from

| Path | Method | Rule |
|---|---|---|
| Quote, item saved | `QuoteItemService::saveQuoteItemAmount()` | Rate applied to the charge-inclusive subtotal less the discount, **then** each allowance and charge's own VAT added. That VAT is counted twice. |
| Quote, charge or allowance added | `QuoteItemAllowanceChargeController::performAddSave()` | Rate applied to quantity x price less the discount, then each allowance/charge VAT added. Correct. |
| Quote, charge or allowance edited | `QuoteItemAllowanceChargeController::performEditSave()` | Charge-inclusive subtotal, then VAT added when VAT is on. Counted twice. |
| Invoice, item saved | `InvItemController::saveInvItemAmount()` | VAT off: rate on subtotal - discount + charges - allowances. VAT on: rate on subtotal - discount + charges. The allowance is not taken off, and its own VAT is not added. |
| Invoice, charge or allowance added or edited | `InvItemAllowanceChargeController` | Same two methods as the quote's controller. |
| Invoice, from a sales order | `InvItemService::saveInvItemAmount()` | Rate on quantity x price less the discount, plus each allowance/charge VAT. Correct. |
| Sales order, item from a quote | `SalesOrderItemService::saveSalesOrderItemAmount()` | Rate on the charge-inclusive subtotal less the discount, with **no** allowance/charge VAT added. Equal to the correct figure here only because the charge and allowance use the same 20% rate as the item; with a different rate on a charge it would diverge. A fifth formula. |

The quote and invoice give the same 38.00 on a re-save with VAT on, for
different reasons: the quote double counts the allowance and charge VAT
(it overstates by (charge - allowance) x rate), while the invoice leaves the
allowance out of the base (it overstates by allowance x rate). Those two
errors are equal only when the charge is exactly twice the allowance, as it
happens to be in this test (10 and 5). With any other amounts the quote and
invoice would give different figures.

## Sales order header

The conversion recalculates the sales order item (37.00, by the fifth formula
above, which happens to agree here), but copies the quote's **header** amounts
across unchanged. If the quote had been
re-saved first, the sales order then shows an item tax of 37.00 and a header
tax of 38.00, a total of 222.00 on the item and 223.00 in the summary, on one
document. The sales order to invoice conversion in turn copies the sales order's header
amounts onto the invoice (`SalesOrderToInvoiceConverter::
soToInvoiceSoAmount()`). The invoice's stored header read 37.00 / 222.00 when
it was checked, so something recalculated it between conversion and reading
(possibly opening the invoice); what recalculates it was not traced. The
customer was quoted 223.00 and invoiced 222.00.

## Other faults found on the way

- **"Item: None".** The invoice view shows the item dropdown as "None" for an
  item whose `product_id` is stored correctly, on converted and hand-made
  invoices alike. A display fault, not lost data.
- **Tax point and supplied date.** A converted invoice carries a tax point of
  2024-01-01, the default in the Inv entity constructor. A new hand-made
  invoice has both its supplied date and tax point at 1901-01-01. For a VAT
  invoice the tax point decides which VAT period it falls in. Not yet traced.
- **Charge amount truncated.** `QuoteItemAllowanceChargeService` and
  `InvItemAllowanceChargeService` both store the amount with
  `(int) $array['amount']`, so a charge with pence (4.50) is saved as 4. Not
  shown to alter a total in these tests.
- **Item display.** The item row shows the cash discount as the per-unit
  figure and the VAT above it ignores the discount (40.00 against the 36.00
  actually charged), with no net-of-discount line. Easy to misread.

## What quotes do not yet accommodate: early settlement terms

Quotes cannot currently carry early settlement terms: no discount percentage,
no number of days within which payment earns it, no net payment period, and
no payment terms text at all (an invoice has a free-text `terms` string, a
sales order has `payment_term`). A quote cannot say "2% if paid within 10
days, net 30", cannot show "pay by this date and save this amount", and cannot
pass such terms on to the sales order and invoice.

What does exist, and is easy to mistake for it:

- Each quote, sales order and invoice item has a `discount_amount`. When VAT
  is on its column is labelled **Early Settlement Cash Discount**, and the
  invoice code takes it off before VAT is worked out.
- It is a fixed amount typed in by hand, with no date or condition.
- It is applied **immediately**: the item total is subtotal - discount + tax.
  A real early settlement discount is conditional on early payment, so a
  discount the buyer may never take is treated as one they already have. On
  the Peppol side it is emitted as a price allowance on the invoice line and
  totalled in `AllowanceTotalAmount`.
- Quotes also have a header `discount_amount`, a flat amount unrelated to
  settlement.

This matters for the chain because nothing defines the moment a *potential*
discount becomes a real one (the buyer pays early, and a credit note books the
difference).

## What this means for pull request 164

That pull request changes `QuoteItemService::saveQuoteItemAmount()` to the
correct rule. The tests show it would fix only one of several wrong paths:
the quote's charge edit and the whole invoice VAT-on edit still give 38.00. It
would also change the stored total of any quote with allowances or charges the
next time an item is saved. It was put on hold for that reason.

**Update.** It was brought back so that the chain test (Tests/Testo/Invoice/
Chain) stops reporting the quote as a known divergence. With it, a quote item
saved through `QuoteItemService` gives 37.00 on the item above, as the invoice
does, and the chain tests require the quote and the invoice to agree with the
invoice item rule to the penny. The quote's charge or allowance edit
(`performEditSave()`) and delete use the same rule, so an item no longer jumps
from 37.00 to 38.00 when a charge is edited. The edit gives the same figure
whether VAT registration is on or off, as the add path already did: a charge
stores its own VAT at its own rate whatever the setting. The sales order item service, which recalculates each item on
conversion, now uses it too: it used to tax the charge-inclusive base with no
charge VAT, which only agreed with the quote when a charge's VAT was exactly the
item rate times the charge (an exempt charge, or a 5% charge on a 20% item,
gave a different sales order). Conversion also takes the sales order header's
item tax from the recalculated items instead of copying the quote's, and moves
the total by the same difference, so converting a quote stored under the old
rule gives a sales order whose header and items agree. Document tax rows that
are charged on the item tax (include item tax) are worked out again from the
recalculated figures, and the header tax total and total move with them; the
rest of the quote's header is copied as before. The quote the customer was sent keeps its old
figure, so the sales order can show less tax than that quote did. What this does
not change, and the pinned tests still record: the invoice controller's VAT-on
edit. Quotes already stored keep their figures until an item on them is saved
again.

## Proposed way forward

1. **Pin today's behaviour first.** Turn the results above into
   characterisation tests, so any change is visible in a diff and made on
   purpose. No production code changes.
2. **A separate "Vat" model as the reference.** A small pure calculator for
   VAT-registered businesses, with one explicit rule: line VAT on quantity x
   price less discount, each allowance/charge carrying its own net and VAT,
   an early settlement discount as terms only until it is taken, and a credit
   note that exactly negates the invoice when it reverses it in full (a
   partial credit is a separate case with its own tax relationship). The chain test compares the real services with
   it and records each disagreement as a known divergence, rather than
   failing the build.
3. **Version any rule change.** If a rule is changed later, store a version on
   every document that can be recalculated (quote, sales order and invoice),
   copied across each conversion, so existing documents keep the rule they were
   created under. A version on the quote alone would not protect a sales order
   or invoice that is edited later.
4. **Add early settlement terms** to quote, sales order and invoice
   (percentage, days, net days), carried through both conversion hops, with
   the terms text used as the Peppol `PaymentTerms/Note`. A taken discount
   becomes a credit note.

## Decisions needed

- Which rule is correct for an allowance with VAT on: taken off the tax base
  (the service and add screens), or left in it (the invoice controller)?
- Whether a settlement discount is ever to reduce the tax base before it is
  taken.
- Whether the sales order header should be recalculated on conversion.

## Not yet tested

- The VAT off item rule of the controllers (item tax on the base plus charges
  less allowances, no VAT of their own). The chain runs the services, which do
  not read the VAT setting, so it does not reach it.

## VAT registration on and off in the chain

`Stage5VatSettingTest` makes the same random run with the VAT registration
setting on and off, with one 20% document tax rate on the quote. What it pins:

- With VAT registration no header (quote, sales order, invoice) holds a
  document tax.
- Without it every header holds the rate worked out on the item subtotal (plus
  the item tax when the rate says so), the tax rate rows carry the same amount,
  and the total is the same on all three documents.
- The setting moves only the document tax and the total. The item figures are
  the same either way, because the item services do not read the setting.

It found a fault in the conversion change above: the sales order's document tax
rows were worked out again whatever the setting, so a VAT registered quote gave
a sales order with a document tax its quote did not have. They are now worked
out again only without VAT registration.
