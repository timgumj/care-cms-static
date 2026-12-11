# Optional business features

Care CMS has one installer and a shared editor. Bundled first-party plugins add business-specific features without adding another database or editor.

## Set up a client

Select **Events** and/or **Announcements** during browser installation, or leave both unchecked. Afterwards an administrator can use **Plugins** to activate or deactivate either feature. Client editing permissions are still controlled under Accounts and Workspace; activating a plugin does not grant administrator permissions.

- **Events** adds an Events menu, creation screen, featured-image controls, date/time/venue/link fields and public listings. The description and event details share one central scrollbar. Dates and times appear on separate lines; links use an outlined button above media. Configure the time format under Settings → General. Events leave the upcoming list after their closing date and time in the site's configured time zone (Vienna by default), or at the end of the day when no closing time is entered. An open listing checks for ended events every 15 seconds.
- **Announcements** adds the existing multilingual homepage notices and optional first-visit popups. Its configuration and notice content are retained when deactivated.

The Events plugin creates `/events/` for the default/single-language site and `/en/events/` when English is a second language. Do not reuse these reserved listing addresses for another page. Add listing links to the site's navigation using Menus. A conflicting existing page is reported rather than overwritten. New events use the Events category; administrators can create child categories under it for their own archive sections. Existing event categories, including industry-specific exhibition/residency categories, are retained on migration.

## Deactivation and updates

Deactivation removes the feature's navigation, editing routes and public output; Events pages are removed from the current published output and public Content API. Events, images, drafts and announcement settings remain in private storage. Reactivation restores them without recreating the content. Permanent deletion remains an explicit Trash operation.

Old installations retain their existing announcements and event features until an administrator changes their selection. Activation migrations are idempotent and do not publish unrelated drafts. The registry records a plugin version and schema version in the site's private configuration. A release must not downgrade an unsupported newer schema. Updates replace application code and bundled plugins while preserving `data/`, uploads and private hosting configuration.

CLI examples:

```sh
php bin/install.php --username=owner@example.com --password-stdin --starter=vita --plugins=events,announcements
php bin/install.php --username=owner@example.com --password-stdin --starter=blank --plugins=none
```

Omitting `--plugins` on a new CLI installation leaves both features off. VITA itself is still optional and independent of these plugins.

## Extension contract

`plugins/<id>/Plugin.php` contains the bundled implementation. `CareFile\Plugins` is the trusted allowlist and lifecycle coordinator. Each bundled class supplies `manifest()` and an idempotent `install(array $site)` migration. Plugin-owned pages and fields carry ownership metadata; public rendering and editing access check the active state on the server. Events reuses the article storage, permission and builder services instead of implementing another editor.

Only bundled, reviewed PHP is loaded. There is no arbitrary plugin ZIP upload, marketplace or remote updater. Future first-party extensions should use this registry and the same permissions, version checks, rendering and installer inclusion rules.

Independent/headless frontends can read active event content and fields through the Content API. Their developer adapter is responsible for matching the custom frontend's event layout; activation does not rewrite a separate Svelte application.

Checks: `php tests/plugins.php`, `npm run test:plugins`, and `php tests/installer.php` cover lifecycle preservation, scheduling, disabled routes/schema, publishing, permissions and fresh installation choices.
