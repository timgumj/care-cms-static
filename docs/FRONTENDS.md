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
- **Guardrails:** the API cannot write; frontends may only show declared fields and must not hard-code editable content or call `/manage/`.
- **AI tools:** the Connect page generates ready-to-paste instructions built from the live schema ("Copy AI instructions"), and a **Check frontend** form scans an uploaded source ZIP for `/manage/` calls, write requests, unknown endpoints, hard-coded keys and unknown fields. It does not detect hard-coded text.

## AI editing API

The AI editing API is separate from the read-only frontend API. An administrator creates and revokes editing keys under **Connect frontend**. Each key allows direct creation and publication without an approval step. Give it only to trusted tools, keep it out of browser code and public files, and revoke it if compromised. Browser-origin requests are rejected; the tool must be able to make server-side HTTP requests.

Send `Authorization: Bearer <AI editing key>` over HTTPS. `GET /api/ai/v1/` returns the operations, examples and builder catalog. The supported operations are:

- `GET /api/ai/v1/pages/`: list editable pages and articles, including drafts.
- `POST /api/ai/v1/pages/`: create a draft with JSON `title`, optional `slug`, `locale` (`en-AT` or `de-AT`) and `kind` (`page` or `article`).
- `GET /api/ai/v1/pages/{id}/`: read the current page, builder document and original sources.
- `POST /api/ai/v1/pages/{id}/`: send JSON `version`, `fields`, optional `document` and boolean `publish`. The fields may include `title`, `seoTitle`, `description`, `path`, `category`, `featuredImage`, `featuredAlt` and article custom `fields`. `publish: true` publishes immediately. A stale version returns 409: reread the page instead of overwriting newer edits.
- `GET /api/ai/v1/library/` and `POST /api/ai/v1/library/`: read and save builder patterns and shared blog templates, or assign a published template as the default. Send the current library `version`; the operation examples are in the API root.

Builder documents are validated using the same rules as the dashboard. Existing source references must come from the page or library; images must already be in the media library. This API does not upload media, manage menus, create categories or custom-field definitions, or deploy arbitrary frontend code. Writes are recorded in the private AI audit log; page revisions and published releases use the existing CMS history. Maintain separate backups.

Required custom fields are checked against the final saved values before publishing, including partial API updates that omit the custom-fields property. Incomplete values can be saved as drafts. Changing an article's category also applies the destination category's requirements. A category cannot be deleted if it is the last category assigned to a custom field: first reassign or remove that field, or explicitly make it available to all articles in the field editor. Bulk category deletion follows the same rule.
