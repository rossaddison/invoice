# Settings > Security: limiting the language part of the web address (December 2026)

## Why

Every page carries a language dropdown, and each entry links to the same page under another language (`/ru/...`,
`/de/...`). A crawler that follows them reaches each page once per language, and the framework's Locale middleware writes
a debug line to the log for each such request (`Locale 'ru' found in URL.`). A bot wave therefore multiplies both the
traffic and the log. The new Security tab holds two switches that limit it. Both are off until chosen, so nothing
changes on an existing install.

## The settings

| Setting | Default | What it does |
|---|---|---|
| `locale_links_nofollow` | No | Adds `rel="nofollow"` to the language links in the dropdown. Well-behaved crawlers stop following them; a badly-behaved bot ignores the hint. |
| `restrict_locales` | No | Yes serves only the ticked languages, plus English, which is always served. A URL in another language answers 404 and its link is taken out of the dropdown. |
| `enabled_locales` | blank | The ticked languages, saved as a comma-separated list of the codes used in the URL (`ru,pt-BR`). With the restriction on and nothing ticked, every language is served, so the switch cannot lock the site out. |

## How it works

- `App\Invoice\Setting\LocalePolicy` reads the three settings and answers `linksNofollow()`, `restricted()`, `allows()`.
  It is given the supported locale keys from `config/web/params.php` through `config/web/di/application.php`.
- `App\Middleware\EnabledLocaleMiddleware` runs before the Locale middleware. When the first segment of the path is a
  supported language that is not allowed, it answers 404, so the request never reaches the Locale middleware's logging.
  A path without a language segment (`/login`, the payment webhooks) is untouched.
- `LayoutViewInjection` adds `rel="nofollow"` to the dropdown items and hides the items of languages that are not
  allowed.
- The tab is `partial_settings_security.php`; `enabled_locales` is joined into one string on save by
  `SettingCheckboxArrayTrait`, like the hidden HomeCare columns.

## Things to know

- The new settings only exist as rows once the install defaults have been written or the tab has been saved; a missing
  row behaves as off.
- A visitor whose cookie holds a language that is later switched off is still served that language on a URL without a
  language segment; only language-prefixed URLs are refused.
- This limits what a crawler can reach. It does not identify bots: a rate limit or a rule in front of the site (for
  example Cloudflare) is still the stronger tool against a determined one.
- Logging: INFO and DEBUG lines are separately limited by `YII_DEBUG`; see the log-level change.

Tests: `Tests/Testo/Invoice/Setting/LocalePolicyTest.php`, `Tests/Testo/Middleware/EnabledLocaleMiddlewareTest.php`,
and three cases in `Tests/Testo/ViewInjection/LayoutViewInjectionTest.php`.
