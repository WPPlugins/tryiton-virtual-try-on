<?php
/**
 * Store-wide plugin settings kept in WordPress.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Defaults and sanitising for the tryiton_settings option. Pure PHP.
 */
final class StoreSettings {

	/**
	 * Defaults for a new install.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'all_products'        => true,
			'enabled_categories'  => array(),
			'excluded_categories' => array(),
			'default_category'    => '',
			'default_subcategory' => '',
			'placement'           => Placement::DEFAULT_PLACEMENT,
			'track_conversions'   => false,
		);
	}

	/**
	 * Merges a partial, untrusted update into the current settings. Keys missing from $input keep their current value,
	 * so each admin page can post only its own fields.
	 *
	 * @param mixed                $input   Raw update.
	 * @param array<string, mixed> $current Current settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input, array $current ) {
		$input = is_array( $input ) ? $input : array();
		$clean = array_merge( self::defaults(), $current );

		foreach ( array( 'all_products', 'track_conversions' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$clean[ $key ] = self::to_bool( $input[ $key ] );
			}
		}
		foreach ( array( 'enabled_categories', 'excluded_categories' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$clean[ $key ] = ProductTargeting::ids( $input[ $key ] );
			}
		}
		if ( array_key_exists( 'placement', $input ) ) {
			$clean['placement'] = Placement::sanitize( $input['placement'] );
		}
		if ( array_key_exists( 'default_category', $input ) ) {
			$clean['default_category']    = TryonCategory::sanitize_category( $input['default_category'] );
			$subcategory                  = isset( $input['default_subcategory'] ) ? $input['default_subcategory'] : '';
			$clean['default_subcategory'] = TryonCategory::sanitize_subcategory( $clean['default_category'], $subcategory );
		}

		return $clean;
	}

	/**
	 * Store default category for the wizard's "What do you sell" answer. Same mapping as the Shopify onboarding:
	 * jewelry and accessories have too many body placements (ring vs necklace) for one default, so they auto-detect.
	 *
	 * @param mixed $primary Answer: a category value or "auto" for a mix.
	 * @return array{default_category: string, default_subcategory: string}
	 */
	public static function defaults_for_primary( $primary ) {
		$map  = array(
			'clothing' => array( 'clothing', 'auto' ),
			'eyewear'  => array( 'eyewear', '' ),
			'footwear' => array( 'footwear', '' ),
			'headwear' => array( 'headwear', '' ),
		);
		$pair = isset( $map[ $primary ] ) ? $map[ $primary ] : array( 'auto', '' );
		return array(
			'default_category'    => $pair[0],
			'default_subcategory' => $pair[1],
		);
	}

	/**
	 * Targeting rules in the shape ProductTargeting expects.
	 *
	 * @param array<string, mixed> $settings Sanitised settings.
	 * @return array<string, mixed>
	 */
	public static function targeting_rules( array $settings ) {
		return array(
			'all_products'        => ! empty( $settings['all_products'] ),
			'enabled_categories'  => isset( $settings['enabled_categories'] ) ? $settings['enabled_categories'] : array(),
			'excluded_categories' => isset( $settings['excluded_categories'] ) ? $settings['excluded_categories'] : array(),
		);
	}

	/**
	 * Form-style boolean: "1", "yes", "on", true.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function to_bool( $value ) {
		return in_array( $value, array( true, 1, '1', 'yes', 'on', 'true' ), true );
	}
}
