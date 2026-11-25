# Frontend package contract

The CMS and client design have separate lifecycles. A trusted developer provides a versioned site package; clients edit its declared fields, create pages from approved patterns and remove optional sections. Theme-owned HTML/CSS/JavaScript is trusted developer code and must not be accepted from unauthenticated uploads.

`examples/demo/site.php` demonstrates the JSON-compatible package structure: `id`, `version`, `templates`, `creationTemplates` and optional shared header/footer source. Each template declares its path, content kind, field schema, node tree, styles and scripts. No framework-specific client content belongs in the core repository.

Publishing renders the same contract into static HTML. Optional SvelteKit rendering consumes `/api/content/?path=/` from the PHP server. Draft requests use expiring signed parameters. The editor iframe and parent communicate with validated `postMessage` origins; never replace origin validation with `*`.

To preview the example with Svelte, run PHP on 127.0.0.1:8088 with `CARE_FRONTEND_ORIGIN=http://127.0.0.1:5175`, set `CARE_CMS_ORIGIN=http://127.0.0.1:8088` in the frontend's private environment and run its development server on port 5175. The production PHP/static deployment does not require a Node server.

Retained class names and field conventions provide compatibility with existing converted layouts. New themes should use the generic contract. This initial extraction does not promise that arbitrary React, Angular or WordPress themes become editable without an adapter or conversion step.
