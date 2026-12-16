<?php
/**
 * PSR-4 autoloader for TryItOn\WooCommerce\ → src/. The plugin ships without Composer, so it loads its own classes.
 *
 * @package TryItOn\WooCommerce
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'TryItOn\\WooCommerce\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);
