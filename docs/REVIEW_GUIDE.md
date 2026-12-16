# Reviewing Care CMS

Care CMS is a PHP content platform for individually designed client websites. Editors work visually; the server stores content in private files and publishes the website without a database service. VITA is fictional bilingual sample content, separate from client work.

## A short technical tour

| Review area | Start here | What to look for |
| --- | --- | --- |
| Storage and publishing | [`Store.php`](../file-mode/src/Store.php) | Locked writes, optimistic version checks, drafts separated from published releases |
| Visual editing | [`PageBuilder.svelte`](../examples/svelte-frontend/studio/PageBuilder.svelte), [`PageBuilder.php`](../file-mode/src/PageBuilder.php) | Shared module model, responsive controls, inline editing and server validation |
| Business plugins | [`Plugins.php`](../file-mode/src/Plugins.php), [`plugins/`](../plugins/), [extension guide](PLUGINS.md) | Explicit activation, data preservation, versioned migrations and server-enforced access |
| Client permissions | [`EditorAccess.php`](../file-mode/src/EditorAccess.php), [`Workspace.php`](../file-mode/src/Workspace.php) | Account capabilities enforced beyond interface visibility |
| Content integration | [`ContentApi.php`](../file-mode/src/ContentApi.php), [`AiApi.php`](../file-mode/src/AiApi.php) | Read-only publication API separated from authenticated, version-checked editing |
| Distribution | [`build-installer.php`](../file-mode/bin/build-installer.php) | Hosting package includes dependencies but excludes installation accounts and private data |

The architecture deliberately keeps client layouts, CMS services and private runtime data separate. PHP hosting runs the application; Node is a development/build dependency, not a production server requirement.

## Read the evidence

- [`tests/plugins.php`](../tests/plugins.php): activation, disabled output, exact closing times, reactivation and draft preservation.
- [`tests/plugins-browser.cjs`](../tests/plugins-browser.cjs): actual editing/publishing and administrator-only controls in a browser.
- [`tests/editor-access.php`](../tests/editor-access.php): permission enforcement.
- [`tests/categories-fields.php`](../tests/categories-fields.php): category and required-field behaviour.
- [`tests/installer.php`](../tests/installer.php): ownership checks, a clean installation, VITA and plugin selections.
- [`tests/http.php`](../tests/http.php): routing and integration checks.

See the README for commands. Tests use fictional content, temporary storage and generated credentials. Automated checks provide evidence of these scenarios; they are not a claim of exhaustive security review or universal browser compatibility.

## Recent capabilities

- [Content details](CONTENT-DETAILS.md): typed values, nested groups, repeatable items, shared choices and validated frontend bindings.
- [Languages](LANGUAGES.md): independent dashboard translation and optional two-language websites, linked content and localized media.
- [Navigation](NAVIGATION.md): named menus, nested dragging, language/location/page assignments.
- [Site layouts](SITE-LAYOUTS.md): shared header/content/footer rules, VITA defaults and draft/application separation.
- [AI contract](FRONTENDS.md): per-key publication access with immediate downgrade/revocation and version checks. `tests/ai-publishing.php` and `tests/ai-publishing-browser.cjs` verify both permission levels.

## Access and demonstrations

The source is available under the MIT licence. No client or production credentials are needed to review or test it.

The public VITA demonstration is a separate PHP deployment. Its public editor must not be a production administrator account. See [demo deployment](PUBLIC_DEMO.md). GitHub Pages can present screenshots or documentation, but cannot execute this PHP backend.

The licensing terms are in [`LICENSE`](../LICENSE), with inherited notices in [`THIRD_PARTY_NOTICES.md`](../THIRD_PARTY_NOTICES.md).
