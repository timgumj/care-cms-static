# Care Options

Administrators can open **Care Options** in the dashboard's Website menu. These shared settings apply to pages and articles through both native and connected-template publishers. Changes publish to the local website snapshot when the form is saved; they do not upload or deploy a client site.

- Date format reuses the existing site setting and formats CMS-generated dates. Dates manually typed in page content remain text.
- Google Fonts is off by default. Enabling it selects one of the listed font families for the frontend; turning it off restores theme typography. Backend fonts and icon fonts are preserved. Enabled fonts load from Google Fonts.
- Back-to-top can be enabled or disabled, including existing standard back-to-top controls. Where there is no control, Care provides one after scrolling.
- Social profile switches control Facebook, X, Instagram, LinkedIn, YouTube, TikTok, Threads and WhatsApp. Each enabled profile needs an HTTPS URL. Existing matching social anchors are updated/removed; missing enabled links are added in the footer.
- Enqueue Google Maps loads the JavaScript API for map components; it does not create a map by itself. A public browser API key restricted to the website is required. Existing Iubenda external-media consent is respected.
- CSS and JavaScript are administrator-only, frontend-wide code fields. Enter code without style/script tags. PHP execution is deliberately deferred. JavaScript is served as a same-origin file rather than enabling unsafe inline scripts. Custom code can affect the frontend and should be tested locally.

Page/post title and description fields have the same fixed height; the description scrolls internally. Clicking the permalink opens a path field for accounts with page-settings permission. Save keeps a draft URL; publishing changes the live URL, preserves a direct redirect from the old URL and updates the sitemap and navigation. Duplicate/reserved addresses and moving the required homepages are blocked. Existing page content is retained.

Scrolling down inside the page preview hides the editor toolbar and metadata to provide more editing space. Scrolling up brings them back; the slim rail also includes a Show editor toolbar control while hidden.

Checks: `php tests/care-options.php` and `node tests/care-options-browser.cjs`.

API references: [Google Fonts CSS API](https://developers.google.com/fonts/docs/css2), [Google Maps JavaScript loading](https://developers.google.com/maps/documentation/javascript/load-maps-js-api).
