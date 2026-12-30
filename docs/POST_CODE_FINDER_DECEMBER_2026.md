# Post Code Finder link on the Post Code label (December 2026)

The Post Code label on the family, dwelling, client and company forms is a
link to a site for looking up a postcode, and beside it is a link to the
Settings input where that address is changed.

## The setting

- Key `post_code_finder_url`, on Settings → Location, labelled **Post Code
  Finder** (translatable: `post.code.finder`).
- The input has the id `post_code_setting`.
- The default, `https://www.royalmail.com/find-a-postcode`, is installed with
  the other defaults (`InvoiceInstallTrait`, run by `InvoiceController` on
  first run). While the setting is empty, installs from before it existed use
  the same default, so no database step is needed.
- Only an `http` or `https` address is linked. Anything else (for example
  `javascript:`) is ignored and the label stays plain text.

## The widget

`App\Widget\PostCodeFinderLabel::label($text)` returns the label as HTML:

- the label text linked to the finder, with `target="_blank"` and
  `rel="noopener noreferrer"` so it opens in a separate tab;
- a ⚙️ link (an emoji, so it needs no translation) to
  `setting/tabIndex#post_code_setting`.

The settings link is built with the URL generator's hash argument, not by
joining a `#` onto the address:

```php
$urlGenerator->generate(
    'setting/tabIndex',
    [],
    ['active' => 'location'],
    'post_code_setting',
);
```

The label has to be drawn with its encoding switched off:
`->label($finder->label($text))->labelConfig(['encode()' => [false]])`.
`ClientFormFields::clientTextField()` and
`CompanyFormFields::companyTextField()` take the label HTML as an optional
last argument and do this themselves.

## Going back to the setting

Following the ⚙️ link opens the Location tab at the input.
`src/typescript/tab-hash-restore.ts` shows the tab that holds the hash's
element, scrolls to it and focuses it, so the input shows Bootstrap's blue
focus ring.

## Tests

`Tests/Testo/Widget/PostCodeFinderLabelTest.php`: default and saved address,
the finder link opens a new tab, the settings link comes from the hash
argument, only web addresses are linked, the label text is encoded, and the
client and company zip fields draw the label as HTML.
