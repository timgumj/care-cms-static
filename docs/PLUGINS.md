# Plugins

Care CMS has one installer and a shared editor. Bundled first-party plugins add business-specific features without adding another database or editor.

## Set up a client

The dashboard's **Plugins** screen is the place to turn optional features on or off and open their settings. **Setup needed** means the plugin is active and needs a provider, connection, or other configuration before it can work. Select **Events** and/or **Announcements** during browser installation if the site already needs them. Access to plugin settings is controlled by the administrator role.

- **Events** adds an Events menu, creation screen, featured-image controls, date/time/venue/link fields and public listings. The description and event details share one central scrollbar. Dates and times appear on separate lines; links use an outlined button above media. Configure the time format under Settings → General. Events remain visible as full cards after their closing date/time until an editor unpublishes or trashes them. Automatic movement into exhibition/residency archive lists belongs to Eva’s custom frontend and is not included in this general plugin.
- **Announcements** adds the existing multilingual homepage notices and optional first-visit popups. Its configuration and notice content are retained when deactivated.
- **Contact forms** is active for new installations. Open its inbox to add a notification recipient and send a test email.
- **Online booking**, **Newsletter signup**, and **Cookie consent** have their own setup screens for the booking provider, Kit form, and Iubenda IDs.
- **Multilingual website** shows Languages when enabled. Choose one default and an optional second website language. VITA uses German/English; dashboard language remains separate. [Language setup](LANGUAGES.md)
- **Connected services** includes Google Sheets exports, Google Maps, Google Fonts, AI and independent frontends, and support-ticket email.

The Events plugin creates `/events/` for the default/single-language site and `/<language-code>/events/` for the configured second language. Do not reuse these reserved listing addresses for another page. Add listing links to the site's navigation using Menus. A conflicting existing page is reported rather than overwritten. New events use the Events category; administrators can create child categories under it for organizing their events. Existing event categories, including industry-specific exhibition/residency categories, are retained on migration.

## Deactivation and updates

Deactivation pauses the feature and keeps its settings, connections, and data. For example, deactivating Contact forms removes the public forms while retaining the inbox. Deactivating Events hides its public pages and API content while keeping the events available for reactivation.

Old installations retain their provider settings and existing plugin state. The earlier Integrations and Add-ons pages link to the new hub, and the Google OAuth callback URL remains valid. Activation migrations are idempotent and do not publish unrelated drafts. The registry records a plugin version and schema version in the site's private configuration. Updates replace application code and bundled plugins while preserving `data/`, uploads and private hosting configuration.

CLI examples:

```sh
php bin/install.php --username=owner@example.com --password-stdin --starter=vita --plugins=events,announcements
php bin/install.php --username=owner@example.com --password-stdin --starter=blank --plugins=none
```

Omitting `--plugins` on a new CLI installation leaves both features off. VITA itself is still optional and independent of these plugins.

## Extension contract

`CareFile\Plugins` is the trusted allowlist and lifecycle coordinator. Plugins with their own content migrations, such as Events, supply `manifest()` and an idempotent `install(array $site)` in `plugins/<id>/Plugin.php`. Integration plugins use the existing core services. Public output and editing routes check the active state on the server.

Only bundled, reviewed PHP is loaded. There is no arbitrary plugin ZIP upload, marketplace or remote updater. Future first-party extensions should use this registry and the same permissions, version checks, rendering and installer inclusion rules.

Independent/headless frontends can read active event content and fields through the Content API. Their developer adapter is responsible for matching the custom frontend's event layout; activation does not rewrite a separate Svelte application.

Checks: `php tests/plugins.php`, `npm run test:plugins`, and `php tests/installer.php` cover lifecycle preservation, date/time fields, disabled routes/schema, publishing, permissions and fresh installation choices.

## Event fields

Events → Add event opens the visual editor directly, with all eight fields below the description: `event_start_date`,
`event_opening_date`, `event_date` (closing date), `event_start_time` (opening time),
`event_end_time`, `event_location`, `event_address`, and `event_website`.
Date and time controls use native pickers. Drafts may be incomplete; publishing
requires the closing date. These keys remain compatible with imported Eva content.

The visual editor retains a three-column details grid below the description inside
the central scrolling area, with featured-image controls in the right inspector.
Plugin-owned fields apply to every event category, including categories added later.
The standard listing shows start, opening (when different), and closing dates with
separate time lines. Existing custom field labels, values, category names and media
are preserved by activation migrations.

`node tests/events-editor-browser.cjs` checks creation, field persistence, editing,
publishing and frontend date output using a disposable VITA site.

## Direct content creation

Add Page, Add Event and layout-based article creation open the visual editor directly.
Ordinary Add Article opens the writing editor directly. There is no separate title,
slug or language setup screen. Website languages come from the Languages plugin setup.

Visual creation uses a private working entry. Reopening Add for the same unsaved
kind/layout reuses it; it stays out of content lists and public releases. The first
successful save generates a unique URL from the title and turns it into a normal
draft (or publishes it only when Publish is chosen). Existing page URLs stay editable
through the normal editor controls. Layouts can still be opened from the library or
selected within the visual editor.

Check: `node tests/direct-editor-browser.cjs`.
