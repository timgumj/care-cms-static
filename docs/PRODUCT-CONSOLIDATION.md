# Care CMS Static product consolidation

This edition consolidates the reusable features of the Womb & Heart file-based deployment and the Baldauf application. Baldauf's deployed application remains database-backed; its database services, entities, credentials and client records were not imported. Existing client installations are untouched.

## Included capabilities

| Area | Consolidated behaviour |
| --- | --- |
| Default website | Original fictional VITA presentation, 28 German/English pages, consistent shared header/footer and published HTML. The minimal independent-frontend fixture remains available separately. |
| Backend | Existing current mint/yellow-green styling, Hanken typography, media tools, page actions and visible pencil edit shortcuts. |
| Guided editing | Bilingual quick guide after sign-in, reopen button, empty new page, approved drag-and-drop patterns, text/image tools, drafts and static publishing. Hero patterns now have a single two-column layout instead of nested duplicate grids. |
| Accounts | Existing administrator/editor boundaries, individual accounts, invitations, SMTP delivery hooks, avatars, single-use activation and authenticator/recovery-code protection. |
| Sessions | Private JSON limits at Settings → Sign-in duration. Default inactivity 30 minutes and maximum 8 hours; administrator changes require their password. Session cookies are isolated per installation. Each person has an independent session. |
| Announcements | One published announcement configuration per language, with links, details dialogs and optional automatic first-session display. Both template-based frontends and VITA use the same renderer. |
| Newsletter | Optional Kit form configuration under Plugins, fields inside the page/popup, required separate newsletter checkbox, retry without losing input, and distinct received/confirmed pages. Disabled by default. |
| Cookie consent | Reusable Iubenda configuration under Plugins, public IDs, policy URL, theme colour, English/German labels and early external-frame blocking. Existing theme-owned adapters are preserved unless the shared adapter is explicitly chosen. Disabled by default. |
| Images | Higher-detail upload processing up to 3,840 px within existing byte/pixel/memory limits, higher-quality large WebP variants, accurate srcset descriptors, no upscaling, original aspect ratios and existing crop/focus controls. Existing already-downscaled images must be re-uploaded from a better source to gain detail. |
| Audio | Explicit public M4A/MP3 uploads via Media library → Manage audio, stable links without login, range/HEAD/206/416 streaming, quotas and inclusion in encrypted backups/hosting packages. |
| SEO | Shared titles, description, canonical, social metadata and structured data; bilingual sitemap; funnel pages excluded from indexing; staging noindex remains the default. Production indexing follows the configured publication policy. |
| Recovery | Existing encrypted backups, release rollback, media mappings, optimistic content versions and locked/atomic file writes are retained. |

## Editor and media parity

Womb & Heart's file-based backend is the reference for shared controls, fonts and the full media library; Baldauf contributes additional editing behaviour. Existing VITA HTML pages and new drag-and-drop pages use the page builder, while independently templated sites retain the connected editor. Selecting text or an image exposes its pencil action in the top tools row. Builder selection lines are black; pencil, hero-edit and pattern controls use `#E2F755`. These editor colours do not alter the published website palette.

The image chooser now reuses the full library in a same-origin dialog rather than a reduced second implementation. It exposes uploads, search/filter/list views, file metadata, alternate text, downloads, crop/focal-position settings, WebP copies, replacement links and administrator deletion. Bundled starter files are protected and visibly explained; newly uploaded files remain deletable according to the existing role and usage checks. The browser check exercises pencil edits on existing VITA content and a new pattern, upload, metadata saving, cropping, image selection and deletion before verifying published output.

In the media library, creating a WebP copy from an image's details leaves the original unchanged. Bulk **Optimize as WebP** requires confirmation and updates published website references; WebP, SVG and GIF files are skipped.

## Newsletter setup

1. Publish signup, registration-received, email-confirmed and privacy pages for each content language. VITA already supplies examples at `/newsletter/`, `/newsletter/received/`, `/newsletter/confirmed/` and their `/en/` equivalents.
2. Under Plugins → Newsletter enter the numeric public Kit form ID and choose the matching paths. This ID is public; do not enter a private API token.
3. Keep the required newsletter checkbox. An optional Kit custom field key can send its `yes` value to a field already created in Kit. The browser checkbox alone does not establish a provider-side consent audit record; review the provider's final consent configuration and wording for the actual client.
4. Configure double opt-in in Kit. After form submission the website opens the received page; Kit's confirmation email must point to the confirmed page. The CMS does not verify a subscriber merely because someone visits that URL.
5. A homepage popup contains the actual fields. Its title, introduction, button and newsletter-consent wording can be edited per language in the CMS. With marketing-consent gating enabled, it waits for the CMP's `care:consent` event (`detail.marketing`) or its Iubenda consent cookie. Withdrawal closes it. Cookie consent never ticks the separate newsletter checkbox. Configure the client's Iubenda IDs under Plugins → Cookie consent before enabling a gated popup. VITA contains no client IDs.

For another frontend, keep its design and place a `div.care-newsletter-form` on the selected signup page. The form styling inherits theme colours. The core contains no client copy, domain or form ID. Only the enabled signup/popup pages receive the Kit connection permission in CSP. Tests mock Kit; they never subscribe a real person or send a marketing email.

When upgrading an older theme, use one newsletter implementation at a time; do not enable a second popup alongside a theme-owned signup script. Existing theme-owned consent adapters are retained for compatibility; the new settings screen deliberately selects the shared adapter. Provider-side legal configuration and production email-confirmation redirects still belong to the client's provider account.

## Mail and booking

Keep operational mail separate from Kit. Existing account notifications use private `CARE_ACCOUNT_MAILER_DSN` and `LOGIN_MAIL_FROM` settings. Support has its own existing recipient configuration. Do not commit credentials or invent a production sender. The dashboard reports missing configuration rather than claiming delivery. Use an isolated SMTP test service before client handover, then verify actual delivery with an authorized mailbox.

Booking delegates to a configured HTTPS provider (for example a practice's booking service). It does not create an appointment/patient database or pretend that a demonstration calendar is a real booking system.

## Public audio and storage

The media library toolbar links to Manage audio and, where permitted, Manage image replacements. The public-audio screen requires explicit confirmation that the file may be shared publicly. Files stay physically outside the document root; the public streaming route exposes only validated audio filenames. A stable link and `noindex` do not make a file confidential. Private attachments remain separate.

The application accepts M4A/MP3 up to 64 MB, subject to the PHP host's upload and post limits and the site's storage quota. Set suitable hosting limits before uploading long recordings. Audio survives packaging and encrypted backups. No real client recording is distributed with the product.

## Local checks and boundaries

Run the existing regression, HTTP, hosting and distribution checks plus `php tests/product.php`, `php tests/mail.php` and `npm run test:product`. The product browser check uses an isolated random account, real pattern dragging/publishing, mocked provider responses and a synthetic audio-range fixture. An optional `CARE_TEST_AUDIO` path additionally tests a real local M4A upload; the recording is never committed. The SMTP test accepts mail only into a local loopback sink and verifies truthful failure handling. No live credentials are required.

This is a local consolidation under testing. Subscription billing, a central client portal, licence enforcement, signed remote updates, extra newsletter providers and confidential medical scheduling remain separate product work. Passing these checks is not a claim that every host, provider configuration or security scenario has been covered.
