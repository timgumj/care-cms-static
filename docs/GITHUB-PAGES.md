# Product website

The public Care CMS website lives in `website/` and is independent of the PHP
application. Its pages are plain HTML and share one stylesheet and one small,
deferred JavaScript file. No package install, application build, database or
server-side runtime is needed to serve the website.

Production URL: https://timgumj.github.io/care-cms-static/

## Pages

- Home: product overview and the visual editor.
- Features: genuine interface screenshots and supported workflows.
- Documentation: a concise guide with links to the full repository documentation.
- Get started: the published installer, hosting requirements, installation and AI.
- A custom `404.html`, sitemap and robots file are included.

## Publication

In repository Settings → Pages, select **GitHub Actions** as the source.
The `Care CMS website` workflow validates the site, then deploys only `website/`.
Pull requests validate without deploying. It never uploads PHP source, private
data, account files or client installations. It does not deploy any client site.

The workflow is pinned to specific official action commits, with read-only
permissions during validation and narrowly scoped Pages/OIDC permissions during
deployment. There are no deployment secrets in the website.

## Preview and check

From the repository root:

```sh
python3 tools/check-marketing-site.py
node --check website/assets/site.js
python3 -m http.server 8117 --directory website
```

Visit http://127.0.0.1:8117/. Relative navigation and asset references also work
under the production `/care-cms-static/` project path. Canonical and sharing URLs
intentionally point to production. Update them, the sitemap and robots file if
the published hostname changes.

## Images and performance

The 20 screenshots show a separate local installation using fictional Vita
content and a demo account. They preserve the real UI. The selected, lightly
sharpened 16:9 images are exported as WebP at 640, 1200 and 1920 pixels wide.
Image filenames include content hashes. `assets/images/manifest.json` records
the variants and byte sizes. No credentials or real client content are included.

Images declare their dimensions and responsive `srcset`/`sizes`. The first main
image on Home and Features is eager/high priority; the remaining images are lazy
loaded. Opening a screenshot loads its 1920-pixel view in an accessible dialog.
Images still open through ordinary links if JavaScript is unavailable. Roboto Mono is self-hosted under the SIL Open Font License (see `website/assets/fonts/OFL.txt`). No analytics, embeds, remote font requests or third-party scripts load. The homepage keeps the complete screenshot beside the introduction on desktop; smaller screens show it first. CSS uses a content-hashed filename to avoid stale styles after deployment.

The checker enforces compressed HTML/CSS/JavaScript budgets and a 240 KB maximum
per image. Lab audits are a development check, not a guarantee of field Core Web
Vitals; real-user results depend on GitHub Pages delivery and visitors' devices
and connections. Check the published URL in PageSpeed Insights after launch.

## Maintenance

Update common navigation/footer on all four pages when changing it. Keep current
navigation bold with no coloured underline. Use white, black, neutral grey and
the CMS lime (`#e4fa50`), thin borders, minimal framing and no decorative gradients
or hover background fills.

Use the same content frame for the header, hero, sections and footer: up to
1660 px wide, with 32 px desktop gutters, 24 px tablet gutters and 16 px mobile
gutters. Sections share 76 px vertical padding on desktop and 48 px on mobile.
The Features introduction uses the same text-and-screenshot hero as Home.
Use straight SVG arrows for internal navigation and diagonal SVG arrows for
external destinations. Rebuild the CSS filename from its SHA-256 content hash
and update all five HTML references when changing styles.

Describe the product as a flat-file CMS for static websites. Lead with the
visitor's outcome, then show actual features; do not imply automatic WordPress
migration or promise integrations that require an external provider. The Home
page includes six illustrated feature cards in three desktop columns, two on
tablets and one on mobile. Body paragraphs start at 16 px, headings at 30 px,
list items, navigation and interface captions at 14 px. Keep the approved brand
lockup unchanged. Body copy uses 1.4 line height; headings use 1.16 to remove
60% of the previous extra leading without overlapping letters. Stack section
descriptions beneath their headings. Frame each illustrated feature with a
1 px neutral border and internal padding. Text-and-image rows use a 36 px
desktop gap and let the text fill its column.
Use thin neutral separators between major sections, and individually bordered
feature and toolkit cards. Footer links share a centered inline row with thin
vertical separators; Documentation uses the internal straight-arrow icon.

The download currently points to the verified v0.1.1 hosting release. The site
states that development screenshots may show newer features. When publishing a
new installer, update its version, download and instruction links, requirements
and release note. Do not silently advertise a source ZIP as a ready-to-upload
installer. The AI integration requires a tool with private authenticated HTTP
support; it does not automatically connect every chat application.

Deployment reference:
https://docs.github.com/en/pages/getting-started-with-github-pages/using-custom-workflows-with-github-pages

Performance reference: https://web.dev/articles/optimize-lcp
