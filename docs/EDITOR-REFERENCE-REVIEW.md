# Care editor interaction review

Reviewed an existing reference visual editor in Chrome, read-only. No content fields, design values, media selections or visibility settings were changed; no Save or Publish action was used.

## Observed workflows and Care adaptations

- **Reusable content:** layout discovery separates starting layouts and saved content. Care now offers a searchable Content library, filters for sections and layouts, structural previews and explicit insertion/replacement actions. Saved content remains an independent copy; replacing a draft still requires confirmation.
- **Page navigation:** the outline follows selection and exposes containers and their contents. Care retains its own outline, automatically opens a selected container’s child list, and adds a containing-group action to the canvas tools.
- **On-page editing:** reviewed the offering cards, their paragraphs, images and buttons. A click selects content while contextual controls identify its scope. Care retains a single black hover outline and toolbar; the insertion panel now identifies where new content will go. Image settings show a full-image preview and filename before replacement or crop controls.
- **Rows and columns:** parent navigation and child selection avoid hunting through nested content. Care adds small column-choice diagrams using the existing grid model. Changing the number of columns preserves all content and supports Undo.
- **Shared design:** inspected the variables and preset browsers, their search/group hierarchy and save controls. Care keeps its smaller set of website defaults rather than importing a full preset engine. Its colour overview, readable values and typography preview make these defaults easier to understand. Publishing is disabled until values change; discard reloads the saved defaults, and feedback stays by the action buttons.
- **Editor preferences:** the reference exposes visibility choices for tools. Care’s Editing tools panel has searchable controls, clear basic/full choices, immediate application and automatic personal preference saving. Existing account restrictions still apply.

## Terminology and scope

Care uses **blocks**, **Editing tools**, **Page outline** and **Content library** in its editor. Stored document properties, API contracts and permission keys are unchanged, preserving existing VITA content and AI integrations. All added labels use the existing six-language backend catalogs. No client content, proprietary code, graphics or wording was imported. Global header/footer/theme-builder workflows are outside this change.

## Verification

Production build; browser checks for content-library search/filter/reuse, draft Undo, parent navigation, column selection, site-style discard, immediate tool toggles, image settings, text source editing and save/reload; translation coverage and existing editor regressions.

## Editor presentation defaults

Page, article and event editors open fullscreen. The lime **Return to normal view** button remains readable on hover, and **Exit** is a text action. Left-side tools share the 320px desktop panel width; Wireframe is docked beside the live canvas and selecting an entry focuses its content. On smaller screens the panel follows the existing overlay behaviour. The Save menu always uses white text on black, including hover/focus.

The shared permalink control appears for new and existing content. It edits only a local path, keeps the domain fixed, supports OK/Cancel, and preserves an explicit first-save address. Homepage URLs remain fixed by the existing routing rule and explain their disabled Edit control. Existing role restrictions, collision checks and language-prefix validation remain in force.
