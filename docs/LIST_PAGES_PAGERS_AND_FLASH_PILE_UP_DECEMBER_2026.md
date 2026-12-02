# List Pages: Pagers That Went Nowhere, and a Flash Pile-Up (December 2026)

Three faults found by clicking through list pages, none of them from the static analysis that prompted the clean-up.

## The payment lists' pagers and sort links were `#`

The payment index, `guest`, `online_log` and `guest_online_log` views never called `->urlCreator(...)` on their grid.
Without one, yii-dataview builds every page link and every sortable-header link as `#`, so the paginator could not switch
pages. The Client, Task, Tax rate and other lists already passed a `UrlCreator` from the controller.

Each of the four actions now builds a `UrlCreator` from the router's URL generator with the current sort and passes it to
the view, which calls `->urlCreator($urlCreator)`. The actions also read the page from `?page=` first, falling back to the
route's `/page/{n}` segment, because that is what the links now produce.

## The invoice index queued four flashes on every request

`Trait\Index::index()` queues four informational flashes each time it runs: the read-only warning, the draft-number state,
the mark-sent state and the HomeCare run. A pager click is a partial **HTMX** request whose response is only the list,
so it never shows them, and they waited in the session until the next full page, which then showed all of them at
once. Paging through the five-card pages made it obvious, but the table did the same.

They are now queued on full page loads only.

**Still open:** `Traits\FlashMessage::flashMessage()` tries to skip a message that is already queued with
`$this->flash->has($message)`, but `has()` tests for a flash **key**, not the message text, so it never matches. Every
page that uses it can queue the same message again. It was left alone because changing it alters flashes across the whole
application; it wants its own change with tests.

## The Mobile Preview button disappears on the card view

The floating "📱 Mobile Preview" button was created by `initInvIndex()`, which runs only when the grid table exists, so it
was missing from the HomeCare card view ([The HomeCare Card View](HOMECARE_CARD_VIEW_AND_GPS_DECEMBER_2026.md)). `inv-cards.ts`
starts it when the card list is on the page, once.

The browser loads the built bundle, so a change to the TypeScript only reaches a page after
`npm run build:typescript:prod` (the pre-commit hook runs it too).

## Not checked

- The pager fix was checked with Psalm, PHPStan and the test suites, not in a browser: none of the four payment pages
  has been clicked through since the change.
- `Trait\Index::index()` has no test of its own, so the flash change was checked by reading the code and with Psalm.
