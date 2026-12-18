=== Read More Gate ===
Contributors: menj
Tags: read more, excerpt, content fold, seo, accessibility
Requires at least: 6.3
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Folds long posts behind a fade and a "Read Full Article" button. The full text stays in the HTML for search engines and AI crawlers.

== Description ==

Read More Gate shows the opening of a long post, fades the rest, and adds a button that opens the full article. Every visitor and every crawler receives the same HTML, so search engines and AI crawlers read the complete article.

* Works with any theme, classic or block.
* Runs as a plugin or from inside a theme folder.
* Tabbed settings: General, Appearance, Advanced.
* Colour schemes: Automatic (matches the page), Light, Dark, Custom.
* Live preview on the settings screen.
* Mobile-only mode with a configurable breakpoint.
* Excludes categories, posts or logged-in users.
* Opens on footnote and anchor links, and when keyboard focus moves below the fold.
* Shows the full article without JavaScript and when printing.

== Installation ==

1. Upload the ZIP under Plugins > Add New > Upload Plugin, then activate it.
2. Open Appearance > Read More.

To bundle it with a theme instead, copy the read-more-gate folder into the theme and add to functions.php:

`require_once get_theme_file_path( 'read-more-gate/read-more-gate.php' );`

== Frequently Asked Questions ==

= Does Google still index the hidden part? =

Yes. The full article is in the HTML. The fold is a visual effect applied with CSS.

= Is this cloaking? =

No. Cloaking serves different content to crawlers and people. This module sends identical HTML to everyone and never checks user agents.

== Changelog ==

= 1.1.0 =
* Runs as a plugin or from any theme folder.
* Automatic colour scheme reads the real page colours.
* Text domain read-more-gate.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Now one self-contained folder. See UPGRADING.md if you installed the 1.0.0 theme files.
