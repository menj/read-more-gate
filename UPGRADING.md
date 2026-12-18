# Upgrading

## From 1.0.0 to 1.1.0

Version 1.0.0 shipped as theme files spread across the theme's own `inc/`, `css/` and `js/` folders. Version 1.1.0 is one self-contained folder.

1. Delete the 1.0.0 files from the theme:
   - `inc/read-more.php`
   - `css/read-more.css`
   - `css/admin-read-more.css`
   - `js/read-more.js`
   - `js/admin-read-more.js`
   - `docs/read-more.md`
2. Remove this line from `functions.php`:

   ```php
   require_once get_theme_file_path( 'inc/read-more.php' );
   ```

3. Install 1.1.0 one of two ways:
   - **Plugin:** upload `read-more-gate-1.1.0.zip` under Plugins → Add New and activate it.
   - **Theme:** copy the `read-more-gate` folder into the theme and add:

     ```php
     require_once get_theme_file_path( 'read-more-gate/read-more-gate.php' );
     ```

4. Open **Appearance → Read More** and check the settings. All saved values carry over, because the option name (`menj_rmf_settings`) is unchanged. A saved "Theme" colour scheme now shows as "Automatic".

If the theme loaded translations for the old `menj-rmf` text domain, rename the `.mo` files to `read-more-gate-{locale}.mo` and place them in the module's `languages/` folder.
