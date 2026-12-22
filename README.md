# Care CMS Static

[Visit the Care CMS website](https://timgumj.github.io/care-cms-static/) · [Features](https://timgumj.github.io/care-cms-static/features/) · [Documentation](https://timgumj.github.io/care-cms-static/docs/) · [Get started](https://timgumj.github.io/care-cms-static/get-started/)

Database-free editable websites. The PHP dashboard writes private JSON/files and publishes HTML; a frontend package defines the client design. No SQL server, SQLite database, Node server or build tools are required on the deployed PHP host.

This repository contains the shared CMS, a fictional demo and an optional SvelteKit frontend example. It does not contain a client website, installation accounts, password hashes, security keys, uploads or hosting credentials. The database edition and existing client installations remain separate.

## Install on your hosting

[Download the hosting installer](https://github.com/timgumj/care-cms-static/releases/latest)

1. Extract the installer in a new directory on PHP hosting and point your domain to its `public/` folder. Keep `app/` and `data/` outside every public web root.
2. Enable HTTPS and make the private `data/` folder writable by PHP.
3. Open your domain, retrieve the one-time code from `data/installation-code.txt` in your hosting file manager, and follow the setup screen.

The ZIP includes [installation instructions](INSTALLATION.txt). See the [deployment guide](docs/DEPLOYMENT.md) for requirements, troubleshooting, backups and email setup. No database, Node.js or Composer is required on the host. Apache requires rewrite and `.htaccess` support; other servers need equivalent configuration.

## About Care CMS

Start with the [review guide](docs/REVIEW_GUIDE.md) for a short path through the architecture, code and regression tests. Care CMS combines a shared visual editor, account-level permissions, private file storage and published releases, with optional Events, Announcements and multilingual website plugins. VITA provides fictional German/English pages for testing; no client content is required.

```mermaid
flowchart LR
    Editor[Visual editor] --> Validation[Permissions and version checks]
    Validation --> Drafts[Private file storage]
    Drafts --> Publish[Published release]
    Publish --> Website[Client website]
    Publish --> API[Read-only content API]
```

Care CMS is available under the [MIT licence](LICENSE), with separate terms for third-party components. See [licensing](docs/LICENSING.md) and [contributing](CONTRIBUTING.md). GitHub Actions checks code and installation behaviour without deploying client sites.

## Requirements

- A maintained PHP 8.2–8.5 patch release. PHP 8.4 is the recommended test baseline. PHP 8.2 support must be reviewed before its security support ends.
- PHP extensions: ctype, curl, DOM, Fileinfo, GD/WebP, iconv, mbstring, OpenSSL and ZipArchive with AES support.
- Composer locally or in CI. Deployed hosting packages include dependencies.
- Node 24 locally/in CI to prepare self-hosted editor assets, run browser checks or build the optional SvelteKit example. Hosting does not need Node.

## Run locally from source

For a browser-based hosting installation, use the reusable installer ZIP described in the [deployment guide](docs/DEPLOYMENT.md). No database, server-side Node or server-side Composer is required.

1. Run `composer install --no-plugins --no-scripts`.
2. Run `npm ci` and `npm run build:assets` to prepare the self-hosted visual editor from its locked dependency.
3. Run `php bin/install.php --username=YOUR-USERNAME --password-stdin`. Enter your own password on the next line and press Enter. Input comes from standard input; use a private terminal because standard input is not masked. No default password is supplied or logged. Use a password of 12–72 bytes. The default install is a clean site with one home page; add `--starter=vita` for the bilingual VITA example, or switch it on and off later under **Starter pack** in the dashboard.
4. Run `php -S 127.0.0.1:8080 -t public public/index.php`.
5. Open `http://127.0.0.1:8080/manage/` and sign in with your chosen details. If you selected VITA, its bilingual website is at `/` and `/en/`.

VITA is an optional starter with fictional German and English content. Replace the legal examples and connect real providers before a client launch. Use `--starter=demo` to install the small independent-frontend test fixture instead.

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
- `examples/vita/`: optional VITA design and bilingual starter content; no database starter service is required.
- `examples/svelte-frontend/`: optional frontend consuming the same content contract over the local API.
- `data/`: generated per installation; never commit it.

See [deployment](docs/DEPLOYMENT.md), [frontend contract](docs/FRONTENDS.md), [security](SECURITY.md) and [dependency notices](THIRD_PARTY_NOTICES.md). The inherited MIT notice is preserved in LICENSE.

See [product consolidation](docs/PRODUCT-CONSOLIDATION.md) for the combined capabilities, provider setup, session settings and the public/private media boundary.

This is an initial extracted edition under testing, not a claim of complete security or universal hosting compatibility. Central billing, subscription enforcement and signed remote CMS updates are separate future work. Existing navigation features are not evidence of a completed update service.

Page editing now supports a complete-page content view with inline text and media replacement, with per-account text/image, link, designer, metadata, shared-content and publication permissions. See [Page editing access](docs/PAGE-EDITING-ACCESS.md).

## Business plugins

Use **Plugins** to turn on features and configure contact forms, bookings, newsletters, cookie consent, Google services, and AI or frontend connections. Events and Announcements can also be selected during installation. Deactivation preserves saved settings and data. [Plugin setup and architecture](docs/PLUGINS.md)

## Editing, languages and AI

- **Visual editing:** pages, posts and events open directly in their editor. Use the content library, nested page outline, rich text/source switch, responsive visibility and scoped styles. Personal editing-tool choices apply immediately; account permissions remain enforced.
- **Content details:** define reusable typed fields, groups, repeatable items, media collections and linked content. Required fields are checked on publication. [Field guide](docs/CONTENT-DETAILS.md)
- **Website languages:** enable the multilingual plugin, choose a default and optional second language, then create linked translations from the content list. VITA starts with German and English. Dashboard language is independent and supports English, German, Spanish, French, Arabic and Simplified Chinese. [Languages](docs/LANGUAGES.md)
- **Menu:** create named menus, nest items by dragging, edit short navigation labels and assign menus by language, location or page. [Navigation](docs/NAVIGATION.md)
- **Site layouts:** assign shared headers, content layouts and footers to pages, posts, events or groups. VITA includes homepage, blog and other-page layouts for each starter language. [Layouts](docs/SITE-LAYOUTS.md)
- **AI editing and publishing:** Plugins → Connect AI creates a private editing key. Keys save drafts by default. Enable **Allow publishing** and **Save access** for a connection that should publish when instructed. Validation, version conflicts and publication rules still apply. [AI contract](docs/FRONTENDS.md)

For the full editor and new-feature checks after building assets, run `npm run build:studio`, `npm run test:ai-connection` and `npm run test:extended`. Dashboard translation coverage is checked with `python tests/admin-language-coverage.py`. GitHub Actions also runs the existing editor regressions and the PHP 8.2–8.5 matrix. These tests use disposable installations and never publish the local preview or a client site.
