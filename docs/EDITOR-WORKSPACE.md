# Shared page and article workspace

Every supported page and article uses `studio/PageBuilder.svelte` through the same `/manage/builder/{id}/` routes. Existing edit links, including old content/design links, resolve to this shared editor. New pages use it automatically. Page content, images and templates do not need individual UI migrations. Generated booking/archive screens and protected framework integrations retain their dedicated workflows.

## Layout

The shared toolbar contains device simulation, Preview, Save and its additional actions, Open saved changes, fullscreen and Exit. Page/post title, the editable permalink and description appear above the canvas. Title and description use the existing metadata fields without rewriting the visible H1 or separate SEO title. Permalink changes use the existing page path and are applied on publication with redirects. See CARE-OPTIONS.md. Existing account permissions determine whether metadata can be edited.

The canvas has no editor padding or grey surround. Desktop uses its available width; tablet/mobile keep simulated device widths on white. Workspace height is measured from its actual position to the viewport bottom. The slim left rail stays visible; Layers, module insertion, global styles, help and Workspace open on the left. The selected-module inspector opens independently on the right. Both sides scroll to the viewport bottom without moving the canvas. On narrow screens the left tools become a temporary overlay. Actual website spacing inside the preview is preserved.

## Workspace

Open **Workspace** from the left rail. **My workspace** is a personal tool preference applying across every page/article. **Basic: text and images** hides layout and design tools while retaining existing text/image editing, Save, saved-page viewing and Exit. Full tools restores tools allowed by the account. Toggles apply immediately and persist automatically in a serial save queue; changing tools rewires listeners in place without reloading the canvas. Preferences are stored per account in the private `profiles.json` file; they do not change page content or grant permissions.

Administrators also see **Client access**. Select an existing editor account, choose restrictions; changes persist automatically for that account. This narrows its existing account permissions across all pages; it does not change passwords, roles, publishing rights or permission to create/write blog posts. Existing accounts inherit their current tools until restrictions are explicitly saved. The independent switches cover movement, module creation/duplication/removal, advanced design, text formatting, image appearance and reusable layouts.

Client restrictions are stored in the existing private `team.json`. `Workspace.php` validates structural changes as well as styling and image overrides; `EditorAccess.php` continues to enforce existing account content and publishing rights. Preview, save, recovered drafts and layout operations check current permissions. Layout-based creation is blocked when layouts are disabled. Hidden controls are not the access boundary. A user's preferred Full tools view cannot override account restrictions.

The authenticated `/manage/workspace/` API only returns a user's own preferences and effective tools. Administrators receive a minimal editor-account list without credentials. Writes require CSRF tokens, strict boolean options, existing file locks and version checks. Stale preferences/access changes must be reloaded before saving. Changing workspace preferences preserves unsaved page content; changed server policy rejects disallowed saves without silently discarding the draft.

## Verification

- `php tests/workspace.php`: account isolation, persistence, conflicts, module/style/format/image restrictions and layout storage enforcement.
- `npm run test:workspace`: metadata, geometry, device toolbar, right panel, cross-page/blog preferences, client restrictions and CSRF.
- `npm run test:all-pages`: every installed page/article uses the same editor through every edit-link variant.
- `npm run test:editor-interface`: native dragging, contextual controls, rich text, saved-draft viewing, reusable layouts, fullscreen return and image controls.

Changes are developed locally; these commands do not deploy client sites.


## Shared inspector conventions

The product editor uses one contextual toolbar for the hovered module, rather than a toolbar on every element. Its primary actions are Drag, Settings, Duplicate, Delete, and More; image replacement takes the place of image dragging. Delete follows the existing confirmation and Undo workflow. A single black, pointer-transparent outline identifies the hovered module. Toolbar controls and outlines are editor overlays and never become page content.

The settings panel identifies the selected module first. **Location on page** expands its ancestor list, allowing a section or group to be selected without finding its edge on the canvas. Content hints describe the selection; the setting search links to applicable text, image, layout and spacing controls. Settings use consistent disclosure cards, visible chevrons, keyboard focus rings and a common inner gutter. Content, Design and Advanced form the three primary settings sections. Design separates Appearance, Layout and Spacing; Advanced holds motion settings. Responsive context identifies the device; empty values keep the existing inheritance rules. The image focal-point picker focuses without scrolling, so a pointer action cannot shift the chosen crop point.

Keep these controls in the shared editor and module-tool implementation. Do not copy their markup into individual page templates. New modules should reuse the same panel/card styles and account capability checks. Personal Workspace choices can hide tools but never grant account permissions. Basic client mode must hide Duplicate, Delete, layout and rearrangement actions as well as preventing them server-side.

The interaction model was informed by the public [Divi interface guide](https://help.elegantthemes.com/en/articles/12991185-divi-5-visual-builder-interface), [settings disclosure documentation](https://help.elegantthemes.com/en/articles/14332889-composable-settings-in-divi-5), and [responsive editor guide](https://help.elegantthemes.com/en/articles/13002269-responsive-editor-in-divi-5-visual-builder). Care's components, data format, permissions, and rendering remain its own implementation.


## Reference-led workspace

The page-name button toggles title, description and permalink. They remain visible when the editor first opens. Fullscreen uses the same compact toolbar with an explicit Return to workspace action. The slim SVG rail separates adding, Layers, selected-module settings, patterns, shared styles, wireframe, Workspace and help. Each icon has an accessible label and hover description.

Layers can remain open while editing a module. Search retains matching ancestors so content keeps its context; expanding/collapsing does not alter saved content. The Content inspector lists direct child modules with selection, duplication and deletion tools. Wireframe renders the same document tree, using the existing insert, drag/drop, duplicate, delete and Undo actions. It does not create an alternate page format. Image dragging and protected custom-widget restrictions remain unchanged.

The Global styles drawer edits the existing `builderDesign` colours, installed fonts, responsive type sizes and section spacing. Its explicit Publish global styles action uses `/manage/builder-design/`, checks administrator/shared-design/publishing access and CSRF, validates values, and rejects stale versions. It publishes only shared settings, never unfinished page drafts. Page-level overrides still take precedence. There is no separate arbitrary variable system or external font dependency.

Help is available without leaving the editor. Ctrl/Cmd+S saves a draft from both the page canvas and the settings panel. Settings sections support arrow-key navigation; image focusing does not scroll; layer navigation respects reduced-motion preferences.

The additional references are WordPress's [List View guidance](https://wordpress.org/documentation/article/list-view/), [Panel design guidelines](https://developer.wordpress.org/block-editor/reference-guides/components/panel/), and [keyboard navigation guidance](https://developer.wordpress.org/block-editor/reference-guides/components/navigable-container/). The public Gutenberg panel source was reviewed to understand its interaction conventions. No WordPress runtime, React component implementation, Divi source, or assets are copied into Care.

Run `npm run test:editor-workspace` for docking, searching, wireframe editing, keyboard draft saving, global-style validation/conflicts/CSRF, client access locks and narrow-screen layout. It is included in the repository's browser checks.


## Immediate basic mode and text tools

Workspace now offers individual controls for layers/navigation, wireframe, metadata, links, history, autosave, fullscreen, global styles, publishing, floating module tools, device previews and help, alongside the existing movement/module/design/formatting/image/layout controls. Basic: text and images turns these optional tools off while keeping content/image replacement, Save, Preview, Open saved changes, Workspace recovery and Exit. Client policies additionally enforce metadata, link, layout, formatting and publishing restrictions in storage; personal preferences never grant permissions. Older six-key preference submissions remain compatible and new options default to their existing account capability.

The rich-text toolbar uses shared SVG icons. It supports inline emphasis, subscript/superscript, safe links, lists, headings/quotes, indentation, dividers, alignment, explicit line breaks, special characters and clearing formatting. Block controls require design, module and movement access. When block formatting is used on a paragraph, Care promotes it to the internal richtext module; it never nests lists or headings inside a paragraph. Basic mode keeps the text editable without exposing those formatting tools.

Literal newlines inside text modules and repeated Enter presses are preserved in published output; whitespace used to indent the layout is not converted into breaks. Lists use Enter to add an item. Typography includes optional variable weight, letter spacing, casing, decoration, direction, hyphenation, wrapping, optical sizing, columns, shadows and stroke. These fields are validated by the shared text contract; old default styles stay unchanged. `npm run test:text-workspace` checks live toggles with zero iframe reloads, auto persistence, multiline text, lists, special characters and saved frontend typography.
