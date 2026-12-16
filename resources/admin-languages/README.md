# Dashboard languages (local implementation)

English, German, Spanish, French, Arabic and Simplified Chinese are available in
the sign-in screen, dashboard language menu and personal profile. General settings
also provide a default administration language. A personal preference overrides
that default. Choosing a language in the toolbar changes the current session.
Choosing “Use site default” in the profile removes the personal override.

This changes administration labels only. Website language, page content, media
metadata, navigation and homepage selection remain separate. Existing VITA and
blank projects use the same dashboard catalogs; no starter content is rewritten.

## Translation status

English and German reuse the existing interface labels. The four additional
languages cover over 1,600 messages, including the dashboard templates, primary
page/post editors, workspace, typography options, plugins and connected services.
The coverage check fails if a message literal in these templates or primary
editors lacks a translation. Legacy German source keys resolve through a shared
alias map. Some legacy diagnostics still use an English fallback. Native-speaker
review remains useful for the translated wording.

Each JSON catalog is a separate file. Keys are the original English messages.
PHP, Twig, media actions and the Svelte editor use the same local lookup. There
are no translation API calls, credentials or per-request translation costs.
Arabic sets the administration document to RTL; the website preview and existing
content keep their content direction.

## Updating catalogs

Set `PHP_BINARY` if PHP is not on PATH, then run:

```
python tools/extract-admin-languages.py
node tools/build-studio.mjs
```

The extractor collects existing English/German pairs and text control metadata,
then merges the manually maintained four-language translations in the TSV files.
Additional translations can also be added directly to their JSON files; existing
keys are retained. User-authored website content must never enter these catalogs.

Verification:

```
php tests/admin-languages.php
python tests/admin-language-coverage.py
node tests/admin-languages-browser.cjs
```

Browser checks use disposable VITA and blank sites, not the current local content.
This work does not rebuild or publish an installer.

## Website language plugin

Website languages are separate from administration languages. Enable **Multilingual website**
in Plugins, then open **Website languages**. This is the single setup for the site:
one default language and an optional second language. VITA explicitly presets German
and English. Changing the setup is a separate action; individual pages cannot enable
additional website languages.

Page/post lists initially show the default content language. Their filters, linked
translation action, media metadata controls, shared header/footer tabs and homepage
settings use only the configured pair. New content starts in the default language;
translations are private linked drafts until published. Turning the plugin off hides
the language menu and secondary public content, preserving stored translations.

To change the default on an existing site, first create and publish the target
language’s homepage. Setup rebases local paths and links, retaining redirects when
an old path is not now occupied. Existing content is preserved rather than translated
or relabelled. Review links and published pages after a default-language change.

Media alt text, title, caption and description have a metadata language selector.
One physical file is reused. Saving metadata updates the published output and content
API without publishing unrelated page drafts. Missing metadata translations fall back
to the default language.

Shared popover dismissal and translated file chooser captions live in admin-ui.js.
Destructive action confirmations use the centred, keyboard-accessible CareConfirm
dialog. Cancel is initially focused; Escape and clicking the backdrop cancel.

Additional local checks:

```
php tests/website-languages.php
node tests/language-ui-browser.cjs
```

The browser checks use disposable sites, including German/English and English/Chinese
setups, plugin deactivation, localized media and deletion confirmation/cancellation.
