<?php
/**
 * GENERATED from tryiton/shared/tryon.js by tryiton/shared/sync.mjs. Do not edit here.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Generated;

defined( 'ABSPATH' ) || exit;

/**
 * Try-on category dropdown rows (TRYON_CATEGORIES).
 */
final class Categories {

	const DEFAULT_CATEGORY = 'auto';

	/**
	 * Rows of value, label and subcategory rows. Labels are translated into the site or admin language.
	 *
	 * @return array<int, array{value: string, label: string, subs: array<int, array{value: string, label: string}>}>
	 */
	public static function all() {
		return array(
			array(
				'value' => 'auto',
				'label' => __( 'Auto', 'tryiton-virtual-try-on' ),
				'subs'  => array(  ),
			),
			array(
				'value' => 'clothing',
				'label' => __( 'Clothing', 'tryiton-virtual-try-on' ),
				'subs'  => array( array( 'value' => 'auto', 'label' => __( 'Auto', 'tryiton-virtual-try-on' ) ), array( 'value' => 'tops', 'label' => __( 'Tops', 'tryiton-virtual-try-on' ) ), array( 'value' => 'bottoms', 'label' => __( 'Bottoms', 'tryiton-virtual-try-on' ) ), array( 'value' => 'dresses', 'label' => __( 'Dresses', 'tryiton-virtual-try-on' ) ) ),
			),
			array(
				'value' => 'eyewear',
				'label' => __( 'Eyewear', 'tryiton-virtual-try-on' ),
				'subs'  => array(  ),
			),
			array(
				'value' => 'footwear',
				'label' => __( 'Footwear', 'tryiton-virtual-try-on' ),
				'subs'  => array(  ),
			),
			array(
				'value' => 'headwear',
				'label' => __( 'Headwear', 'tryiton-virtual-try-on' ),
				'subs'  => array(  ),
			),
			array(
				'value' => 'jewelry',
				'label' => __( 'Jewelry', 'tryiton-virtual-try-on' ),
				'subs'  => array( array( 'value' => 'rings', 'label' => __( 'Rings', 'tryiton-virtual-try-on' ) ), array( 'value' => 'earrings', 'label' => __( 'Earrings', 'tryiton-virtual-try-on' ) ), array( 'value' => 'necklaces', 'label' => __( 'Necklaces', 'tryiton-virtual-try-on' ) ), array( 'value' => 'bracelets', 'label' => __( 'Bracelets', 'tryiton-virtual-try-on' ) ), array( 'value' => 'anklets', 'label' => __( 'Anklets', 'tryiton-virtual-try-on' ) ) ),
			),
			array(
				'value' => 'accessories',
				'label' => __( 'Accessories', 'tryiton-virtual-try-on' ),
				'subs'  => array( array( 'value' => 'watches', 'label' => __( 'Watches', 'tryiton-virtual-try-on' ) ), array( 'value' => 'belts', 'label' => __( 'Belts', 'tryiton-virtual-try-on' ) ), array( 'value' => 'scarves', 'label' => __( 'Scarves', 'tryiton-virtual-try-on' ) ), array( 'value' => 'bags', 'label' => __( 'Bags', 'tryiton-virtual-try-on' ) ), array( 'value' => 'gloves', 'label' => __( 'Gloves', 'tryiton-virtual-try-on' ) ), array( 'value' => 'ties', 'label' => __( 'Ties', 'tryiton-virtual-try-on' ) ) ),
			),
		);
	}

	/**
	 * Category values and their subcategory values, without labels. Pure PHP (no translation calls), for the Domain layer.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function values() {
		return array(
			'auto' => array(),
			'clothing' => array( 'auto', 'tops', 'bottoms', 'dresses' ),
			'eyewear' => array(),
			'footwear' => array(),
			'headwear' => array(),
			'jewelry' => array( 'rings', 'earrings', 'necklaces', 'bracelets', 'anklets' ),
			'accessories' => array( 'watches', 'belts', 'scarves', 'bags', 'gloves', 'ties' ),
		);
	}
}
