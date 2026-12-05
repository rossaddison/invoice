# Installing on Your Own Server: composer install, and the GitHub Prompt (December 2026)

Written for: someone putting their own copy of the invoice system on a server for the first time.

## Use `composer install`, not `composer update`

```
git clone https://github.com/rossaddison/invoice.git
cd invoice
composer install --no-dev --optimize-autoloader
```

`composer install` puts on the server exactly the versions in `composer.lock`, the ones the tests ran against.
`composer update` ignores the lock file and takes whatever is newest, including the `dev-*` branches of the `rossaddison/*`
packages, so use it only when you mean to upgrade, and run the tests afterwards. A later `git pull` that leaves
`composer.json`, `composer.lock` and `package.json` unchanged needs no `composer` run at all; restart the web server so PHP
drops its cached files, and refresh the browser.

## "Could not fetch https://api.github.com/.../zipball/..."

On a first install Composer downloads dozens of packages from GitHub. A server that has not given GitHub a token is limited
to a small number of anonymous API calls an hour, shared by everything on its IP address, and the install stops with:

```
Could not fetch https://api.github.com/repos/php-http/discovery/zipball/..., please review your configured
GitHub OAuth token or enter a new one to access private repos
```

None of this repository's packages is private, so it is the rate limit, not a permissions problem. The fix:

1. Open the first link Composer prints (the one ending `scopes=&description=...`). It makes a classic personal access
   token with **no scopes ticked**, which can only read public information.
2. Give it an expiry (30 days is enough for an install) and generate it.
3. Paste it at Composer's `Token (hidden):` prompt on the server. Composer keeps it in `~/.composer/auth.json`, in plain
   text, so keep the expiry short, or delete the token on GitHub once the install has finished.
4. Do **not** use the `scopes=repo` link: that token can write to your repositories. Never paste a token into a chat, an
   issue or a commit.

Or give it for one run only, without storing it:

```
COMPOSER_AUTH='{"github-oauth":{"github.com":"YOUR_TOKEN"}}' composer install --no-dev --optimize-autoloader
```

`composer diagnose` shows whether GitHub, packagist, `git` and `unzip` are reachable and when the token expires. If a later
download still fails, rerun with `-vvv` to see the real HTTP error.

The token lives only on the server that Composer saved it on. It is not in the repository (no tracked file is called
`auth.json`) and it has no effect on anyone else's install.

## Keep Composer itself up to date

An old Composer is a risk of its own: on the live server `composer diagnose` listed eight advisories against Composer 2.8.8
(five high, covering arbitrary file writes and command execution through malicious package metadata), fixed in 2.10.3.
`composer self-update` moves to the latest; `composer self-update --rollback` returns to the previous one.

## Everything the install needs is public

`composer.json` takes forks from `github.com/rossaddison/...` through `vcs` entries and requires several `rossaddison/*`
packages. On 5 December 2026 every repository named there was public (`bitpay-client`, `data-cycle`, `openbanking-client`,
`storecove-client`, `translator-extractor`, `yii-gii`, `requirements`, `yii-auth-client`, `yii-cycle-1` and `invoice`), and
the last three of those also answer on Packagist. If one were made private, other people's installs would fail with an
authentication error, so keep them public.

## After the install

1. Restart the web server (PHP's cached config and translator files).
2. Hard-refresh the browser (Ctrl+F5), so it loads the current script bundle and stylesheet; the built bundle is committed,
   so there is no `npm` step.
3. Open **Settings**, tabs you have not saved before (for example **Bootstrap5**), and save once: a setting added by a newer
   version has no stored value until you do, and the code uses its default meanwhile.
