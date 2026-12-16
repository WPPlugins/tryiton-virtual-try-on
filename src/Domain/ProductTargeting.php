<?php
/**
 * Which products show the try-on button.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Eligibility rules, the WooCommerce version of the Shopify block's gating. Pure PHP.
 *
 * Rules shape:   { all_products: bool, enabled_categories: int[], excluded_categories: int[] }
 * Product shape: { mode: string, category_ids: int[], is_virtual: bool, is_downloadable: bool }
 *
 * category_ids should already include ancestor terms, so enabling "Clothing" covers "Clothing > T-shirts".
 */
final class ProductTargeting {

	const MODE_DEFAULT = 'default';
	const MODE_ALWAYS  = 'always';
	const MODE_NEVER   = 'never';

	const MODES = array( self::MODE_DEFAULT, self::MODE_ALWAYS, self::MODE_NEVER );

	/**
	 * Whether the product gets the try-on button.
	 *
	 * Order matters: "never" wins, then non-physical products are out (Shopify's gift card and requires_shipping rule),
	 * then "always", then excluded categories, then "all products" or an enabled category.
	 *
	 * @param array<string, mixed> $rules   Store-wide rules.
	 * @param array<string, mixed> $product Product facts.
	 * @return bool
	 */
	public static function is_eligible( array $rules, array $product ) {
		$mode = self::sanitize_mode( isset( $product['mode'] ) ? $product['mode'] : '' );
		if ( self::MODE_NEVER === $mode ) {
			return false;
		}
		if ( ! empty( $product['is_virtual'] ) || ! empty( $product['is_downloadable'] ) ) {
			return false;
		}
		if ( self::MODE_ALWAYS === $mode ) {
			return true;
		}

		$category_ids = self::ids( isset( $product['category_ids'] ) ? $product['category_ids'] : array() );
		$excluded     = self::ids( isset( $rules['excluded_categories'] ) ? $rules['excluded_categories'] : array() );
		if ( array_intersect( $category_ids, $excluded ) ) {
			return false;
		}
		if ( ! empty( $rules['all_products'] ) ) {
			return true;
		}

		$enabled = self::ids( isset( $rules['enabled_categories'] ) ? $rules['enabled_categories'] : array() );
		return (bool) array_intersect( $category_ids, $enabled );
	}

	/**
	 * Normalises a per-product mode, falling back to "default".
	 *
	 * @param mixed $mode Raw mode.
	 * @return string
	 */
	public static function sanitize_mode( $mode ) {
		return in_array( $mode, self::MODES, true ) ? $mode : self::MODE_DEFAULT;
	}

	/**
	 * Positive, unique integer ids from untrusted input.
	 *
	 * @param mixed $ids Raw list.
	 * @return int[]
	 */
	public static function ids( $ids ) {
		if ( ! is_array( $ids ) ) {
			return array();
		}
		$clean = array();
		foreach ( $ids as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$clean[] = (int) $id;
			}
		}
		return array_values( array_unique( $clean ) );
	}
}
