# The phone field: a country prefix, E.164 submitted, clear feedback (November 2026)

The client form's **mobile** and **phone** fields used to be a plain box: a person had to type a full `+447700900000`, the
only help was a script that tidied it when they left the field, and that script's error message was hard-coded English.
They now follow the pattern of a good checkout form: a **country calling-code drop-down in front of the number**, a
placeholder that shows the shape of a number for that country, a **red line with an icon** when the number cannot be read,
and a **green line with a tick** saying what the number is used for.

## What a person sees

| | |
|---|---|
| The drop-down (`GB +44`) | Starts on the form's country. A person types only the national number, with or without the leading `0` |
| The placeholder | An example mobile number for the country shown, such as `01632 960123`; it changes with the drop-down |
| Leaving the field | The number is shown in national format. A number that starts with `+` switches the drop-down to the country it names |
| A number that cannot be a number | A red line with an icon under the field, in the form's language; the field gets Bootstrap's red border |
| The green line | For a mobile: "Only used to contact the client about their invoices and visits, and kept secure." It sits **under** the red line, as in the checkout form |

What is submitted is always **E.164** (`+441632960123`), so the server's existing rule on `client_mobile` is unchanged and **no
database change** was needed. A **legacy local number** stored without a `+` (such as `01632960123`), which used to block every save
of that client with no visible reason, is now read for the form's country and shown correctly.

## How it works

- `App\Widget\PhoneField` renders the input (through the form library's `Field::telephone`) with every text already translated into
  data attributes, so the script holds no wording. `PhoneFieldOptions` says which keys to use, the starting country, whether the field
  is strict (mobile: E.164 required) or free-format (phone), and whether to show a required asterisk.
- `src/typescript/phone-field.ts` wraps the input in a Bootstrap input-group with the drop-down, moves the field's name to a hidden input
  that carries the E.164 value, and keeps it current as the person types, changes the country or submits.
- `App\Widget\FieldFeedback` draws the green and red lines (encoding the text), and the script draws its red line with the same classes.
- It follows the theme in use: floating labels. The container loses `form-floating`, and the drop-down and a new floating box holding the input and its label go side by side in the input-group (Bootstrap's pattern); with a label above the field the input just joins the drop-down. The drop-down keeps a width of its own, because Bootstrap gives a select in an input-group `width: 1%`, and the row never wraps (the floating box takes the rest of the row with a basis of zero), so in a narrow column the number cannot drop under the drop-down. It starts on the client's country, else the **default country** setting (a new client has an empty country, which used to defeat the fallback), else the United Kingdom.
- **The drop-down uses the app's own country list**, the one the client form's Country select already uses
  (`CountryHelper::getCountryList()`, from the `Country-list/<locale>/country.php` files): the countries are offered by their name in the
  user's language (a Vietnamese user sees Vietnamese names as the tooltip) and sorted by it. The list is handed to the script as JSON in
  `data-phone-countries`. Only the calling code (`+44`) still comes from libphonenumber, because the app's list has none; an entry the phone
  data has no code for is left out. Without the attribute the script offers every country libphonenumber knows, with the browser's names.
  A `+` number for a country the list does not offer is still read and submitted correctly.
- **The row sets its own `display: flex` inline.** `components.css` (the "Input Groups" block) redefines `.input-group` as `display: table`, an old Bootstrap 3 rule loaded after Bootstrap 5's flex, so on this site every input-group is a table, and the drop-down stacked above the number. That rule was **left alone**: other forms may rely on it. The field was checked against the app's real stylesheets in a headless browser page, in a 340px column and with a bad number.
- `ClientFormFields::clientTelephoneField()` uses it for **mobile** and **phone**; fax is unchanged. `resources/views/invoice/client/_form.php`
  passes the starting country as `data-phone-region`.

**Without JavaScript** the plain input still works exactly as before: a number that starts with `+` and the country code, and the server's
refusal if it does not. The script only adds the prefix box.

## Rules worth knowing

- **A number is accepted when it is *possible* for its country (the right length), not only when it is *valid* in libphonenumber's ranges.**
  The ranges lag new allocations and reject the reserved ranges that documentation and test data use: `+447700900000`, this app's own old
  placeholder, and the `01632 960xxx` numbers of the virtual-data rules are not "valid" there. A possible number is saved as E.164. Only text
  that cannot be a number is kept as typed, so that the server refuses it.
- **A number with an extension** (`01632 960123 ext 4`) is left as typed, never converted: E.164 cannot carry an extension, and converting it
  would have silently dropped the `ext 4`. A mobile with an extension is therefore refused by the server, as before.
- **Phone is free-format.** It shows no red line, and anything that is not a plain number is saved as typed. A plain number is now saved as
  E.164, so a phone re-saved from this form changes from `01632 960123` to `+441632960123`.
- The red message is shown for a **mobile** only.

## Using it on another form

```php
$phone = new App\Widget\PhoneField($translator);
echo $phone->render(
    $form,                       // a form model
    'mobile',                    // the property, which is also the input's id
    (string) $form->mobile,      // the value as stored
    new App\Widget\PhoneFieldOptions(
        labelKey: 'mobile',
        placeholderKey: 'mobile.placeholder',
        defaultRegion: 'GB',     // the country the drop-down starts on
        strict: true,            // the server requires E.164
        required: false,
        hintKey: 'phone.hint.mobile',
    ),
);
```

The script finds the input by `data-phone-field` on every page, so nothing else is needed. The company and user-profile forms still use
the old script (`data-e164`) and were not changed.

## Tests, and what was not checked

- `PhoneFieldTest` (17, PHP): the data attributes and translated text, the encoded hint, the required asterisk, a stored and a legacy
  number, the server error with `d-block` and its order before the green line, and which fields of the client form use the widget.
- `phone-field.test.ts` (46, Vitest, jsdom): reading numbers for a country, the drop-down and the hidden input, national format on leaving the
  field, the red message, a change of country, a stored and a legacy number, a free-format phone, and being safe to run twice.
- Breaking the hint order, the `d-block`, the hint's encoding, the extension rule, the possible-number rule or the name move each makes a test fail.
- The bundle grows by about 6 kB (libphonenumber's example numbers).
- **Not checked in a browser or on the live site:** the look of the field (the red border and icon, the green line), the drop-down on a phone,
  and the whole flow on a real client. On this machine Vitest only runs with `--pool=vmThreads`; with that pool five other test files that
  do not touch this code (`htmx-hooks`, `list-utils`, `page-size`, `salesorder-index`, `tab-hash-restore`) fail, so they were not a guide.

## Not done

- The company and user-profile forms, and fax.
- The validator's own message ("Client_mobile is invalid.") is unchanged; the script's red message is the readable one.
- A longer drop-down label (the country name next to the code); each option has the country name as a tooltip.
