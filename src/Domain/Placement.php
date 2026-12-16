<?php
/**
 * Where the button goes on classic product templates.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Placement choices and the WooCommerce hook each one maps to. Pure PHP.
 */
final class Placement {

	const DEFAULT_PLACEMENT = 'after_add_to_cart';

	const MANUAL = 'manual';

	/**
	 * Placement => [ hook, priority ]. Summary priorities sit between WooCommerce's own: title 5, rating 10, price 10,
	 * excerpt 20, add to cart 30, meta 40.
	 */
	const HOOKS = array(
		'after_add_to_cart'     => array( 'woocommerce_after_add_to_cart_form', 10 ),
		'before_add_to_cart'    => array( 'woocommerce_before_add_to_cart_form', 10 ),
		'summary_after_title'   => array( 'woocommerce_single_product_summary', 6 ),
		'summary_after_price'   => array( 'woocommerce_single_product_summary', 11 ),
		'summary_after_excerpt' => array( 'woocommerce_single_product_summary', 21 ),
		'summary_after_meta'    => array( 'woocommerce_single_product_summary', 41 ),
	);

	/**
	 * All valid placement values, including "manual" (shortcode or block only).
	 *
	 * @return string[]
	 */
	public static function values() {
		return array_merge( array_keys( self::HOOKS ), array( self::MANUAL ) );
	}

	/**
	 * The placement if valid, else the default.
	 *
	 * @param mixed $placement Raw value.
	 * @return string
	 */
	public static function sanitize( $placement ) {
		return in_array( $placement, self::values(), true ) ? $placement : self::DEFAULT_PLACEMENT;
	}

	/**
	 * Hook and priority for a placement, or null for "manual".
	 *
	 * @param string $placement A valid placement.
	 * @return array{0: string, 1: int}|null
	 */
	public static function hook_for( $placement ) {
		return isset( self::HOOKS[ $placement ] ) ? self::HOOKS[ $placement ] : null;
	}
}
