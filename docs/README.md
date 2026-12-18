# Read More Gate

Version 1.1.0

Folds long single posts behind a fade and a "Read Full Article" button. The full article is always part of the HTML that the server sends. Search engines and AI crawlers therefore read the complete text, and only the on-screen presentation changes for human readers.

The module works with any theme, classic or block, and runs either as a plugin or from inside a theme folder.

## Requirements

- WordPress 6.3 or later
- PHP 7.4 or later
- Browsers with CSS `:has()` support fold the article (all current browsers). Older browsers show the full article.

## Installation

### As a plugin

Upload `read-more-gate-1.1.0.zip` under **Plugins → Add New → Upload Plugin**, or copy the `read-more-gate` folder to `wp-content/plugins/`, then activate **Read More Gate**.

### Inside a theme

Copy the `read-more-gate` folder anywhere in the theme (parent or child) and load it from `functions.php`:

```php
require_once get_theme_file_path( 'read-more-gate/read-more-gate.php' );
```

The module works out its own URL from its location, so `css/` and `js/` travel with the folder. If a site has both a plugin copy and a theme copy, the first one loaded runs and the second stands down.

Settings live under **Appearance → Read More** in both cases.

## Folder layout

```
read-more-gate/
├── read-more-gate.php        Settings, markup and asset loading
├── css/
│   ├── read-more.css         Front-end styles
│   └── admin-read-more.css   Settings screen styles
├── js/
│   ├── read-more.js          Front-end behaviour
│   └── admin-read-more.js    Settings screen tabs, colour pickers, preview
├── languages/                Translation files (read-more-gate-{locale}.mo)
├── docs/README.md            This file
├── CHANGELOG.md
├── UPGRADING.md
└── readme.txt
```

## Settings

Settings are stored in the `menj_rmf_settings` option and grouped into three tabs.

**General**

| Setting | Default | Purpose |
|---|---|---|
| Status | On | Turns the fold on or off site-wide. |
| Post types | Post | Single views of these post types are folded. |
| Devices | All devices | "Mobile only" folds at or below the breakpoint. |
| Mobile breakpoint | 782 px | Width that counts as mobile. |
| Visible height | 600 px | Height of the article shown above the fade. |
| Minimum length | 350 words | Shorter articles show in full. |

**Appearance**

| Setting | Default | Purpose |
|---|---|---|
| Button label | Read Full Article | Text on the button. |
| Colour scheme | Automatic | Automatic, Light, Dark or Custom. |
| Custom colours | Light values | Fade, button background, text, border, hover background, hover text. |
| Fade height | 160 px | Height of the gradient above the bottom edge. |
| Button corners | 4 px | Border radius. |

**Automatic** reads the first painted background colour behind the article and the article's text colour, then builds the fade and the button from them. The fade therefore matches light themes, dark themes and coloured article panels without configuration. Before the script runs, the block palette (`--wp--preset--color--base` and `--wp--preset--color--contrast`) or neutral fallbacks apply.

Choose **Custom** when the article sits on an image, gradient or pattern, since a fade needs a flat colour.

**Advanced**

| Setting | Default | Purpose |
|---|---|---|
| Excluded categories | None | Posts in these categories show in full. |
| Excluded posts | None | Comma-separated post IDs that show in full. |
| Logged-in users | Off | When on, logged-in users see full articles. |

## How it works

1. A `the_content` filter at priority 9999 appends a small `.rmf-gate` element, holding the button, to the main post's content. Footnotes and other content that plugins append at lower priorities sit inside the fold.
2. A short inline script at the top of `<head>` adds `.rmf-on` to `<html>` before the first paint, so the fold appears without a layout shift.
3. CSS finds the content container with `:has(> .rmf-gate)` and limits its height. This works with `.entry-content`, `.wp-block-post-content` or any other wrapper, and adds no element around the article that could break the theme's layout rules.
4. `js/read-more.js` opens the fold when the reader presses the button, tabs into a link below the fold, or follows a link to an anchor inside the article (footnotes, headings, shared `#` links).

Assets load only on posts that qualify.

### Fallbacks

- Without JavaScript, `.rmf-on` is never added and the article shows in full.
- A browser without `:has()` support ignores the fold rules and shows the full article.
- Printing always shows the full article.
- Articles that only just pass the visible height open at once.

### Search engines and AI crawlers

Every visitor and every crawler receives the same HTML, and the module never checks user agents or IP addresses. The gate carries `data-nosnippet`, so Google does not use the button text in search snippets. Do not add paywall structured data (`isAccessibleForFree: false`), because the article is free.

## Filters

| Filter | Arguments | Purpose |
|---|---|---|
| `menj_rmf_applies` | `bool $applies, WP_Post $post, array $settings` | Overrides the decision for a post. |
| `menj_rmf_content_priority` | `int $priority` | Changes the `the_content` priority (default 9999). Read on `after_setup_theme` at priority 99, so a theme's `functions.php` can set it. |

Example: keep the fold off any post that has a `menj_rmf_off` custom field.

```php
add_filter( 'menj_rmf_applies', function ( $applies, $post ) {
	return get_post_meta( $post->ID, 'menj_rmf_off', true ) ? false : $applies;
}, 10, 2 );
```

## Theme compatibility notes

- The module needs the theme to output the post body through `the_content()` or the core Post Content block. Nearly every theme and page builder does.
- The content container receives `position: relative` while folded.
- Wide and full-width blocks keep their horizontal bleed, because the fold clips vertically only (`overflow-y: clip`).

## Known limitations

- Browser find (Ctrl+F) and Google "jump to text" links can match words below the fold, but the browser cannot scroll to clipped text until the reader opens the article.
- The fade needs a flat colour; see the Custom scheme above.
