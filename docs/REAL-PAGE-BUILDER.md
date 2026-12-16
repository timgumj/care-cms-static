# Real pages, reusable patterns and dynamic blog layouts

This is a local evaluation. Enable `CARE_PAGE_BUILDER=1` or use the existing visual-studio launcher (`CARE_VISUAL_PILOT=1`), build with `npm run build:studio`, then open Pages → Edit. Designers open the new Svelte builder. Ordinary content accounts retain their existing editor until a designer first saves that page in the builder. Merely opening or previewing a page never changes its publication.

Unlike the two-page pilot, this builder uses real Store pages, versions, drafts, history, URLs, roles and immutable site releases. PHP renders publication. Hosting does not need Node. Editor assets must be built before packaging.

## Reuse

- **Page patterns** are independent full-page starting copies, selectable when creating a page.
- **Post content patterns** are independent article-body starting copies. They do not contain another post's identity, URL or publication state.
- **Section patterns** insert independent module groups. Editable node identities and anchor references are regenerated. Custom widgets cannot be duplicated within a page, where duplicate internal IDs could break behaviour.
- **Shared blog templates** supply layout and dynamic title, summary, category, date, featured image and body fields. Exactly one title and one body slot are required. Save a draft, publish the template, then explicitly activate it as the default. Changing a template draft does not change the live blog.
- Each post retains its own content and metadata. Publishing a template rebuilds the published snapshot, never unpublished article drafts. Deletion refuses the active default template.
- The latest-posts module reads published articles in the current page language at PHP render time, rather than copying a frozen set of cards.

## Compatibility boundaries

Original DOM tags, classes, attributes, ordering and media references are imported into immutable source records plus an editable module tree. Browser requests cannot manufacture source records or submit executable markup. Forms, SVG, scripts, video, picture, tables and embeds retain their original markup as protected custom components. Their internal editing remains in the existing integration/theme controls. The editing canvas removes scripts, event handlers and embedded frames and blocks submissions; custom interactions are assessed on the rendered website, not executed inside this editing canvas.

Connected themes need a main content region. Headers, footers, assets and theme runtime remain outside page editing. Whole-page patterns for connected custom themes are applied from the builder after creating a theme-compatible page; the generic creation form cannot guess custom dependencies. Existing connected-theme articles require a dedicated article-content adapter before a shared blog layout can safely replace their design. The default-template operation refuses incompatible articles. Theme-owned dynamic collection sections also need adapters before freely restructuring them; opening a DOM snapshot is not a universal framework migration.

Core modules are heading, paragraph, image, button, section, row, column, divider, spacer and latest posts. Controls include responsive typography and spacing, widths, gaps, borders, background, visibility, column counts, image proportions/focus and button variants. Blank values inherit original theme styling. Design now includes shared accent/background/text colours, installed body/heading fonts, paragraph line height, section spacing and H1–H6/paragraph sizes for desktop, tablet and mobile. Shared defaults publish through the existing settings version and release flow. Local module overrides take precedence. Shared header/footer settings remain in the same screen. Stock reusable section patterns include heroes, text, images, FAQs, services, notices and columns. New provider forms, arbitrary sliders and animation authoring still need dedicated definitions; existing custom versions are preserved.

## Safeguards

Page and library versions reject stale writes. Save and Publish are explicit, separate actions. Undo/redo and leave-page warnings protect unsaved work. Original source records stay with the page to support undo after a save. Server capability checks reject forged layout, link, metadata and shared-template changes. Sources, tags, properties, styles, nesting, text and total file sizes are bounded and validated. Template publication uses existing atomic release activation; site rollback includes its template snapshot. This does not claim that every possible custom theme or provider has been tested. Nothing in this work deploys to an existing client site.


## Client blog-author workflow

In Users, grant **Create and write blog posts (shared design stays locked)** independently of designer access. It is off by default for existing editors. Publication remains a separate permission. The author can create an article, choose an approved post-content pattern or start with a paragraph, edit post metadata and featured image, and add or rearrange basic article content. Typography, spacing, layout containers and shared templates remain locked. Existing complex body designs fall back to text/image editing rather than giving the author layout access. Custom connected-theme article creation remains in its approved theme workflow until an authoring adapter is available.

## Quick local test

1. Open Pages and Edit an existing VITA page. Change its text inline, replace an image, or use Design for device-specific settings. Save draft, inspect the published page, then Publish when satisfied.
2. In Patterns, enter a name and save the whole page. Create a new page and choose that reusable layout. This starts an independent unpublished copy.
3. For article reuse, save a post-content pattern. This provides starter body content, not copied post metadata.
4. In Patterns, create a blog template. Put the dynamic post title and content fields in the desired layout; optional fields include summary, category, date and featured image. Save, Publish template, then choose Use as shared blog design.
5. Create two articles with different text and featured images. They use the same published blog design while retaining separate content. A template draft stays private; publishing it updates the live design without publishing article drafts.

Automated checks: `php tests/page-builder.php`, `npm run test:page-builder`, the existing editor-access, HTTP, core CMS, hosting and syntax checks. Browser tests use isolated temporary installations and do not alter client accounts or live websites. The editor has been exercised in desktop/tablet/mobile preview modes; this is not a claim that every possible custom component or browser has been certified.


## Sample-builder controls now connected to real pages

The real-page editor uses the sample's typography/box controls and now also exposes:

- Palette dragging for text, buttons, rows, columns, sections and other non-image modules; dragging for reusable section patterns.
- Visible before/after insertion guides, empty-group targets, safe cross-column movement and cancellation without mutating content.
- A selected-module toolbar on the actual page: drag handle, edit, duplicate, move, remove and spacing shortcut. Clicking a text fragment selects its heading/paragraph/button module for these actions, rather than duplicating a raw DOM text node.
- Content, Layout, Spacing, Design and Patterns panels. Layout includes validated per-device grid/flex settings, column proportions, alignment and direction. Style includes the existing typography controls plus optional fade/rise entry effects.
- Native Care slider modules with slide selection, add/remove controls and independent content. One to twelve slides are supported. Existing project-specific sliders retain their custom adapters; native sliders do not claim to translate arbitrary third-party slider code.
- Clean current-draft preview, fullscreen editing, undo/redo across saves and optional draft autosave. Autosave keeps inline focus and tracks edits made during an earlier save. It never publishes automatically. Inline Escape restores the current edit's starting text; Ctrl/Cmd+Enter finishes editing.

Image dragging remains disabled by the user's earlier request. Use insertion, image replacement and movement controls. Limited accounts continue to see permitted content tools rather than the designer palette, layout controls or shared-template tools. Blog-author capabilities remain separate from designer access.

The local launcher now opens Pages, not the historical sample. Tests use actual pointer drags across the iframe, not only synthetic model reordering. Scripted checks cover invalid and cancelled targets, source-image drag lock, duplicate independence, server versions after undo, private draft autosave, native slider navigation and the absence of editor controls in clean preview.


### Module controls, editor navigation and whole-page layouts

Every editable module uses the same contextual hover toolbar. Only one toolbar is shown at a time: drag, settings and a More menu. Duplicate, movement, removal and spacing stay inside More. No module markers are shown on initial load. Images remain intentionally non-draggable and use the movement buttons. Restricted content editors see only the actions allowed by their account. These overlays never enter saved or published content.

Fullscreen has an always-visible **Return to workspace** bar that restores the CMS navigation. **Exit to dashboard** returns to the dashboard; unsaved drafts offer Save and exit, Leave without saving, or Continue editing. Saving a reusable layout does not publish or silently save the page itself.

Below **Save draft**, choose **Save page as layout** and enter a name. The authenticated **Pages → Layout library** (`/manage/layouts/`) lists saved whole-page and article starting layouts. **Use layout** opens Add page/article with that layout selected; the creation form also provides layout choice cards. Each copy receives a fresh identity, route and draft. Connected-theme layouts retain their original approved theme chrome. Removing a saved starting layout leaves all previously created pages intact. Shared blog designs and section patterns keep their separate workflows and permissions.

Validation: `node tests/builder-workflow-browser.cjs` exercises per-module duplication, fullscreen navigation, all three exit choices, layout saving, the library and independent drafts. `php tests/page-builder.php` also checks copying connected VITA layouts and deleting their saved pattern without deleting copied pages.

Existing content/image and legacy designer editors also expose the labelled Return to workspace control in fullscreen. Designer fullscreen is layered above the CMS toolbar so the return control cannot be covered. `node tests/editor-return-browser.cjs` exercises existing Home/About editors and the explicit designer view.


### One editor for existing pages

When the page builder is enabled, all supported page/article edit links use the real-page builder, including older `?mode=content` and `?mode=design` links and text/image-only accounts. No first save or separate per-page designer activation is required. Account permissions control available module actions inside that same UI. Restricted first edits are compared to a module tree imported by the server, so adoption cannot bypass structure locks. The CMS uses this UI for all 25 editable pages/articles in the current local VITA workspace; generated booking/blog-list screens retain their dedicated settings.

**Exit to dashboard** / **Zur Übersicht** is in the editor toolbar and fullscreen navigation. Unsaved changes retain Save and exit, Discard, or Continue choices. The dashboard destination is `/manage/`.

`tests/all-pages-builder-browser.cjs` enumerates every existing page/article in a fresh VITA installation plus an independently added page, checks all older edit URLs, opens each page to verify module drag/duplicate controls, and exits each editor to the dashboard. It also checks restricted first edits and blocked structural changes. Legacy-editor tests explicitly disable the new builder to test the fallback rather than bypassing the unified routes.


### Image position and presentation

Selecting an image opens the shared Content inspector on any real page. Image designers have the original full-image preview with a red focal-point marker (click, drag, or use arrow keys), nine focus presets, horizontal/vertical sliders, landscape/portrait proportions, fill/show-whole-image choices, approved display widths, left/centre/right alignment, colour/black-and-white/sepia/contrast styles, and Reset image appearance. Values start from the actual existing crop and no presentation override is written merely by selecting an image. Reset restores the existing design. Undo and draft/publish retain the same workflow. Text/image-only clients retain replacement and alternative text; presentation remains controlled by design permission.

Image presentation is validated by the PHP renderer and overrides original inline crop styles when explicitly changed. The chosen focal point persists into published HTML, without modifying the source image file. `tests/builder-image-browser.cjs` covers click/drag/keyboard focus, overrides of original important styles, layout/fit/filter, reset/undo and saved/public rendering.


### Compact editor workspace and save review

The page editor starts with a 48px icon rail and a clear canvas. Page sections, Add modules, Module settings and Patterns open a single expandable panel on the left. Selecting a module opens that same organized panel; closing it returns the space to the page preview. No per-module markers or empty-group hints are displayed until hovering/dragging. Hover tools have at most three primary actions, with additional actions in More. Images keep their previous non-draggable behaviour.

Save is now a split button. Save draft, Publish, Save page as layout and the layout library are in its arrow menu. Open saved changes opens the authenticated, last-saved draft in a clean new tab; it does not publish pending changes. After an explicit save a bottom confirmation provides the same new-tab link. Autosave stays quiet. Initial editor and canvas loading screens prevent unstyled content or editing markup from flashing before styles and editing controls are ready.

The built editor is also the default when starting PHP normally with its compiled assets present. Explicit `CARE_PAGE_BUILDER=0` retains the legacy fallback for compatibility testing. No client content or accounts are migrated on page load.

`tests/editor-interface-browser.cjs` exercises the compact workspace, hover-only menu, actual native module dragging, rich text, saved draft review, save options, confirmation, fullscreen return and image settings. `tests/all-pages-builder-browser.cjs` repeats contextual editing and dashboard exit across every existing VITA page/article plus an added page.


## Focused text and advanced editing

The page/post visual inspector follows the selected module, shows a short content preview and keeps its Content, Design and Advanced controls together. Hover tools use one outline and one compact toolbar labelled with the module type. The original theme, locked integrations and content permissions remain the source of truth.

The shared text editor offers **Visual** and **Text** modes in page modules and article writing. Text mode edits formatting HTML, not complete page layouts: paragraphs, headings, lists, emphasis, links and existing library images in article bodies. It rejects scripts, event handlers, layout/style attributes and unsafe links. Invalid source stays visible with an error and blocks saving. Merely switching modes preserves the document. Rich paragraphs retain explicit line breaks.

**Advanced** provides a small declarative contract rather than a general code builder:

- **Device visibility:** independent Desktop (>1100px), Tablet (621–1100px) and Mobile (≤620px) switches. Hidden content remains selectable in Layers. Existing inherited box visibility remains supported; setting the new switches explicitly replaces that inherited behaviour.
- **Identity & attributes:** existing element ID/title, additional CSS classes that preserve theme classes, and a limited set of accessibility/data attributes. Reserved builder attributes and executable attributes are rejected.
- **Custom CSS:** validated declarations scoped to the current element, with Desktop/Tablet/Mobile overrides. Smaller devices inherit larger-device declarations. No selectors, at-rules, imports, external URLs, arbitrary HTML or JavaScript. Supported properties and limits are in `resources/editor/advanced-definitions.json`.

The same `advanced` node object is exposed to AI through `catalog.advanced` and validated for previews, drafts, publishing and saved patterns. Example:

```json
{
  "advanced": {
    "classes": "practice-introduction",
    "attributes": {"aria-label": "About the practice", "data-topic": "practice"},
    "css": {"desktop": "max-width: 760px;", "mobile": "padding: 16px;"},
    "visibility": {"desktop": true, "tablet": true, "mobile": false}
  }
}
```

Advanced changes require design access and obey Workspace restrictions. Article content authors retain their shared design restrictions. AI editing defaults to drafts. Publishing is available only when an administrator enables Allow publishing for that connection key. These controls do not introduce a new global theme-builder workflow.
