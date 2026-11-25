# Care CMS Static

Database-free editable websites. The PHP dashboard writes private JSON/files and publishes HTML; a frontend package defines the client design. No SQL server, SQLite database, Node server or build tools are required on the deployed PHP host.

This repository contains the shared CMS, a fictional demo and an optional SvelteKit frontend example. It does not contain a client website, installation accounts, password hashes, security keys, uploads or hosting credentials. The database edition and existing client installations remain separate.

## Requirements

- A maintained PHP 8.2–8.5 patch release. PHP 8.4 is the recommended test baseline. PHP 8.2 support must be reviewed before its security support ends.
- PHP extensions: ctype, curl, DOM, Fileinfo, GD/WebP, iconv, mbstring, OpenSSL and ZipArchive with AES support.
- Composer locally or in CI. Deployed hosting packages include dependencies.
- Node 24 locally/in CI to prepare self-hosted editor assets, run browser checks or build the optional SvelteKit example. Hosting does not need Node.

## Install the local demo

1. Run `composer install --no-plugins --no-scripts`.
2. Run `npm ci` and `npm run build:assets` to prepare the self-hosted visual editor from its locked dependency.
3. Run `php bin/install.php --username=YOUR-USERNAME --password-stdin`. Enter your own password on the next line and press Enter. Input comes from standard input; use a private terminal because standard input is not masked. No default password is supplied or logged. Use a password of 12–72 bytes.
4. Run `php -S 127.0.0.1:8080 -t public public/index.php`.
5. Open `http://127.0.0.1:8080/manage/` and sign in with your chosen details. The fictional website is at `/`.

The installer only accepts an empty data directory. It never resets an existing account. `data/` is ignored by Git; keep it private. The development server is for local use.

## Checks

```sh
composer validate --strict
composer audit --locked
php tools/check-distribution.php
php tools/lint.php
composer test
php tests/http.php
php tests/hosting.php
```

Browser integration:

```sh
npm ci
npx playwright install chromium
cd examples/svelte-frontend
npm ci
npm run build
cd ../..
npm test
```

Tests generate random accounts, passwords, keys and fictional content in temporary directories. They never need live credentials. Set `PHP_BINARY` to a non-default PHP executable if needed. GitHub Actions tests PHP 8.2, 8.3, 8.4 and 8.5 plus Svelte rendering and editing/publishing through the dashboard. It does not deploy to any hosting account.

## Architecture and deployment

- `file-mode/`: dashboard, security and file-based publication.
- `src/`: standalone shared helpers; no ORM, database controller or database driver requirement.
- `public/assets/`: shared CMS assets with their third-party notices.
- `examples/demo/`: fictional template package, editable fields and theme.
- `examples/svelte-frontend/`: optional frontend consuming the same content contract over the local API.
- `data/`: generated per installation; never commit it.

See [deployment](docs/DEPLOYMENT.md), [frontend contract](docs/FRONTENDS.md), [security](SECURITY.md) and [dependency notices](THIRD_PARTY_NOTICES.md). The inherited MIT notice is preserved in LICENSE; keeping the repository private does not remove existing dependency or source licence obligations.

This is an initial extracted edition under testing, not a claim of complete security or universal hosting compatibility. Central billing, subscription enforcement and signed remote CMS updates are separate future work. Existing navigation features are not evidence of a completed update service.
