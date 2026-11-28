# The Dwelling Generator (November 2026)

A HomeCare household belongs to a **dwelling** (a house on a street), and a client is linked to it with
`client.dwelling_id`. The older way, the **Generate products** button on the family list, made one house **Product** per
house number and linked a client to the product (`productclient/associate-multiple`). That is being replaced: the
Dwelling Generator makes the dwellings, then a page links each one to a client. The product generator is **not**
removed; while Home Care is on, both generators are items of one **Generate** drop-down on the family list (while it is
off, the family list keeps its single Generate products button).

## Using it

It appears only while **Home Care is switched on** (the HomeCare tab, `homecare_auto_invoice_enabled`). It is not the
"No home care signup needed" setting, which only blocks the public sign-up form.

1. Give each street (family) a **comma list** of its house numbers on the family form, for example `1, 2, 3, 4A, 6`.
   This is the same list the product generator reads; the product prefix is not needed here.
2. On `/invoice/family`, tick the families, open the **Generate** drop-down and choose **🏠 Generate Dwellings**.
3. A page opens with one row per dwelling and a drop-down of clients. Choose a client for the rows you want and press
   **Save**. A blank row is skipped, so you can link some now and the rest later from the client form's Dwelling field.

The menu item is an ordinary form post: the family checkboxes join its form with the HTML `form` attribute, so no
JavaScript is involved and the page's Content-Security-Policy is not touched. That empty form is written **after** the
toolbar's own form closes, because a browser drops a form tag nested inside another form and the button would then
belong to no form. The one script change is that choosing **Generate Products** closes the drop-down: its click handler
stops the click before Bootstrap can.

## The rules

| | |
|---|---|
| A house number that already has a dwelling on that street | Not made again. It is reported as "already existed" and is still offered on the link page |
| The same house number twice in the list (`3, 3, 3a, 3A`) | Counted once |
| An entry that is not a house number (`Flat B`, `0`, `-`, `2x3`) | Left out and named in a warning; never saved as a strange dwelling |
| A house number with a letter (`12a`) | Number 12, suffix `A`, so it sorts between 12 and 13 |
| A family with no comma list | A warning naming the family; the others still run |
| Nothing ticked | A warning; nothing is made |

A generated dwelling has `source = generator`, as the sign-up marks its own `signup_freehand` and the run import its own.

### One dwelling per client, one client per dwelling

The link page offers only clients that hold **no** dwelling, in alphabetical order with their email when a name is
shared. A row whose dwelling is already held shows its client instead of a drop-down. The server checks it again, so a
tampered form cannot get round it. A pair is refused, with a warning, when:

- the client already holds a dwelling;
- another client holds the dwelling;
- the same client was chosen for two dwellings in one submit (the first row wins).

A refused row never stops the others. Only the dwellings named in the page's address (`?dwelling_ids=…`) can be linked
from it. Linking does not change a client's address or any other field.

## Where it lives

- `DwellingGenerator` and `DwellingGeneration` (`src/Invoice/Dwelling/`): the comma list to dwellings.
- `DwellingClientLinker` and `DwellingLinkResult`: the linking and its refusals.
- `FamilyController::generateDwellings()` (`family/generateDwellings`, a POST) and `FamilyListWidget` (the button, and
  the checkbox `form` attribute).
- `DwellingController::linkClients()` (`dwelling/linkClients`) and `resources/views/invoice/dwelling/link_clients.php`.
- `ClientDwellingRepository::repoClientsWithoutDwelling()`; `DwellingService::parseHouseNumber()` is now public.
- Both actions refuse, with a flash message, when Home Care is off.

## Tests, and what was not checked

`DwellingGeneratorTest` (7), `DwellingClientLinkerTest` (7) and `FamilyListWidgetDwellingButtonTest` (5), with virtual
data only. Breaking the in-list dedupe, the zero house number, the client-chosen-twice rule, the dwelling-held rule, or
the Home Care gate each makes a test fail. The link page was rendered once with stand-ins to catch a runtime error.

**Not checked in a browser or on the live site:** the button and the checkboxes' association with its form, the page
itself, and the whole flow. Nothing tests the grid's checkbox column.

## Limits

- Numbers come from the comma list only; there are no ranges such as `2-20`.
- Linking does not create a client. Make the client on the Add client page first.
- A client set up the old way (linked to a house product, no dwelling) is not touched; link it here to give it a
  dwelling. The sign-up join works on dwellings, so a client with a dwelling can now be joined by a resident's sign-up.
  See [the sign-up notes](HOMECARE_SIGNUP_LIVE_FIXES_NOVEMBER_2026.md).
- The street and dwelling checks in the sign-up still match the street on exact text.
