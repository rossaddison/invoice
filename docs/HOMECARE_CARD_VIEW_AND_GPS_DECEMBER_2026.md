# The HomeCare Card View and the Pull Point GPS Button (December 2026)

While Home Care is on, the invoice index can show **one card per house** instead of the grid, and a pull point's card
has a **GPS button** that stores the position of the person standing there. The grid is unchanged and is still the
default.

## Using it

It appears only while **Home Care is switched on** (the HomeCare tab, `homecare_auto_invoice_enabled`).

1. On `/invoice/inv`, use the **Table / Cards** switch above the list.
2. The choice is kept in the session, so paging, sorting and coming back to the index stay on the view you chose. The
   filters in the address are kept when you switch; the page number is not, because the two views do not page alike.
3. On a pull point's card, press **Set GPS** while standing at the pull point (on your phone, over HTTPS). Allow the
   location prompt. Once the house has coordinates the button shows a refresh icon, and pressing it asks before it
   replaces them.

## What a card shows

Only the dwelling: **post code**, **street** (the dwelling's family), **house number**, and a **Pull point** badge when
the house is one. Every card with a dwelling also has a **Map** link (directions to that house: the saved coordinates
when it has them, otherwise the address) and the whole card opens the invoice.

An empty field shows the red **Not set** text the grid uses for empty cells, so a missing street reads as missing data
and not as a fault. An invoice whose client has no dwelling gets a plain card with only its invoice number, under a
single **No dwelling** heading after the houses.

The cards are in the run sheet's order: street order, then house number, with the houses grouped under their pull points
(the same ordering as `inv/guest`, `GuestPullPointOrder`). That order needs each house's street and number, which a
database sort cannot express, so the whole filtered set is ordered in PHP and then paged. The page size is the usual
`default_list_limit`.

## The GPS button

| | |
|---|---|
| Who sees it | A user who may edit (`homeCareAdminControls()`), on a **pull point** card only |
| Where it posts | `POST /dwelling/set-gps` (`dwelling/setGps`), guarded by `EDIT_INV` like the other dwelling routes |
| Accepted when | the dwelling is a pull point, the position is a number inside the globe and not exactly 0,0 (a phone with no fix), and the reported accuracy is **30 m or better** |
| Refused with a message | not a pull point, a bad reading, or an accuracy worse than 30 m ("move to open sky and try again") |
| Stored | latitude and longitude, rounded to six decimal places |
| Existing coordinates | the button asks first; nothing is kept as history |

The map link and the run sheet PDF both use these coordinates, so a poor reading would send every later run to the wrong
place; that is why the server refuses anything doubtful and the page shows the accuracy it was saved at. Before this
the coordinates could only be typed by hand on the dwelling form.

The browser only gives a page the position over HTTPS. A desktop browser reports the desk, not the pull point, so the
button is meant for a phone.

## Also in this change

- The **Mobile Preview** button was only started by the grid's script, so it vanished in card mode. The card view starts
  it too (`inv-cards.ts`), and the 390 px popup is the quickest way to check the cards at phone width.
- The invoice index queued four informational flashes on **every** request, including a partial pager request that never
  shows them, so they piled up and all appeared on the next full page. They are now queued on full page loads only; see
  [List Pages: Pagers and a Flash Pile-Up](LIST_PAGES_PAGERS_AND_FLASH_PILE_UP_DECEMBER_2026.md).

## Where it lives

- `InvsViewSwitch` and `InvIndexViewChoice` (`src/Invoice/Inv/`): the switch and the session choice (`?view=`).
- `InvsCardsWidget`, `HomeCareCardHtml`, `HomeCareCardLabels` (`src/Invoice/Inv/Widget/`): the list (yii-dataview's
  `ListView`) and one card.
- `HomeCareCards` and `HomeCareCardData` (`src/Invoice/Inv/`): the order and each card's data.
- `Trait\Index::index()`: picks the view and builds the card paginator; `InvIndexFilter::$view`.
- `DwellingGpsFix`, `DwellingGpsRefusal`, `DwellingController::setGps()`, `DwellingService::saveGps()`.
- `src/typescript/dwelling-gps.ts` (reads `navigator.geolocation` and posts; asks before replacing) and `inv-cards.ts`.
- New English wording is under `dwelling.gps.*`, `homecare.card.*` and `homecare.view.*` in `resources/messages/en/app.php`
  only; the other languages fall back to English until they are translated.

## Tested

55 PHP tests (the reading rules, the controller action, the card HTML, the order, the view choice, the switch, and the
whole list rendered through `ListView`) and 12 TypeScript tests (the GPS script and the Mobile Preview start), with Psalm
and PHPStan clean.

On this machine `npx vitest run` fails on every file with "Cannot read properties of undefined (reading 'config')",
also on a clean checkout; `npx vitest run --pool=vmThreads` works. Under that pool 25 tests in five other files
(`htmx-hooks`, `list-utils`, `tab-hash-restore`, `salesorder-index`, `inv-index`) fail on a clean checkout too.

## Not checked

- No real reading has been taken at a pull point, and the location prompt has not been tried on a phone.
- The card layout at phone width has been seen only in the Mobile Preview popup, and wide cards and the mobile table
  stacking CSS have not been compared.
- A page time of 2.7 s was seen with 87 invoices; Table mode was not timed for comparison. Card mode loads every
  filtered invoice and looks up its dwelling and street to order them, so it will slow as the list grows.
- If the position cannot be saved (no signal) the button says to try again; nothing is queued for later.
- The choice is kept per session, not per user.
