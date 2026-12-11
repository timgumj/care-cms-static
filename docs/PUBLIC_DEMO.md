# VITA demonstration deployment

The intended demonstration address is `https://care-demo.zorawebdesign.com/`. Do not describe it as live until installation, HTTPS, restrictions and isolation have been verified there.

GitHub Pages is static hosting and cannot execute the PHP backend. Use it only for a public presentation that links to this PHP deployment. The full source repository remains private; individually invited employers can use the review guide without receiving production credentials.

The public demo must use fictional VITA content and a dedicated private data directory, separate from the installer, the portfolio website and all client installations. Visitors should be able to edit content and try the shared builder, while account management, integrations, secrets, exports, hosting settings and other administration remain server-restricted with an **Admin Only** explanation.

The implemented `PublicDemo` mode creates a separate random private VITA workspace for every visitor. Click **Enter demo** at `/demo/`; no shared password is published. Workspaces expire after two hours and are cleaned when another visitor enters. Starting again creates a fresh workspace. Limit: 20 active workspaces; hosting should also impose disk and request limits. Outgoing mail, uploads, permanent deletion, APIs and live integrations are disabled. Demo credentials and runtime data must not be committed.

## Local review

Run `START-VITA-DEMO.cmd` or `php bin/serve-demo.php` from the repository. Open `http://127.0.0.1:8062/demo/`. It uses a separate fictional `data/demo-local` baseline and never changes the ordinary CMS installation. The local Zora `/care-cms-demo/` route opens this same address.

## Dedicated PHP host

Install the single installer into a **new empty** website directory on the selected subdomain, choosing the VITA starter. Only its `public/` directory may be the document root; keep `app/` and `data/` private. Enable HTTPS. After installation add `'publicDemo'=>true` to the private `app/file-mode/config.php` array and keep `'discourageIndexing'=>true`. Do not enable this on client installations or an existing site. Leave email/integration credentials unset.

Verify `/demo/`, editing/publishing, isolation in a second browser, reset, and direct 403 responses on `/manage/accounts/`, `/manage/connect/`, `/manage/plugins/` and `/api/v1/schema/`. The public entry is `/demo/`, not the private installation administrator account. Run `npm run test:public-demo` before deploying updates. Update application code/assets without overwriting runtime `data/`.

The Zora demo should launch the same maintained demo implementation rather than maintain another outdated copy of the CMS. Changes to the Zora website are reviewed separately from Care CMS source changes; a source pull request does not deploy the portfolio website.
