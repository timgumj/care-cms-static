# Third-party software and inherited source

The inherited Care CMS/Symfony source MIT notice is retained in LICENSE. This repository is private; no new licence grant is being selected as part of extraction. Review existing source and dependency obligations before commercial redistribution.

Exact PHP dependency versions are in composer.lock; their licences are in dependency metadata after Composer installation. No Doctrine, database driver or SQL application code is required by this edition.

The visual HTML editor uses the exact GrapesJS version locked in package-lock.json. `npm run build:assets` copies its compiled editor into hosting assets; the large generated JavaScript bundle is not committed. GrapesJS is BSD-3-Clause; retain `public/assets/vendor/grapesjs/LICENSE`. Bootstrap Icons retain their MIT notice in `public/assets/bootstrap-icons-LICENSE.txt`. Hanken Grotesk, Inter, Geist and Inconsolata retain the SIL Open Font License files in `public/assets/fonts/`.

The demo's abstract SVG and fictional text were created for this repository. No client photography, paid client fonts, client theme captures or WordPress exports are included. Dependency and source notices must be preserved in hosting packages.
