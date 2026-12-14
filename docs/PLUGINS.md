# Plugins

Care CMS has one installer and a shared editor. Bundled first-party plugins add business-specific features without adding another database or editor.

## Set up a client

The dashboard's **Plugins** screen is the place to turn optional features on or off and open their settings. **Setup needed** means the plugin is active and needs a provider, connection, or other configuration before it can work. Select **Events** and/or **Announcements** during browser installation if the site already needs them. Access to plugin settings is controlled by the administrator role.

- **Events** adds an Events menu, creation screen, featured-image controls, date/time/venue/link fields and public listings. The description and event details share one central scrollbar. Dates and times appear on separate lines; links use an outlined button above media. Configure the time format under Settings → General. Events leave the upcoming list after their closing date and time in the site's configured time zone (Vienna by default), or at the end of the day when no closing time is entered. An open listing checks for ended events every 15 seconds.
- **Announcements** adds the existing multilingual homepage notices and optional first-visit popups. Its configuration and notice content are retained when deactivated.
- **Contact forms** is active for new installations. Open its inbox to add a notification recipient and send a test email.
- **Online booking**, **Newsletter signup**, and **Cookie consent** have their own setup screens for the booking provider, Kit form, and Iubenda IDs.
- **Connected services** includes Google Sheets exports, Google Maps, Google Fonts, AI and independent frontends, and support-ticket email.

The Events plugin creates `/events/` for the default/single-language site and `/en/events/` when English is a second language. Do not reuse these reserved listing addresses for another page. Add listing links to the site's navigation using Menus. A conflicting existing page is reported rather than overwritten. New events use the Events category; administrators can create child categories under it for their own archive sections. Existing event categories, including industry-specific exhibition/residency categories, are retained on migration.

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

Checks: `php tests/plugins.php`, `npm run test:plugins`, and `php tests/installer.php` cover lifecycle preservation, scheduling, disabled routes/schema, publishing, permissions and fresh installation choices.
