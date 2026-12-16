<?php
/**
 * Uninstall: disconnect from TryItOn and remove every trace of the plugin.
 *
 * Runs once when the merchant deletes the plugin. The merchant's TryItOn account stays: it is theirs.
 *
 * @package TryItOn\WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'TRYITON_PLUGIN_VERSION' ) ) {
	define( 'TRYITON_PLUGIN_VERSION', '1.0.0' );
}
require_once __DIR__ . '/src/autoload.php';

/**
 * Cleans one site.
 *
 * @return void
 */
function tryiton_uninstall_site() {
	global $wpdb;

	tryiton_uninstall_disconnect();

	// Options and transients. LIKE patterns escape "_" so only tryiton_ names match.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Bulk cleanup with no API equivalent; option caches are cleared below.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( 'tryiton_' ) . '%',
			$wpdb->esc_like( '_transient_tryiton_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_tryiton_' ) . '%'
		)
	);

	// Product meta, and order meta on legacy (posts) order storage.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_tryiton_' ) . '%' ) );

	// Order meta on HPOS storage.
	$orders_meta = $wpdb->prefix . 'wc_orders_meta';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $orders_meta ) ) ) === $orders_meta ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE meta_key LIKE %s', $orders_meta, $wpdb->esc_like( '_tryiton_' ) . '%' ) );
	}
	// phpcs:enable WordPress.DB.DirectDatabaseQuery

	\TryItOn\WooCommerce\Infra\Scheduler::unschedule_all();
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
}

/**
 * Best-effort disconnect with purge, so the store's shopper data is erased on TryItOn after 48 hours.
 *
 * @return void
 */
function tryiton_uninstall_disconnect() {
	$options = new \TryItOn\WooCommerce\Infra\Options();
	if ( ! $options->is_connected() ) {
		return;
	}
	try {
		( new \TryItOn\WooCommerce\Infra\BackendClient( $options ) )->store_request( 'POST', '/disconnect', array( 'purge' => true ), 5 );
	} catch ( \TryItOn\WooCommerce\Infra\BackendException $e ) {
		// Best-effort: uninstall must finish even when TryItOn is unreachable. The token is deleted locally anyway.
		unset( $e );
	}
}

if ( is_multisite() ) {
	// 'number' => 0 returns every site; the default stops at 100.
	$tryiton_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $tryiton_site_ids as $tryiton_site_id ) {
		switch_to_blog( (int) $tryiton_site_id );
		tryiton_uninstall_site();
		restore_current_blog();
	}
} else {
	tryiton_uninstall_site();
}
