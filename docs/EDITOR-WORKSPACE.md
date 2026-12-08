# Shared page and article workspace

Every supported page and article uses `studio/PageBuilder.svelte` through the same `/manage/builder/{id}/` routes. Existing edit links, including old content/design links, resolve to this shared editor. New pages use it automatically. Page content, images and templates do not need individual UI migrations. Generated booking/archive screens and protected framework integrations retain their dedicated workflows.

## Layout

The shared toolbar contains device simulation, Preview, Save and its additional actions, Open saved changes, fullscreen and Exit. Page/post title, the editable permalink and description appear above the canvas. Title and description use the existing metadata fields without rewriting the visible H1 or separate SEO title. Permalink changes use the existing page path and are applied on publication with redirects. See CARE-OPTIONS.md. Existing account permissions determine whether metadata can be edited.

The canvas has no editor padding or grey surround. Desktop uses its available width; tablet/mobile keep simulated device widths on white. Workspace height is measured from its actual position to the viewport bottom. The slim left rail stays visible; the expanded structure, module, settings or Workspace panel opens on the right, with independent scrolling down to the viewport bottom. Actual website spacing inside the preview is preserved.

## Workspace

Open **Workspace** from the left rail. **My workspace** is a personal tool preference applying across every page/article. **Basic: text and images** hides layout and design tools while retaining existing text/image editing, Save, saved-page viewing and Exit. Full tools restores tools allowed by the account. Preferences are stored per account in the private `profiles.json` file; they do not change page content or grant permissions.

Administrators also see **Client access**. Select an existing editor account, choose restrictions and explicitly save. This narrows its existing account permissions across all pages; it does not change passwords, roles, publishing rights or permission to create/write blog posts. Existing accounts inherit their current tools until restrictions are explicitly saved. The independent switches cover movement, module creation/duplication/removal, advanced design, text formatting, image appearance and reusable layouts.

Client restrictions are stored in the existing private `team.json`. `Workspace.php` validates structural changes as well as styling and image overrides; `EditorAccess.php` continues to enforce existing account content and publishing rights. Preview, save, recovered drafts and layout operations check current permissions. Layout-based creation is blocked when layouts are disabled. Hidden controls are not the access boundary. A user's preferred Full tools view cannot override account restrictions.

The authenticated `/manage/workspace/` API only returns a user's own preferences and effective tools. Administrators receive a minimal editor-account list without credentials. Writes require CSRF tokens, strict boolean options, existing file locks and version checks. Stale preferences/access changes must be reloaded before saving. Changing workspace preferences preserves unsaved page content; changed server policy rejects disallowed saves without silently discarding the draft.

## Verification

- `php tests/workspace.php`: account isolation, persistence, conflicts, module/style/format/image restrictions and layout storage enforcement.
- `npm run test:workspace`: metadata, geometry, device toolbar, right panel, cross-page/blog preferences, client restrictions and CSRF.
- `npm run test:all-pages`: every installed page/article uses the same editor through every edit-link variant.
- `npm run test:editor-interface`: native dragging, contextual controls, rich text, saved-draft viewing, reusable layouts, fullscreen return and image controls.

Changes are developed locally; these commands do not deploy client sites.
