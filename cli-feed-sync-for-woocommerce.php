<?php
/**
 * Plugin Name:       CLI Feed Sync for WooCommerce
 * Plugin URI:        https://github.com/iamitgandhi/cli-feed-sync-for-woocommerce
 * Description:       Sync external JSON product feeds into WooCommerce via WP-CLI without HTTP timeouts.
 * Version:           1.0.0
 * Author:            Amit Kumar Gandhi
 * Author URI:        https://www.amitkumargandhi.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cli-feed-sync-for-woocommerce
 * Requires at least: 6.0
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'wc-feed sync', 'wc_cli_feed_sync_command' );
}

/**
 * WP-CLI command callback: wp wc-feed sync --url=<feed_url> [--batch=50]
 *
 * @param array $args       Positional arguments.
 * @param array $assoc_args Associative arguments.
 */
function wc_cli_feed_sync_command( $args, $assoc_args ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		WP_CLI::error( 'WooCommerce must be active to run this command.' );
	}

	$feed_url = isset( $assoc_args['url'] ) ? esc_url_raw( $assoc_args['url'] ) : '';
	if ( empty( $feed_url ) ) {
		WP_CLI::error( 'Please provide a feed URL using --url=<feed_url>.' );
	}

	$batch_size = isset( $assoc_args['batch'] ) ? max( 1, (int) $assoc_args['batch'] ) : 50;

	WP_CLI::log( "Fetching feed from: {$feed_url}" );

	$response = wp_remote_get( $feed_url, [ 'timeout' => 30 ] );
	if ( is_wp_error( $response ) ) {
		WP_CLI::error( $response->get_error_message() );
	}

	$items = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $items ) ) {
		WP_CLI::error( 'Invalid JSON feed.' );
	}

	$count = 0;
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		if ( wc_cli_feed_sync_upsert_product( $item ) ) {
			$count++;
		}

		if ( $count > 0 && 0 === $count % $batch_size ) {
			wp_cache_flush();
		}
	}

	WP_CLI::success( "Synced {$count} products." );
}

/**
 * Upsert a single WooCommerce simple product by SKU.
 *
 * @param array $item Product data from feed.
 * @return bool True if saved, false if skipped.
 */
function wc_cli_feed_sync_upsert_product( array $item ) {
	$sku = isset( $item['sku'] ) ? sanitize_text_field( $item['sku'] ) : '';
	if ( empty( $sku ) ) {
		return false;
	}

	$product_id = wc_get_product_id_by_sku( $sku );
	$product    = $product_id ? wc_get_product( $product_id ) : new WC_Product_Simple();

	if ( ! $product ) {
		return false;
	}

	$product->set_name( sanitize_text_field( $item['name'] ?? '' ) );
	$product->set_sku( $sku );
	$product->set_regular_price( (string) ( $item['price'] ?? '0' ) );
	$product->set_stock_quantity( (int) ( $item['stock'] ?? 0 ) );
	$product->set_manage_stock( true );
	$product->set_status( 'publish' );

	$product->save();

	return true;
}
