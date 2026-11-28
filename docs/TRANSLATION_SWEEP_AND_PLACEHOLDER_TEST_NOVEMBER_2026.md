# Translating every language at once, and why placeholders need a test (November 2026)

New features add English messages first. The app has 30 other languages, and until a translation is added each of them falls back to the
English text (the translator's `fallbackLocale` is `en`, so a missing key shows English, **not** the raw key). On 28 November the
**Generator → Google Translate All Locales (Diff)** sweep was run for the first time on a large gap, and it showed a risk that the sweep
has: it can quietly break a message that is fed to `sprintf()`.

## What the sweep does

`GeneratorGoogleTranslateController::googleTranslateAllLocalesDiff()` (route `generator/googleTranslateAllLocalesDiff`). For every
`resources/messages/<locale>/app.php` it compares the file with `en/app.php`, sends only the **missing** keys to Google Cloud Translation,
merges the results into the existing messages, sorts by key and writes the file back. Existing translations are never replaced.

It needs `curl.cainfo` set in PHP and a Google service-account JSON file (its name on the Google Translate settings tab, with a
`project_id` in it). The folder name of each language is used directly as Google's target language code; one language that fails is
reported as `locale: FAILED — …` in the result message and does not stop the others.

On 28 November every language was missing **270** keys: the Dwelling Generator, the HomeCare settings panel, the phone field and older gaps.
The sweep added 270 keys to each of the 30 files, **8,100 lines in all, none removed or reformatted**, with no empty values and no HTML entities.
No language failed.

## The risk: placeholders

Many messages carry a printf placeholder (`%s`, `%d`, `%1$s`) and the code that shows them passes the translation to `sprintf()`. The sweep
sends the text with **no protection for placeholders**, and Google sometimes reads them as words:

| Language | English | Came back as | What it does |
|---|---|---|---|
| Dutch | `dwelling %s` | `woningpercentages` ("dwelling percentages") | the value is lost |
| Chinese | `%d dwelling(s) linked to a client.` | `住宅百分比` ("dwelling percent") | the value is lost |
| Italian (older) | `Refund via %s was successful.` | `…tramite % è…` | `% è` is not a valid format, so **PHP 8 throws** |
| Slovenian (older) | `Showing %s out of %s` | `Prikazanih je % od %s` | `% o` is a real format: it eats an argument and prints the wrong thing |

Before the sweep, seven translations from earlier machine translation had already been damaged this way (Italian, Dutch, Slovenian and
Scottish Gaelic). Each failure shows up only in that language, where nobody tests. They were fixed by restoring the placeholder and
nothing else. The sweep itself then produced three more, all in the new messages.

## The safety net

`Tests/Testo/Translation/MessagePlaceholdersTest.php` reads every language through the app's own translator (`MessageSource`, so it sees what a
user gets) and compares the placeholders of each message with English. The order of numbered placeholders may differ between languages
(`%2$s` before `%1$s` is fine); a lost, added or garbled one fails the test and names the language and key.

It is a ratchet with an empty "known" list. If a mismatch ever has to be excused it is listed as `locale|key` with a reason, and a listed
mismatch that has since been fixed fails the test too, so the list only shrinks. Damaging one placeholder in the Vietnamese file makes it fail.

## Running the sweep safely

1. Run **Generator → Google Translate All Locales (Diff)**. Keep the result message: it is the only record of which languages failed.
2. Run `vendor/bin/testo --suite=Unit --no-coverage --no-progress --path=Tests/Testo/Translation`. Fix any flagged message by restoring the
   placeholder in that language file; do not add it to the known list.
3. Check `git diff --stat`: expect one changed file per language and only added lines. Commit the language files on their own.
4. The translations are machine-made. The short messages with a placeholder next to a noun are where Google is weakest, so have a native
   speaker read the new messages in the languages your customers use.

## The Italian file was two thirds Lithuanian

While checking the sweep, `it/app.php` was found to hold Lithuanian text: `add` was `Pridėti`, `address` was `Adresas`, `administrator` was
`Administratorius`. The test that finds it is a comparison with another language file: **1,779 of its 2,734 values were identical to the
Lithuanian value and different from English**, and 15 more (`gallery.caption.slide*`) contained Lithuanian-only letters (`ą č ę ė į š ų ū ž`),
1,794 in all. Only 940 values were really Italian. It looks like a copy mistake. No other language shows it: across all 30 languages the only
pairs sharing over 150 identical non-English values were Italian and Lithuanian, and two pairs of neighbours that genuinely share words
(Afrikaans and Dutch, Bosnian and Slovenian).

**The repair.** The 1,794 values were removed. It is a pure deletion: the file is written in the sweep's own format, so nothing else changed. An
Italian user now sees **English** for those keys, which is better than Lithuanian, until the sweep is run again: it finds them missing and
translates them into Italian (1,738 keys).

**Keys the sweep can never fill, and English lacked them.** Seven removed keys are used by the code (or were thought to be) but were **not in
`en/app.php`**, and the sweep takes English as its source. The other 28 languages define them. Their Italian was written by hand (the meaning
taken from the French, Spanish and German versions) and wants a native check: `continue.with.developersandboxhmrc`, `delete.invoice`,
`allowance.or.charge.item`, `site.soletrader.testimonial.worker1`, `worker2`, `worker3` and `layout.password.otp.6`.

Because English lacked them, **English users saw the raw key** wherever the code uses one: on the "Continue with Developer Gov Sandbox UK" login
button, in the delete-invoice dialog title, on the invoice-item allowance page and in the three testimonial captions. Looking for the same gap
elsewhere found one more that matters: `layout.password.otp`, the label of the code field on **both two-factor forms** (setup and login).
The English text was added to `en/app.php` (it was taken from the old files under `src/Invoice/Language/English/`, or from the existing sibling
keys, such as `allowance.or.charge.item.invoice`): seven keys, and the next sweep will fill `layout.password.otp` in the nine languages that lack it.
`layout.password.otp.6` is used by no code (a first check was fooled by a match in the old language folder) and was left out of English.

A check worth repeating after any sweep: keys that some language defines and English lacks cannot be reached by the sweep. 51 such keys remain; none is
used by the code (for example `setup.choose.language`, `setup.complete`, `quote.disable.flash.messages`).

## Left alone

- The single-language route of the same controller (`googleTranslateLang`) has the same lack of placeholder protection; the test is what
  guards both.
- Only `app.php` is swept; other message categories are not.

## Related

- [HomeCare settings: which one does what](HOMECARE_SETTINGS_WHICH_ONE_NOVEMBER_2026.md) (the panel text is among the new keys)
- [The Dwelling Generator](HOMECARE_DWELLING_GENERATOR_NOVEMBER_2026.md)
- [The phone field](PHONE_FIELD_COUNTRY_PREFIX_NOVEMBER_2026.md)
