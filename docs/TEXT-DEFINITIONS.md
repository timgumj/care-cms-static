# Shared Care text definitions — first implementation

`resources/editor/text-definitions.json` is the authoritative, versioned metadata for Heading and Paragraph types, semantic tags, typography defaults and controls, device names, input limits and permissions. It is internal product metadata; clients continue to edit visually and do not edit JSON files.

## Consumers

- `App\Service\TextDefinitions` loads and validates the contract and validates structured text typography.
- The existing module catalogue references the registered heading/paragraph types and uses their semantic heading contexts and established import limit.
- The Svelte studio generates its typography controls from this file, clones defaults for every new text element, and uses the same device names, tags and limits as PHP. Shared box ranges are also read here by both sides.
- Full-page HTML content bindings identify existing headings and paragraphs through their ancestor tags, without converting or restyling the HTML. The existing permission check reads the registered content permission.
- The full HTML designer receives the same metadata through its authenticated page head and uses the registered heading tags, new-block labels, font choices and typography ranges. Client content mode still locks design controls.
- Hosting packages include the resources and the existing project LICENSE file.

Existing style values and the separate length limits for structured studio text (2,500), module imports (5,000) and full-page fields (20,000) are preserved. No existing draft or client page is automatically rewritten by this change. Theme CSS remains responsible for appearance; missing local overrides still inherit the site's design. This does not claim that existing HTML pages have been migrated into the experimental structured Svelte builder.

## Further work

Image, button and section definitions can be consolidated later, one type at a time. Breaking schema changes will need explicit versioned migrations. This first step does not introduce a generic plugin loader or executable schemas.

## Provenance and licensing

These definitions and their loader are original Care implementation based on Care's existing values and workflows. No Grav source files, themes or dependencies were added in this change. Grav's blueprint concept was discussed as an architectural reference. Existing Care and third-party dependency licenses remain applicable and unchanged. Future third-party code reuse must retain the notices required by its own license; renaming or restyling copied code is not a substitute for compliance.
