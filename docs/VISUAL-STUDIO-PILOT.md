# Local Svelte visual studio pilot

This opt-in experiment uses the existing CMS sign-in, media library, CSRF checks and full designer permissions. It never replaces normal page content or the current VITA publication. Its private draft and immutable two-page releases live under `dataRoot/visual-pilot/`. All pilot URLs are noindex. No client deployment is changed.

## Try it

With a local VITA installation in `data/vita-preview`, run `npm run build:studio` once and `npm run start:studio`. The launcher starts PHP on 127.0.0.1:8060 and an authenticated local rendering service on 127.0.0.1:8061. Use your existing local account at `/manage/visual-pilot/`. Keep the launcher running. The normal preview on a different port can remain open.

Select a section in the canvas or layers. Edit content, use the media library, change column balance and image side, reorder/duplicate/remove sections, or insert one of three patterns. Slider slides have individual content controls. Global design and header/footer controls update both Home and About. Drafts autosave; Publish activates the complete two-page snapshot. The public pilot is `/pilot-site/` and `/pilot-site/about/`.

## Independent modules

A section or slide stores one ordered list of heading/paragraph, image and button modules. Each module has its own identity, column, content and responsive box settings. Existing image/button fields are upgraded once, preserving their source, label, link and box styling. Migration is idempotent and never re-adds a module that has been moved or deleted. Existing published releases are not rewritten.

Use the Modules panel to add headings, paragraphs, images and buttons. Select any module to duplicate, remove, move with arrows, choose a column or choose another section as its destination. Text and buttons can be dragged on the canvas or by their selected module handle. Image drag-and-drop is disabled at the user’s request; use image controls, column selection and move buttons instead. Insertion guides work for text and buttons, between modules and in empty columns. Moving transfers the module rather than making a second copy, and duplicate creates a separate identity. Button labels support inline editing; image controls use the existing media library and alt text. Module links and image sources are validated by the server, and editors can change content but cannot change module order or column placement.

The global header/footer and the slider navigation remain part of their shared templates/components. This pilot provides two section columns and an introductory area for sliders, rather than arbitrary nested layout trees.

## Individual text elements

Click a heading or paragraph directly in the canvas, or select it in the Text elements list. Duplicate, remove and move that element without duplicating its section. Add Heading and Paragraph insert independent elements in the selected section or slide. Slider introduction text has its own area selector.

Administrators can choose semantic H1–H6 or paragraph independently from visual size, font family, weight, alignment, colour, line height and space below. Desktop, tablet and mobile sizes have separate fields; blank inherits the broader size or website default. Reset to website typography removes local overrides. Available font families are the installed Hanken Grotesk, Georgia and Arial; arbitrary font uploads are not part of this pilot. Avoid multiple H1 headings on a normal page.

Existing title and description fields are migrated without losing their text. Editors can update element text but cannot add, remove, reorder or restyle elements. Individual text settings are saved in the draft and rendered by the same component in preview and published pages. These controls apply to independent modules inside the three pilot section types, not arbitrary nested layout trees.

## Inline text editing

Headings and paragraphs are editable directly in the canvas for administrators and editors. Click and type; the inspector updates as you type. Text autosaves while the cursor stays in place. Click outside or use Ctrl/Cmd+Enter to finish. Escape restores the value from the start of that edit. A finished inline edit is one workspace undo step; native keyboard undo while typing remains available. Pasted content is plain text, and composition input is committed after composition finishes. The inspector still provides typography and spacing controls. Inline markup never becomes stored HTML or executable content, and editing controls are absent from published pages.

## Module drop feedback

When dragging a text or button module, the canvas shows dashed insertion guides at valid boundaries, including before the first heading, between blocks and after the last block. Hovering over the upper/lower half of a block selects the nearest boundary; the active line is highlighted with a Drop element here label. Empty text areas also accept drops. A module's own unchanged positions are excluded. Guides are overlays, so starting a drag does not push the page around. Releasing inserts at that boundary, and dropping or cancelling removes the guides. No guides appear in published pages. Drag state is shared between the CMS panel and its same-origin preview, and remains limited to administrator editing.

## Module spacing and position

The Spacing tab selects the whole section, column container, text column, selected text element, image or button. Each target has desktop/tablet/mobile margins and padding on all four sides, percentage width, pixel maximum width, minimum height, horizontal position, background, border colour/width, radius, opacity and visibility. The column container additionally has a column gap. Text-only full-width sections are available in Layout.

Blank values inherit from the broader device and then the original theme. Reset affects only the chosen target and device. Horizontal position uses automatic margins; choose Inherit / use margins to use explicit left/right margin values instead. Visibility inherits down to smaller devices and can be overridden with Visible. The normal document flow is retained to avoid fixed coordinates breaking small screens. Width and margins still need sensible combined values; preview each device before publication.

Margins are outside the target; padding is inside. Text's previous Space below is its default bottom margin and is overridden by an explicit bottom margin in Spacing. Image radius clips the image. Existing drafts receive missing module settings without changing their content or the current published release. Server validation rejects unknown fields, unsafe colours and out-of-range values. Editors cannot forge layout or spacing changes through the save API.

## Architecture

`examples/svelte-frontend/studio/Page.svelte` is the single website renderer. The editor uses it in an isolated same-origin frame so dashboard CSS cannot change website styling. Selection and draft updates use origin- and sender-checked messages. The interactive preview and published hydrated Svelte page use the same component. Compiled website assets are served by PHP.

Publishing sends a validated snapshot to the loopback Node renderer with a timestamped HMAC. The renderer returns server-rendered HTML with compiled Svelte hydration assets. PHP writes a complete release before switching its current pointer, and refuses activation if a newer draft was saved meanwhile. A renderer failure preserves the previous public release. Public pages remain available without the renderer; only publishing needs it. No browser token or account details are sent to the renderer.

The host still needs no database. This local process is a proof of the publishing boundary, not a deployed remote build service. Production package signing, remote rendering, service monitoring, off-site recovery and unattended deployment remain future work.

## Deliberate limits

- English pilot workspace; existing CMS screens retain their language options.
- Two sample pages and three component types: hero, image/text and slider.
- Grid balance and alignment controls; not a full flexbox or arbitrary nested-layout editor yet.
- Shared colours, font family, body size, section spacing and header/footer content. Full theme-template assignment, style presets, global modules and article templates are not implemented here.
- Sections and text use native drag handles and layer-list drop targets. Text can move between section content areas; a destination selector and up/down controls remain available for keyboard/touch use. Patterns can be dragged from the layer palette onto an existing section to insert before it. This is flow-based reordering, not absolute positioning.
- Entrance effects use a small native animation implementation, not GSAP. Reduced-motion handling is included. This does not claim GSAP integration.
- The experimental studio requires full designer permissions. Restricted clients edit actual pages through the complete-page content editor; Users exposes the page-editing permission switches.
- Draft files and pilot releases are separate from existing backup/export support; use only fictional local content in this experiment.
- Source editing requires rebuilding the pilot assets. Client content changes do not require manual build commands.

## Checks

`php tests/studio.php` validates data, permissions, safe links/images, conflict handling and default feature gating. After `npm run build:studio`, `npm run test:studio` exercises real Svelte editing, media selection, patterns, section movement, global changes, live slider behaviour, static publishing, mobile layout and preservation of the last release when the renderer stops. It uses a temporary installation and random accounts, not live client data.
