# Languages

Dashboard language and website content language are separate settings. Switching the dashboard translates the interface; it never translates or changes a page's actual content.

## Dashboard

Use the language control in the toolbar. English, German, Spanish, French, Arabic and Simplified Chinese are supported. Arabic uses right-to-left interface direction. The choice is retained for the session/account as supported by the login and profile settings. Menus close on outside click or Escape.

Messages live in `resources/admin-languages/`; shared PHP and browser helpers resolve the same catalogs. Run `python tools/extract-admin-languages.py` after adding interface messages and `python tests/admin-language-coverage.py` to check coverage. New labels need translations in each shipped catalog; a language switch does not translate user-entered titles, category names or body text.

## Website content

Enable the multilingual plugin under **Plugins** to show **Languages** in the sidebar. Its setup chooses the default website language and an optional second language from the supported choices, plus a homepage for each. Only those configured languages appear in content, media and menu controls. Choosing one language disables the plugin while preserving existing translations. Re-enable it under Plugins to manage a second language again.

VITA starts with German as the default and English as its second language. Existing starter content and linked translations are preserved. Pages, posts and events are listed in the default language; use each entry's translation action to create or open its linked counterpart. New translations start as drafts. They are separate content records linked by identity, not automatic machine translations.

The default language uses root URLs; the second language uses its language prefix. Homepage assignments, menus, language links and redirects follow this setup. Existing content is preserved when the default changes; publish the target homepage before choosing it. URL collisions and reserved routes remain validated.

## Media

The media library and attachment details use only the configured website languages. Select a language to edit that image's title, alternative text, caption and description. The binary image is shared; metadata is localized with default-language fallback. Supported frontend rendering and APIs select metadata using the page language. External frontends must consume the localized API metadata.

Checks: `tests/admin-languages.php`, `tests/website-languages.php`, `tests/admin-languages-browser.cjs`, `tests/language-ui-browser.cjs` and the translation coverage check. Tests create isolated VITA data.
