<?php
/**
 * Try-on category and subcategory validation, backed by the generated category tree.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

use TryItOn\WooCommerce\Generated\Categories;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and resolves the category a product is tried on as. Pure PHP.
 */
final class TryonCategory {

	/**
	 * The category if it exists in the tree, else ''.
	 *
	 * @param mixed $category Raw category value.
	 * @return string
	 */
	public static function sanitize_category( $category ) {
		return is_string( $category ) && array_key_exists( $category, Categories::values() ) ? $category : '';
	}

	/**
	 * The subcategory if it belongs to the category, else ''. Categories without subcategories always give ''.
	 *
	 * @param string $category    A valid category.
	 * @param mixed  $subcategory Raw subcategory value.
	 * @return string
	 */
	public static function sanitize_subcategory( $category, $subcategory ) {
		$values = Categories::values();
		if ( ! is_string( $category ) || ! array_key_exists( $category, $values ) ) {
			return '';
		}
		return in_array( $subcategory, $values[ $category ], true ) ? $subcategory : '';
	}

	/**
	 * The category and subcategory the widget sends: the product's own, else the store default, else "auto".
	 *
	 * @param string $product_category    Product meta value ('' when unset).
	 * @param string $product_subcategory Product meta value ('' when unset).
	 * @param string $store_category      Store default ('' when unset).
	 * @param string $store_subcategory   Store default ('' when unset).
	 * @return array{category: string, subcategory: string}
	 */
	public static function resolve( $product_category, $product_subcategory, $store_category, $store_subcategory ) {
		$category    = self::sanitize_category( $product_category );
		$subcategory = '' !== $category ? self::sanitize_subcategory( $category, $product_subcategory ) : '';

		if ( '' === $category ) {
			$category    = self::sanitize_category( $store_category );
			$subcategory = '' !== $category ? self::sanitize_subcategory( $category, $store_subcategory ) : '';
		}
		if ( '' === $category ) {
			$category = Categories::DEFAULT_CATEGORY;
		}

		return array(
			'category'    => $category,
			'subcategory' => '' !== $subcategory ? $subcategory : Categories::DEFAULT_CATEGORY,
		);
	}
}
