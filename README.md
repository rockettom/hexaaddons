# HexaAddOns

Add-on modules for HexaBuilder (requires HexaBuilder 1.8.0+ / PRO 2.2.0+, extension API `HEXA_API_VERSION` 1).

## Repositories
- `rockettom/hexaaddons` (public) – the Free version, branch `main`.
- `rockettom/hexaaddons-pro` (private) – the PRO version: Free + `freemius/`, `src/Licensing/`, `src/Pro/`, `assets/pro/`. Free changes are made in the Free repository and carried over to PRO.

## Module
- A class that extends `HexaAddOns\Module` (`slug()`, `title()`, `description()`, `tier()` free|pro, `problem()`, `widgets()`, `init()`, `activate()`, `deactivate()`), listed in `Modules::CLASSES`.
- Free modules: `src/Modules/<Name>/`, assets `assets/<slug>/`. PRO modules: `src/Pro/<Name>/`, assets `assets/pro/<slug>/` (the Free build does not contain them).
- Widgets of a module: `HexaBuilder\Widgets\Widget_Base` classes, ID `hxa/<name>`, CSS classes `hxa-*`, `pack()` = `hxa-<module slug>`, `asset_base()` points to the assets folder of the module, `preview_mode()` = server.
- License: HexaBuilder asks through the `hexa_can_edit_pack` filter; Free modules always say yes, PRO only with an active HexaAddOns license. Pages with the widgets are always rendered.

## Module settings
`Module::options()` describes the fields (types in `Admin\Options`), and the settings screen builds itself. Reading: `Options::get( slug )` on the page, `Options::stored( slug )` in `init()` (translations must not be loaded before the `init` action). `Module::uninstall()` cleans up the module's own options and files.

A widget's `url` field with the key `'media' => array( 'audio' )` (MIME types) gets a media library button in the editor (`Admin\Media_Field`). Buttons in the corner of the screen should add `var(--hxa-lift, 0px)` in their CSS, which is the height of the announcement bar at the bottom.

## Forms: extension points
`hexa_addons_form_skip_fields`, `hexa_addons_form_check_field`, `hexa_addons_form_deliver`, `hexa_addons_form_attachments`, `hexa_addons_form_submitted` (described in `Modules/Forms/Submit.php`); in the browser, the `hxa:form-sent` and `hxa:form-invalid` events.

## Cookie consent
Cookie `hxa_consent=1.<version>.<preferences><statistics><marketing>.<time>`, `window.hxaConsent.has( 'a' )`, event `hxa:consent`. Scripts with the `data-hxa-keep` attribute are not blocked.

## Tools
- `python3 tools/build-zip.py <folder>` – ZIP package with a check of its contents (Free without the PRO files and without languages/).
- `python3 tools/make-mo.py` – compiles `languages/*.po` to `.mo`.
- `wp eval-file tests/limits_test.php` – test of the attempt counters and of fetching from external addresses (0.8.2).
- `wp eval-file tests/forms_test.php` – integration test of the Forms module (WordPress with HexaBuilder 1.8.0+).
- `wp eval-file tests/modules_test.php` – test of the other Free modules.
- `wp eval-file tests/media_test.php` – test of the Free modules added in 0.4.0.
- `wp eval-file tests/p6free_test.php` – post order, file replacement, disabled comments and the product information required in the EU (the last one needs WooCommerce).
- `wp eval-file tests/p10free_test.php` – question about age.
- `wp eval-file tests/p9free_test.php` – product labels (the part with products needs WooCommerce).
- `wp eval-file tests/p8free_test.php` – login protection (the site has to answer over HTTP).
- `wp eval-file tests/p7free_test.php` – accessibility check and statement.
- `wp eval-file tests/tools_test.php` – test of the Free modules added in 0.7.0 and 0.8.0 (the Omnibus part needs WooCommerce).
