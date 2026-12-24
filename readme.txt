=== CLI Feed Sync for WooCommerce ===
Contributors: iamitgandhi
Tags: woocommerce, wp-cli, product-sync, automation, json
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sync external JSON product feeds into WooCommerce via WP-CLI without HTTP timeouts.

== Description ==

CLI Feed Sync for WooCommerce provides a fast, idempotent WP-CLI command (`wp wc-feed sync`) to import and update WooCommerce products from a JSON feed by SKU.

* **No HTTP timeouts:** Runs directly in WP-CLI.
* **Idempotent SKU matching:** Updates existing products or creates new ones without duplicates.
* **Batch cache flushing:** Keeps memory usage flat on large catalogs.

== Installation ==

1. Upload the `cli-feed-sync-for-woocommerce` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Run `wp wc-feed sync --url="https://example.com/products.json"` via WP-CLI.

== Changelog ==

= 1.0.0 =
* Initial release.
