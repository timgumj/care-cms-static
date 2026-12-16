# Navigation menus

Open **Menu** in the local dashboard. Existing VITA and legacy menus are discovered automatically; the first save preserves them as named menus. No starter reset is required.

1. Select an existing menu or choose **Create a new menu**, give it a name and select one of the configured website languages.
2. Select pages, articles, events or categories in the source panels and choose **Add to menu**. Search and Select all are available. Custom links accept a URL and independent link text.
3. Drag the grip to reorder. A single insertion line shows the intended position, with indentation indicating nesting. Escape cancels the move; dragging near the screen edge scrolls the page. Drag right to nest beneath the preceding parent; drag left to move out. A parent's descendants move with it. Expand an item for its navigation label, title attribute, new-tab setting, optional CSS classes and button appearance. Parent, order, up/down and indent/outdent controls also work without dragging. Remove and Undo affect menu items, not the underlying content.
4. Choose Main, Mobile or Footer locations and **Save menu**. A menu supports up to 100 items and four hierarchy levels.
5. **Manage locations** assigns default menus per language. Choose any page, article or event below that table to override its menu locations. Empty page overrides inherit the defaults; an unassigned mobile menu uses the main menu.

Menus use the website's configured content languages, independently of the dashboard language. Assignments cannot cross languages. Navigation labels do not rename pages. Linked content is tracked by identity so later URL changes follow the page. Unpublished destinations and their submenu descendants stay hidden publicly; saving navigation does not publish content drafts. Event sources and event categories require the Events plugin.

Care's standard VITA header and footer render nested menus with desktop hover, separate accessible submenu buttons, Escape/outside-click dismissal and stacked mobile submenus. Existing language links are retained. The generic adapter recognises standard header navigation and footer navigation; a custom external frontend must implement the menu API contract itself.

The saved site configuration uses `navigationMenus` (ID-keyed named menus), `navigationAssignments` (locale/slot/default-menu ID) and `navigationPageAssignments` (content ID/slot/menu ID). Item `depth` records preorder nesting; validation prevents skipped levels, duplicate identities and unsafe URLs. Concurrent saves use the existing configuration version check. Menu saves publish navigation settings immediately using the existing published content snapshot.

`GET /api/v1/menus/` retains `menus` and `footerMenus`, and adds `namedMenus`, `locations` and `pageLocations`. Named items contain `id`, `type`, `ref`, `url`, `title`, `depth`, `new_tab`, `button`, `titleAttribute` and `classes`. Resolve page overrides before locale defaults, and use main when mobile is unassigned. Unpublished destinations are omitted.

Local checks: `php tests/navigation-menus.php`, `node tests/navigation-menus-browser.cjs`, and `python tests/admin-language-coverage.py`.
