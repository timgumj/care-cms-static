# Complete-page content editing and account access

Local changes only; no client hosting or repositories are deployed by this feature.

## Use it

From Pages or Articles choose Edit. Every supported existing or new page/article now opens the same shared visual editor, including old content/design edit links. Account permissions determine the available tools. The complete existing page is rendered; no replacement hero/section sample is generated. Booking/archive pages and protected integrations without a safe page adapter retain their dedicated workflows. See [Editor Workspace](EDITOR-WORKSPACE.md) for the current layout, personal preferences and administrator-controlled client restrictions.

Click text directly in the page to type, select an image to choose a replacement from the current media library, then Save draft or Save changes. Save reloads a mapped HTML page so its bindings stay in sync after edits that add/remove an empty text node. The same saved HTML and normal static publication are used. Inline markers are preview-only and are never saved. Image drag-and-drop stays disabled in the experimental studio, as requested.

## Roles and per-user switches

Existing Editor accounts default to text changes, image/alt changes and publishing edited content. Link destinations, layout/modules/styles, page/SEO settings and shared header/footer fields are locked. In Users → Edit account → Page editing access, choose Text and images only or Full designer access, or set each checkbox individually. Changes apply on subsequent requests without recreating the account. The main owner remains a full administrator; existing owner credentials are unchanged.

The controls govern page editing, not all administration features. Access to team management, integrations and global administration still uses the existing administrator role. Designer permission can be granted to a team editor without granting access to team accounts or private integrations. The experimental two-page sample remains separate; actual Pages and Articles share the production editor for administrators and clients.

## Enforcement

The server checks the current account on saves, recovered drafts and previews. Restricted HTML editing preserves the existing tag tree, classes, styles, structural attributes and link destinations. Only enabled content fields may differ; connected theme fields also use their schema and shared-field rules. Publishing can be disabled independently. Page creation/trashing, publication switches and quick settings edits are unavailable to restricted users. Client restrictions are not based on hidden controls alone.

`ContentMap` binds existing HTML text nodes, images and links for authenticated previews, then applies validated field values to the original HTML. Field IDs are relative to the current saved version, and optimistic version checks prevent stale overwrites. The connected package preview also supports inline text on its existing fields. The original designer remains available for supported full design changes; arbitrary framework templates are not converted into a new nested builder.

## Validation

`php tests/editor-access.php` checks role defaults, account switches, text/image changes, unsafe structural changes, metadata/link locks and draft-only access. `npm run test:editing` tests the real full VITA page, inline typing, media selection, draft/publish, clean public HTML, forged save requests, other pages and live permission changes. Existing CMS regression and HTTP tests remain applicable.
