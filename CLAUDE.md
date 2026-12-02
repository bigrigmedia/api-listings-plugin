# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

"The Legacy Plugin" (folder `listings-api`): a WordPress plugin installed on individual Legacy Communities sites (manufactured-home communities). It pulls home listings from the main Legacy site's REST API (`https://www.legacymhc.com/wp-json/wp/v2/properties`) and renders them as cards, detail pages, lead forms and ACF blocks. Each community site sets its **Property ID** (post ID of the community page on legacymhc.com) under Legacy Plugin → Listings (its own top-level admin menu).

Local dev runs under Laravel Valet; this plugin lives inside the `personal` site at `/Users/bigrigmedia/Documents/sites/personal`. There is no test suite.

## Commands

```bash
npm run build-assets   # compile assets/index.scss -> dist/index.scss.css (the frontend stylesheet actually enqueued)
npm run watch-assets   # same, in watch mode
npm run lint:js        # wp-scripts eslint
npm run lint:css       # wp-scripts stylelint
```

`npm run build` / `start` target a `src/` block scaffold that does not exist; use the `*-assets` scripts. `dist/` is committed, so rebuild it after any SCSS change.

## Architecture

- **[functions.php](functions.php)** is only the bootstrap: constants, activation hooks, and the `MODULES` / `LATE_MODULES` lists that require each feature file from `includes/`. Every module is a namespaced (`ListingsAPI\`) singleton that registers its own hooks and calls `get_instance()` at the bottom of its file — follow this pattern for new features. Module load order determines the order of items in the plugin's "Legacy Plugin" admin menu; `markup-api.php` loads on `plugins_loaded`, so it comes last.
  - `listings.php` — main "API Listings" settings page, `[api_listings_cards]`, `[api_listing_details]`, "Listing Details" page template.
  - `lead-forms.php` — contact/tour/landing form shortcodes and their three settings pages.
  - `settings-fields.php` — `SettingsFields::add_field()` (register_setting + add_settings_field, field ID is `{option}_field`), `render_field()` (text/checkbox/color/range/image), `render_page()` (calls `settings_errors()`, which pages outside Settings need for the "Settings saved" notice), `add_page()` (adds a page under the top-level menu, `MENU_SLUG` = `brm-api-listings`). Old `options-general.php?page=brm-api-*` URLs are redirected to `admin.php`. Admin assets match pages by slug because hook suffixes include the sanitized menu title. Settings are plain `get_option('api_listings_*')` values.
  - `assets.php`, `image-proxy.php`, `blocks.php`, `markup-api.php` — see below.
- **Listings cards are rendered client-side.** `[api_listings_cards]` outputs a container plus data attributes; [assets/js/shortcode.js](assets/js/shortcode.js) fetches from legacymhc.com using the localized `api_listings_plugin_settings.property_id` and builds card HTML, filters, slider (Slick), and the no-listings fallback (the shortcode's inner content, shown by JS when nothing is found).
- **Listing details are rendered server-side.** [templates/listing-details.php](templates/listing-details.php) (used by `[api_listing_details]` and the page template) reads `?id=` and calls the legacymhc.com API in PHP. It contains a hardcoded `$allowed_domains` list of community domains that toggles certain sections — add new community domains there. Card "Learn More" links assume the details page slug is `unit-detail`.
- **PDF price-sheet export**: [assets/js/price-sheet-export.js](assets/js/price-sheet-export.js) renders the `.unit-api-print-container` markup with html2canvas + jsPDF (CDN). Listing photos come from legacymhc.com without CORS headers, so images are routed through the same-origin `image-proxy` REST route (host allow-list in `image_proxy_allowed_hosts()`, filterable via `brm_api_listings_image_proxy_hosts`).
- **Forms**: contact/tour/landing form markup and inline validation live in `lead-forms.php`; field names/IDs and captcha keys come from settings (forms are posted to OpenLeads). [assets/js/form-util.js](assets/js/form-util.js) handles validation/newsletter; [assets/js/attribution-tracking-plugin.js](assets/js/attribution-tracking-plugin.js) handles attribution fields.
- **ACF blocks** live in `includes/blocks/<name>/` with `block.php` (registers via `acf_register_block_type` on `acf/init`), `fields.php` (local field group), and `template.php`. New blocks only need their directory name added to `Blocks::BLOCKS` in [includes/blocks.php](includes/blocks.php) (it requires `block.php` and adds `acf/<name>` to allowed block types); their SCSS is imported in [assets/index.scss](assets/index.scss). The FAQ block collects entries across blocks to emit a single FAQPage schema per page.
- **[includes/markup-api.php](includes/markup-api.php)**: the plugin runs on both the corporate (parent) site and community (child) sites. On the parent, a third-party vendor POSTs lead-form HTML to the password-protected `listings-api/v1/markup` endpoint; it's stored in options (`brm_markup_api_content_<key>`) and rendered by `[api_listings_markup]`. On child sites, `[api_listing_api_form]` outputs a placeholder that [assets/js/form-util.js](assets/js/form-util.js) fills by fetching that markup from the parent.
- **Snapshot check for refactors:** there are no tests; a behavior-preserving change can be verified by dumping shortcode output, registered settings/fields, menus and REST routes with `wp eval-file` (run from the site root, `/Users/bigrigmedia/Documents/sites/personal`) before and after and diffing.
- **[includes/logger.php](includes/logger.php)**: `api_listings_log($message, $level, $context)` writes to `logs/`.
- `includes/updater.php` (self-updater) is intentionally disabled for performance reasons.

## Conventions

- Bump the version in **both** the plugin header and `BRM_API_LISTINGS_PLUGIN_VERSION` in [functions.php](functions.php) when releasing; it is used for asset cache-busting.
- `assets/css/shame.css` is a deliberate quick-fix stylesheet enqueued after the main CSS. `print.css` and `.css` files in `assets/css` are enqueued directly (not compiled); only `.scss` files imported by `index.scss` go through the build.
- The plugin dequeues the theme's `sage/unit-api.js` and `sage/unit-api-owner.js` to avoid conflicting with the legacy theme implementation.
- `*-backup` / `*-old` files are historical references, not loaded.
