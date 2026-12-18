# Changelog

All notable changes to Read More Gate.

## 1.1.0 (2026-12-18)

### Added

- Runs as a standalone plugin with any theme (plugin header, Settings link on the Plugins screen).
- Runs from any folder inside a parent or child theme; the module works out its own URL, so `css/` and `js/` travel with it.
- Automatic colour scheme: reads the real background and text colours around the article and builds the fade and button from them.
- `languages/` folder and text domain `read-more-gate`.
- `readme.txt`, `UPGRADING.md` and this changelog.

### Changed

- The "Theme" colour scheme is now "Automatic". Saved "theme" values convert on read and on the next save.
- Single folder layout: `inc/read-more.php` became `read-more-gate.php` at the folder root.
- Text domain `menj-rmf` became `read-more-gate`.
- The `the_content` filter attaches on `after_setup_theme`, so a theme can change its priority through `menj_rmf_content_priority`.

## 1.0.0 (2026-12-18)

- First release: fold with fade and button, tabbed settings screen (General, Appearance, Advanced), Theme, Light, Dark and Custom colour schemes, live preview, category and post exclusions, mobile-only mode, anchor and keyboard opening, print and no-JavaScript fallbacks.
