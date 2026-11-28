# Home Care settings: which one does what (November 2026)

Two settings were easy to mix up, and the info icons that explain them only show in debug mode, so on a live site nothing
explained either. The HomeCare tab now opens with an always-visible panel, **What Home Care needs**, and the two tooltips
say what they really control.

## The two settings

| | Where | What it does |
|---|---|---|
| **Enable Home Care QR Auto-Invoice** (`homecare_auto_invoice_enabled`) | HomeCare tab | The Home Care **master switch**. On: scanning a client's QR code makes their next invoice (only when the last paid invoice held a Service-type product and nothing has been raised since); the **Generate** drop-down on the family list gains **Generate Dwellings** and its link page works; the Print QR code buttons appear for staff and guests; the Home Care run filters and the hidden-column settings on the HomeCare tab apply. QR auto-invoicing can also be paused for one client on that client's record |
| **No home care signup needed** (`stop_homecare_signing_up`) | General tab | Only the public form `/homecare-signup`. **Yes** closes it (it redirects away, and the front page hides its link); **No**, the default, leaves it open. It does **not** switch Home Care on or off, and it has no effect on QR scans or Generate Dwellings |

The label of the second is a double negative: a business that has Home Care but has stopped taking new self-sign-ups sets
it to **Yes** and keeps the master switch **On**.

## What the public sign-up needs

Beyond the setting above being **No**:

- a Turnstile **Secret Key** on the Turnstile tab (the form refuses every submission while it is blank or `0`);
- a **default invoice group**;
- at least one **tax rate** and one **unit** (without them the confirm page says set-up is incomplete);
- a payment method named exactly **Cash**, for the "I have already paid cash" choice;
- working **email** settings, `SYMFONY_MAILER_*` and `SENDER_EMAIL` in `.env` (a Gmail app password if Gmail is used), so the
  confirmation email is sent. See [the first live run](HOMECARE_SIGNUP_LIVE_FIXES_NOVEMBER_2026.md).

## The panel

It sits at the top of the HomeCare tab in plain words, with no file paths. Four badges are read from the settings: the
Home Care switch (On or Off), the public sign-up (Open or Closed), the Turnstile Secret Key and the default invoice group
(Set or Not set; blank and `0` count as not set, as the sign-up does). The tax rate and unit, the Cash payment method and the
email settings cannot be checked from the settings page, so the panel only lists them and says so.

## The tooltips

They are developer aids: `SettingRepository::infoIcon()` returns nothing unless `YII_DEBUG` is on, and the "where" text
names source files. The two tooltips above were rewritten to say what each setting controls, that the second is not the
master switch, and what the sign-up needs. The three `homecare_crew_*` settings have none: they are the crew toolbar's saved
state, not on any settings form.

## Tests

`HomeCareNeedsPanelTest` (6) renders the HomeCare tab with stand-ins and the real English messages. Making a secret of `0`
count as set, or reading the sign-up setting the wrong way round, each make tests fail. All of the panel's text goes through the translator, but
only English exists so far, like the other recent additions: the other 30 languages show the English text (the translator's
fallback locale is `en`), not the message key, until a translation is added to `resources/messages/<locale>/app.php`.
