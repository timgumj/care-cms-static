# Care CMS Static

Database-free editable websites. The PHP dashboard writes private JSON/files and publishes HTML; a frontend package defines the client design. No SQL server, SQLite database, Node server or build tools are required on the deployed PHP host.

This repository contains the shared CMS, a fictional demo and an optional SvelteKit frontend example. It does not contain a client website, installation accounts, password hashes, security keys, uploads or hosting credentials. The database edition and existing client installations remain separate.

## For technical reviewers

Start with the [review guide](docs/REVIEW_GUIDE.md) for a short path through the architecture, code and regression tests. Care CMS combines a shared visual editor, account-level permissions, private file storage and published releases, with optional Events and Announcements plugins. VITA provides fictional German/English pages for testing; no client content is required.

```mermaid
flowchart LR
    Editor[Visual editor] --> Validation[Permissions and version checks]
    Validation --> Drafts[Private file storage]
    Drafts --> Publish[Published release]
    Publish --> Website[Client website]
    Publish --> API[Read-only content API]
```

This repository remains private for individually invited reviewers. Read [source access and licensing](docs/LICENSING.md) before sharing access: the existing MIT grant remains unchanged. Pull requests use the [review workflow](CONTRIBUTING.md); GitHub Actions checks code and installation behaviour without deploying client sites.

## Requirements

- A maintained PHP 8.2–8.5 patch release. PHP 8.4 is the recommended test baseline. PHP 8.2 support must be reviewed before its security support ends.
- PHP extensions: ctype, curl, DOM, Fileinfo, GD/WebP, iconv, mbstring, OpenSSL and ZipArchive with AES support.
- Composer locally or in CI. Deployed hosting packages include dependencies.
- Node 24 locally/in CI to prepare self-hosted editor assets, run browser checks or build the optional SvelteKit example. Hosting does not need Node.

## Install the local VITA product

For a browser-based hosting installation, use the reusable installer ZIP described in the [deployment guide](docs/DEPLOYMENT.md). No database, server-side Node or server-side Composer is required.

1. Run `composer install --no-plugins --no-scripts`.
2. Run `npm ci` and `npm run build:assets` to prepare the self-hosted visual editor from its locked dependency.
3. Run `php bin/install.php --username=YOUR-USERNAME --password-stdin`. Enter your own password on the next line and press Enter. Input comes from standard input; use a private terminal because standard input is not masked. No default password is supplied or logged. Use a password of 12–72 bytes. The default install is a clean site with one home page; add `--starter=vita` for the bilingual VITA example, or switch it on and off later under **Starter pack** in the dashboard.
4. Run `php -S 127.0.0.1:8080 -t public public/index.php`.
5. Open `http://127.0.0.1:8080/manage/` and sign in with your chosen details. The bilingual VITA website is at `/` and `/en/`.

VITA is the default starter: home, practice, services, service detail, contact, external booking, legal examples, blog and optional newsletter funnel pages in German and English. Its content and photographs are fictional starter material. Replace the legal examples and connect real providers before a client launch. Use `--starter=demo` to install the small independent-frontend test fixture instead.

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
- `examples/vita/`: default VITA design and bilingual starter content; no database starter service is required.
- `examples/svelte-frontend/`: optional frontend consuming the same content contract over the local API.
- `data/`: generated per installation; never commit it.

See [deployment](docs/DEPLOYMENT.md), [frontend contract](docs/FRONTENDS.md), [security](SECURITY.md) and [dependency notices](THIRD_PARTY_NOTICES.md). The inherited MIT notice is preserved in LICENSE; keeping the repository private does not remove existing dependency or source licence obligations.

See [product consolidation](docs/PRODUCT-CONSOLIDATION.md) for the combined capabilities, provider setup, session settings and the public/private media boundary.

This is an initial extracted edition under testing, not a claim of complete security or universal hosting compatibility. Central billing, subscription enforcement and signed remote CMS updates are separate future work. Existing navigation features are not evidence of a completed update service.

Page editing now supports a complete-page content view with inline text and media replacement, with per-account text/image, link, designer, metadata, shared-content and publication permissions. See [Page editing access](docs/PAGE-EDITING-ACCESS.md).

## Business plugins

Events and Announcements are optional bundled plugins, selected during installation or later under **Plugins**. Deactivating them preserves their data. See [plugin setup and architecture](docs/PLUGINS.md). The shared editor includes the consolidated event controls, stable scrolling, frontend Dashboard navigation, and confirmed Trash/restore workflow.
