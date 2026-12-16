# Frontend package contract

The CMS and client design have separate lifecycles. A trusted developer provides a versioned site package; clients edit its declared fields, create pages from approved patterns and remove optional sections. Theme-owned HTML/CSS/JavaScript is trusted developer code and must not be accepted from unauthenticated uploads.

`examples/demo/site.php` demonstrates the JSON-compatible package structure: `id`, `version`, `templates`, `creationTemplates` and optional shared header/footer source. Each template declares its path, content kind, field schema, node tree, styles and scripts. No framework-specific client content belongs in the core repository.

Publishing renders the same contract into static HTML. Optional SvelteKit rendering consumes `/api/content/?path=/` from the PHP server. Draft requests use expiring signed parameters. The editor iframe and parent communicate with validated `postMessage` origins; never replace origin validation with `*`.

To preview the example with Svelte, run PHP on 127.0.0.1:8088 with `CARE_FRONTEND_ORIGIN=http://127.0.0.1:5175`, set `CARE_CMS_ORIGIN=http://127.0.0.1:8088` in the frontend's private environment and run its development server on port 5175. The production PHP/static deployment does not require a Node server.

Retained class names and field conventions provide compatibility with existing converted layouts. New themes should use the generic contract. This initial extraction does not promise that arbitrary React, Angular or WordPress themes become editable without an adapter or conversion step.

## Content API v1 (any frontend, including AI-built ones)

A read-only JSON API lets any frontend (a JavaScript framework, plain JS or an AI-generated site) read the published content. It is off by default. In **Plugins → Connect AI / frontend**, open **Advanced: connect a separate frontend** (`/manage/plugins/connect/`). Use the Content API card to switch it on, then create a frontend API key and configure browser access if needed. Developer details and the source ZIP checker are on the same screen. These settings do not install a frontend or test a live connection.

- **Keys:** create a key there; it is shown once and stored only as a hash. Send it as `Authorization: Bearer cck_…` (or `X-Api-Key`) from server-side code. Revoke it at any time.
- **Allowed origins:** browser requests that carry an `Origin` header are accepted only for origins on the allow-list, which also receive the CORS headers. Other origins get 403.
- **Endpoints (GET only; other methods get 405):**
  - `/api/v1/schema/` – templates, declared fields, locales, kinds and rules
  - `/api/v1/pages/?locale=&kind=` – page list
  - `/api/v1/pages/?path=/example/` – one page with its fields
  - `/api/v1/menus/` – navigation menus
  - Articles in the pages endpoints include `category` (a slug) and a `fields` object holding the custom post fields. The schema lists `categories` (with `parent`) and `customFields` (key, label, type, options, categories, required). Administrators define them under Articles > Custom fields; templates can bind a value with `field:<key>`.
- **Post lists and inquiries:** the Page Builder's *Latest blog posts* module can be limited to a category (including its sub-categories), filtered by a custom field value, and show chosen fields on each card. A blog template can contain an *inquiry* field that posts to `/inquiry/` on the CMS host. Messages are stored with their source under **Plugins → Contact forms**. Connect a recipient address there to receive [form notifications](DEPLOYMENT.md#contact-form-email). The endpoint uses a hidden honeypot field, a limit of 10 requests per minute per IP, and an origin check.
- **Rate limit:** 120 requests per minute per IP on `/api/v1/` (429 with `Retry-After`). The older `/api/content/` is limited to 300 per minute; it serves the same content as the published site, and drafts need signed links.
- **Guardrails:** the API cannot write and reads published snapshots only. Frontends use declared fields or the advertised builder/html representation; they must not hard-code editable content or call `/manage/`. Keep keys in private server-side environment configuration, out of browser bundles. Neither this API nor the source ZIP checker installs a frontend.
- **AI tools:** the Connect page generates ready-to-paste instructions built from the live schema ("Copy AI instructions"), and a **Check frontend** form scans an uploaded source ZIP for `/manage/` calls, write requests, unknown endpoints, hard-coded keys and unknown fields. It does not detect hard-coded text.

## AI editing API

For AI-built pages that remain visually editable, use this connection first. Keep VITA enabled. The read-only Content API serves a separate frontend; it does not grant editing access. Under **Plugins ? Connect AI / frontend**, create a named AI editing key and copy the instructions for a trusted tool capable of making server-side HTTP requests. Supply the key through that tool's private environment/secret settings, not a chat or frontend code. It is not a Google/OpenAI API key. Creating a key does not connect or test a tool, and no provider-specific integration is included.

Read the API root and the target page before editing. Save a draft (`publish: false`) while building. Each key defaults to draft access, including keys created before publication access existed. Administrators may enable **Allow publishing** for a key in Connect AI and save its access. The API root exposes `permissions.publish`; when true and the user asks to go live, the tool may save with `publish: true`. Disabling the checkbox removes publishing access on the next request without changing the key. A version conflict (409) still requires rereading and reconciling the latest document. Site-setting and key-management access remain unavailable through the AI API.

The AI editing API is separate from the read-only frontend API. An administrator creates and revokes editing keys under **Plugins ? Connect AI / frontend**. Keys can read site information and drafts and create or edit drafts; publishing-enabled keys can also publish supported content and layouts, so give them only to trusted tools and revoke them if compromised. Browser-origin requests are rejected. These limits apply only to this API; separate server, account or source-code credentials grant their own access.

Send `Authorization: Bearer <AI editing key>` over HTTPS. `GET /api/ai/v1/` returns the operations, examples and builder catalog. The supported operations are:

- `GET /api/ai/v1/pages/`: list editable pages and articles, including drafts.
- `POST /api/ai/v1/pages/`: create a draft with JSON `title`, optional `slug`, `locale` (`en-AT` or `de-AT`) and `kind` (`page` or `article`).
- `GET /api/ai/v1/pages/{id}/`: read the current page, builder document and original sources.
- `POST /api/ai/v1/pages/{id}/`: send JSON `version`, `fields`, optional `document` and `publish: false`. The fields may include `title`, `seoTitle`, `description`, `path`, `category`, `featuredImage`, `featuredAlt` and article custom `fields`. A stale version returns 409: reread the page instead of overwriting newer edits.
- `GET /api/ai/v1/library/` and `POST /api/ai/v1/library/`: read and save draft builder patterns and shared blog templates. Keys with publishing enabled may publish shared blog templates and assign a published default through `operation: default`. Draft-only keys cannot publish or assign templates. Deletion remains in the dashboard. Send the current library `version`; examples are in the API root.

Builder documents are validated using the same rules as the dashboard. Existing source references must come from the page or library; images must already be in the media library. This API does not upload media, manage menus, create categories or custom-field definitions, or deploy arbitrary frontend code. Writes are recorded in the private AI audit log; page revisions and published releases use the existing CMS history. Maintain separate backups.

Required custom fields are checked against the final saved values before publishing, including partial API updates that omit the custom-fields property. Incomplete values can be saved as drafts. Changing an article's category also applies the destination category's requirements. A category cannot be deleted if it is the last category assigned to a custom field: first reassign or remove that field, or explicitly make it available to all articles in the field editor. Bulk category deletion follows the same rule.

## VITA content discovery and visual editing

## Default homepage, language scope and global layout

`GET /api/ai/v1/site/` identifies `defaultHomepage` (the existing page at `/`), the site configuration `version`, enabled `languages`, homepage mode/selection and shared design. An AI tool should edit this existing homepage when asked to build the homepage. Creating an alternative homepage is optional; select it later in Reading. No translation should be created unless requested.

Site settings are read-only through this API. A person must change languages, homepage selection and shared design in Care CMS.

Reading offers German only, English only or both. Single-language sites need one homepage, use the existing `/` root and have no automatic language switcher. Existing other-language content is retained; the setting does not delete or translate it. Bilingual static-homepage mode requires a published homepage for each enabled language. Default template behavior remains available until an explicit selection is made.

Global header/footer endpoints are `GET/POST /api/ai/v1/layouts/{de-AT|en-AT}/{header|footer}/`. GET returns `version`, `document` and immutable `sources`. POST accepts `{version, document, publish: false, enabled?}`. Use one matching header/footer root and supported builder modules; arbitrary scripts, raw source replacements and unregistered media are rejected. A person must publish the draft in Care CMS. Published global parts replace the shared theme header/footer across all pages in that language, including template packages; drafts remain private. Module CSS identities are namespaced to avoid interfering with body styles. Do not copy shared headers/footers into individual page documents.

In Design, **Edit global header/footer** opens the same visual editor at `/manage/builder/care-global-{de|en}-{header|footer}/`. Shared design permissions are required; content-only users cannot access it. Save draft, preview saved changes and publish use the same validated global state as the AI connection. Page metadata fields are hidden for these shared parts. Existing theme-owned shared fields remain the fallback when no global builder override is published.

Tests: `php tests/site-layouts.php` checks the AI site/header/footer operations, default-homepage reuse, language modes, draft isolation, conflicts, validation and shared publication. The browser AI connection test also covers Reading controls and round-trip editing of an AI-created global header.

## Page data

List entries include `contentModel`. Fetch details by path; metadata lists do not contain the body. `contentModel: builder` returns `entry.builder.document` (the same node tree the visual editor uses) and `entry.builder.sources` (only immutable sources referenced by this published document). Text is in text nodes; element `props` hold supported overrides such as image `src`/`alt` and link `href`; original theme attributes are resolved through each node's `source`. Styles, image focus, responsive boxes and layout remain on the nodes. An unmodified VITA page is imported through the shared PageBuilder loader; no per-page conversion or disabling VITA is needed.

The schema's `contentModels` explains template/builder/html representations, `pageModels` lists published page paths and their models, and `builder` supplies module and text-control catalogs. An empty `templates` object means no declared-field templates, not no editable content. Template pages retain `fields`/`templateData`. Non-builder booking/archive pages expose authored `contentHtml`, not the complete dynamically generated UI.

A builder document describes the editable body, not a standalone theme. A separate frontend must implement compatible node/style/source rendering and supply appropriate theme assets. Locked HTML widgets remain theme-owned. Header/footer shells, booking, forms, sliders and third-party integrations do not automatically become arbitrary Svelte components. Build and test a developer adapter for those features; a read-only key does not install or deploy a frontend.

Regression coverage: `php tests/vita-ai-connection.php` tests discovery, draft isolation, AI/visual round trips, publication, conflicts and key separation; `php tests/vita-ai-connection.php --template` checks existing field-template compatibility. `npm run test:ai-connection` opens a VITA AI draft in the actual browser editor, edits and saves it, then verifies publication and reopening.

## AI publishing access

In Plugins → Connect AI, enable **Allow publishing** when creating a key, or enable it beside an existing key and choose **Save access**. The permission is stored per key, separately from its private token. Existing keys do not gain publication access automatically. This capability publishes content on the CMS website; it does not deploy an unrelated frontend application or provision hosting.

Publishing-enabled keys can use `publish:true` when saving pages, articles/events, global headers/footers and assigned layout areas. Shared blog templates may be published and assigned through the library endpoint. Assigned layout rules and their saved areas are applied with `POST /api/ai/v1/site-layouts/` and `{version,operation:"publish"}`. This applies current saved layout drafts; it does not publish other page drafts. The API root includes these live actions only for authorized keys.

All normal validation, required fields, source preservation, version conflicts, account restrictions, release history and audit logging remain active. AI requests cannot enable their own publishing permission, alter site settings or delete saved layouts. Disabling publication or revoking a key takes effect on its next request. New installs and VITA use the same permission system; there is no starter-specific override.

Checks: `php tests/ai-publishing.php` covers both permission levels, frontend results, shared layouts, blog assignment, downgrade and revocation. Existing draft-only API checks remain applicable.
