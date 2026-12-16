# Content details

Care CMS uses one field system for pages, posts and events. Setup is under Content details in the Content menu. The existing field keys and scalar values remain compatible. The new controls use Care’s white surfaces, gray borders, black text and shared icons. No external field-editor service or third-party CMS runtime is required.

## Set up

Choose a short text, text area, number, date, time or another input, or start with Practice hours, Common questions or Practice contact details. Select the content types where it appears and optionally limit it to categories. Detail panels contain named child values; Repeatable items let editors add, remove, collapse and reorder records. Each record has the same six-mark handle as the visual editor. Arrow keys move a focused handle; dragging shows one insertion line.

Use Show when relevant to depend on a sibling value. Conditions cannot refer to missing fields or form a loop. Hidden fields keep their saved values and do not impose publication requirements. Drafts may omit required values; provided values must always have valid types. Publication checks required children and event start/end order too. Changing an existing field definition validates stored values before replacing its definition.

Configure limits, help and a placeholder. Numeric inputs accept minimum, maximum and interval settings; text inputs accept character limits; collections accept an item limit. A field key is stable. Choice values are stable keys while displayed labels can be translated separately. Names and help can also be supplied in the six supported dashboard languages.

## Edit and display

Open Page details or the post/event details panel. These controls are shared by both editors. Website link can select an existing page or accept a safe URL. Connected content stores record IDs and maintains ordering. Internal references resolve the current permalink and the linked translation in the visitor’s language. Removed or unpublished targets do not render links on the published frontend.

Image controls select existing library assets. Image collections support ordering and localized media metadata. Existing page image focus/crop controls remain in the image Design panel. Download links accept public HTTPS addresses; private attachments remain private. Tables, keyword lists, multi-choice inputs, date periods and shared country/currency/timezone lists are available too. Shared language choices come only from the languages enabled for that website.

A designer places custom-value output from Content details in the editor’s Add content panel. This inserts a field binding, not copied text. Existing placement and styling remain unchanged unless the designer adds it. Text is escaped, line breaks are retained, and compound values render accessible lists, definition lists or tables.

## Languages and publication

Values are independent per translated page by default. Keep this value the same in translations is an explicit, whole-field setting, useful for dates, prices and capacity. A draft save synchronizes linked translation drafts only. Publishing synchronizes that field in already-published translations without publishing their other draft content. A group/repeatable field shares the complete value when enabled. Shared updates increment the affected draft versions so another open editor detects a conflict.

The VITA installer and starter activation include three reusable definitions. An idempotent local migration adds missing definitions to existing VITA sites without changing page text, values or output placement. It backs up the existing workspace before the migration. Customized definitions with an existing key are kept. Starter deactivation removes untouched starter definitions; editing one converts it into an independent definition.

## API

The existing AI contract exposes full customFields definitions, fieldOptions and fieldRules. Write values through POST /api/ai/v1/pages/{id}/ with the current version, publish:false and fields.fields. Schema management stays in the dashboard. The same validation and account restrictions apply. Publishing requires Allow publishing on the connection key and an explicit publish:true request; other keys remain draft-only.

Existing scalar types retain string values. details stores an object; items stores an ordered array of objects. related stores an ordered array of content IDs; link accepts content:ID or a URL. gallery, files, multiple, list and tags store arrays. table stores arrays of cell arrays. date_span stores {start,end}. Fields without shared:true remain independently editable in translations.

The published content API exposes customValues on every page, retaining the existing fields property for articles and the separate fields shape for theme templates. It reads published snapshots only. Declared custom values can be placed in builder documents through {type:"binding",binding:"field:key",id:"unique-id"}; arbitrary title/content layout bindings remain restricted to templates.

## Validation

- PHP: tests/content-details.php, tests/content-details-api.php, tests/categories-fields.php.
- Browser: npm run test:content-details; existing events-editor-browser.cjs.
- Translations: tests/admin-language-coverage.py includes the shared control and its configuration screen.
