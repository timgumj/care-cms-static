# Frontend package contract

The CMS and client design have separate lifecycles. A trusted developer provides a versioned site package; clients edit its declared fields, create pages from approved patterns and remove optional sections. Theme-owned HTML/CSS/JavaScript is trusted developer code and must not be accepted from unauthenticated uploads.

`examples/demo/site.php` demonstrates the JSON-compatible package structure: `id`, `version`, `templates`, `creationTemplates` and optional shared header/footer source. Each template declares its path, content kind, field schema, node tree, styles and scripts. No framework-specific client content belongs in the core repository.

Publishing renders the same contract into static HTML. Optional SvelteKit rendering consumes `/api/content/?path=/` from the PHP server. Draft requests use expiring signed parameters. The editor iframe and parent communicate with validated `postMessage` origins; never replace origin validation with `*`.

To preview the example with Svelte, run PHP on 127.0.0.1:8088 with `CARE_FRONTEND_ORIGIN=http://127.0.0.1:5175`, set `CARE_CMS_ORIGIN=http://127.0.0.1:8088` in the frontend's private environment and run its development server on port 5175. The production PHP/static deployment does not require a Node server.

Retained class names and field conventions provide compatibility with existing converted layouts. New themes should use the generic contract. This initial extraction does not promise that arbitrary React, Angular or WordPress themes become editable without an adapter or conversion step.

## Content API v1 (any frontend, including AI-built ones)

A read-only JSON API lets any frontend (a JavaScript framework, plain JS or an AI-generated site) read the published content. It is off by default and is configured by an administrator in the dashboard under **Connect frontend** (`/manage/connect/`).

- **Keys:** create a key there; it is shown once and stored only as a hash. Send it as `Authorization: Bearer cck_…` (or `X-Api-Key`) from server-side code. Revoke it at any time.
- **Allowed origins:** browser requests that carry an `Origin` header are accepted only for origins on the allow-list, which also receive the CORS headers. Other origins get 403.
- **Endpoints (GET only; other methods get 405):**
  - `/api/v1/schema/` – templates, declared fields, locales, kinds and rules
  - `/api/v1/pages/?locale=&kind=` – page list
  - `/api/v1/pages/?path=/example/` – one page with its fields
  - `/api/v1/menus/` – navigation menus
  - Articles in the pages endpoints include `category` (a slug) and a `fields` object holding the custom post fields. The schema lists `categories` (with `parent`) and `customFields` (key, label, type, options, categories, required). Administrators define them under Articles > Custom fields; templates can bind a value with `field:<key>`.
- **Post lists and inquiries:** the Page Builder's *Latest blog posts* module can be limited to a category (including its sub-categories), filtered by a custom field value, and show chosen fields on each card. A blog template can contain the *inquiry* field: a form (orm.care-inquiry) that posts to /inquiry/ on the CMS host. Inquiries are stored with the post they came from, listed under Articles > Inquiries, and emailed to the address set there when the installation has mail settings. Spam protection: hidden honeypot field, 10 requests per minute per IP, same-host origin check.
- **Rate limit:** 120 requests per minute per IP on `/api/v1/` (429 with `Retry-After`). The older `/api/content/` is limited to 300 per minute; it serves the same content as the published site, and drafts need signed links.
- **Guardrails:** the API cannot write and reads published snapshots only. Frontends use declared fields or the advertised builder/html representation; they must not hard-code editable content or call `/manage/`. Keep keys in private server-side environment configuration, out of browser bundles. Neither this API nor the source ZIP checker installs a frontend.
- **AI tools:** the Connect page generates ready-to-paste instructions built from the live schema ("Copy AI instructions"), and a **Check frontend** form scans an uploaded source ZIP for `/manage/` calls, write requests, unknown endpoints, hard-coded keys and unknown fields. It does not detect hard-coded text.

## AI editing API

For AI-built pages that remain visually editable, use this connection first. Keep VITA enabled. The read-only Content API serves a separate frontend; it does not grant editing access. In **Connect frontend**, copy **AI editing instructions** and create a separately named AI editing key for your trusted coding tool. Supply it privately through that tool's environment/secret settings. It is not a Google/OpenAI API key and it does not require MCP.

Read the API root and the target page before editing. Prototype on one draft (`publish: false`), reopen it in the visual editor and verify the result. Publish only when requested. A version conflict (409) means reread and reconcile the latest document. The generated prompt follows this workflow, but the key itself grants publication rights; it is not a restricted draft-only credential.

The AI editing API is separate from the read-only frontend API. An administrator creates and revokes editing keys under **Connect frontend**. Each key allows direct creation and publication without an approval step. Give it only to trusted tools, keep it out of browser code and public files, and revoke it if compromised. Browser-origin requests are rejected; the tool must be able to make server-side HTTP requests.

Send `Authorization: Bearer <AI editing key>` over HTTPS. `GET /api/ai/v1/` returns the operations, examples and builder catalog. The supported operations are:

- `GET /api/ai/v1/pages/`: list editable pages and articles, including drafts.
- `POST /api/ai/v1/pages/`: create a draft with JSON `title`, optional `slug`, `locale` (`en-AT` or `de-AT`) and `kind` (`page` or `article`).
- `GET /api/ai/v1/pages/{id}/`: read the current page, builder document and original sources.
- `POST /api/ai/v1/pages/{id}/`: send JSON `version`, `fields`, optional `document` and boolean `publish`. The fields may include `title`, `seoTitle`, `description`, `path`, `category`, `featuredImage`, `featuredAlt` and article custom `fields`. `publish: true` publishes immediately. A stale version returns 409: reread the page instead of overwriting newer edits.
- `GET /api/ai/v1/library/` and `POST /api/ai/v1/library/`: read and save builder patterns and shared blog templates, or assign a published template as the default. Send the current library `version`; the operation examples are in the API root.

Builder documents are validated using the same rules as the dashboard. Existing source references must come from the page or library; images must already be in the media library. This API does not upload media, manage menus, create categories or custom-field definitions, or deploy arbitrary frontend code. Writes are recorded in the private AI audit log; page revisions and published releases use the existing CMS history. Maintain separate backups.

Required custom fields are checked against the final saved values before publishing, including partial API updates that omit the custom-fields property. Incomplete values can be saved as drafts. Changing an article's category also applies the destination category's requirements. A category cannot be deleted if it is the last category assigned to a custom field: first reassign or remove that field, or explicitly make it available to all articles in the field editor. Bulk category deletion follows the same rule.

## VITA content discovery and visual editing

## Default homepage, language scope and global layout

`GET /api/ai/v1/site/` identifies `defaultHomepage` (the existing page at `/`), the site configuration `version`, enabled `languages`, homepage mode/selection and shared design. An AI tool should edit this existing homepage when asked to build the homepage. Creating an alternative homepage is optional; select it later in Reading. No translation should be created unless requested.

`POST /api/ai/v1/site/` accepts `{version, fields, publish:true}`. Allowed fields are `name`, `tagline`, `languages` (`["de-AT"]`, `["en-AT"]`, or both), `homepage` (`theme` for the built-in homepage, `static`, or `posts`), `home_de`, `home_en`, and `design` (the shared PageBuilder design schema). These configuration changes are immediate; unlike page/layout documents, they do not have a draft mode. Version conflicts return 409. Other hosting, security, custom-code or integration settings cannot be changed through this endpoint.

Reading offers German only, English only or both. Single-language sites need one homepage, use the existing `/` root and have no automatic language switcher. Existing other-language content is retained; the setting does not delete or translate it. Bilingual static-homepage mode requires a published homepage for each enabled language. Default template behavior remains available until an explicit selection is made.

Global header/footer endpoints are `GET/POST /api/ai/v1/layouts/{de-AT|en-AT}/{header|footer}/`. GET returns `version`, `document` and immutable `sources`. POST accepts `{version, document, publish, enabled?}`. Use one matching header/footer root and supported builder modules; arbitrary scripts, raw source replacements and unregistered media are rejected. Published global parts replace the shared theme header/footer across all pages in that language, including template packages; drafts remain private. Module CSS identities are namespaced to avoid interfering with body styles. Do not copy shared headers/footers into individual page documents.

In Design, **Edit global header/footer** opens the same visual editor at `/manage/builder/care-global-{de|en}-{header|footer}/`. Shared design permissions are required; content-only users cannot access it. Save draft, preview saved changes and publish use the same validated global state as the AI connection. Page metadata fields are hidden for these shared parts. Existing theme-owned shared fields remain the fallback when no global builder override is published.

Tests: `php tests/site-layouts.php` checks the AI site/header/footer operations, default-homepage reuse, language modes, draft isolation, conflicts, validation and shared publication. The browser AI connection test also covers Reading controls and round-trip editing of an AI-created global header.

## Page data

List entries include `contentModel`. Fetch details by path; metadata lists do not contain the body. `contentModel: builder` returns `entry.builder.document` (the same node tree the visual editor uses) and `entry.builder.sources` (only immutable sources referenced by this published document). Text is in text nodes; element `props` hold supported overrides such as image `src`/`alt` and link `href`; original theme attributes are resolved through each node's `source`. Styles, image focus, responsive boxes and layout remain on the nodes. An unmodified VITA page is imported through the shared PageBuilder loader; no per-page conversion or disabling VITA is needed.

The schema's `contentModels` explains template/builder/html representations, `pageModels` lists published page paths and their models, and `builder` supplies module and text-control catalogs. An empty `templates` object means no declared-field templates, not no editable content. Template pages retain `fields`/`templateData`. Non-builder booking/archive pages expose authored `contentHtml`, not the complete dynamically generated UI.

A builder document describes the editable body, not a standalone theme. A separate frontend must implement compatible node/style/source rendering and supply appropriate theme assets. Locked HTML widgets remain theme-owned. Header/footer shells, booking, forms, sliders and third-party integrations do not automatically become arbitrary Svelte components. Build and test a developer adapter for those features; a read-only key does not install or deploy a frontend.

Regression coverage: `php tests/vita-ai-connection.php` tests discovery, draft isolation, AI/visual round trips, publication, conflicts and key separation; `php tests/vita-ai-connection.php --template` checks existing field-template compatibility. `npm run test:ai-connection` opens a VITA AI draft in the actual browser editor, edits and saves it, then verifies publication and reopening.
