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

### The duplicate check itself

`Traits\FlashMessage::flashMessage()` is meant to skip a message that is already queued, but it asked
`$this->flash->has($message)`, and `has()` tests for a flash **key** (`info`, `warning`, ...), not the message text, so it
never matched. Any of the 532 calls could queue the same message again.

It now checks whether the message is already waiting under that level. `Flash` cannot look without reading, and reading
(`get()`) marks the key to be deleted after the request, so when the message is already there the key is put back exactly
as it was, still unread, and when it is not there `add()` queues it as before. Every message here is queued to be read
once, so "unread" is the only state a key is in. The same text under a different level, or in the shop scope, is still
its own message. A message that has been shown and has expired can be queued again.

Eight tests use a real `Flash` over an in-memory session, with a second `Flash` over the same session standing for the
next request; five of them fail against the old check. Four `BaseControllerTest` tests had asserted the old lookup
(`has('Created!')`) and now expect `has('info')`. One case is not covered: queueing a message **after** the alert has
already been rendered in the same request would put it back as unread; nothing in this application does that.

## The Mobile Preview button disappears on the card view

The floating "📱 Mobile Preview" button was created by `initInvIndex()`, which runs only when the grid table exists, so it
was missing from the HomeCare card view ([The HomeCare Card View](HOMECARE_CARD_VIEW_AND_GPS_DECEMBER_2026.md)). `inv-cards.ts`
starts it when the card list is on the page, once.

The browser loads the built bundle, so a change to the TypeScript only reaches a page after
`npm run build:typescript:prod` (the pre-commit hook runs it too).

## Not checked

- The pager fix was checked with Psalm, PHPStan and the test suites, not in a browser: none of the four payment pages
  has been clicked through since the change.
- `Trait\Index::index()` has no test of its own, so the change to when its flashes are queued was checked by reading the code and
  with Psalm; the shared duplicate check has its own tests (above).
