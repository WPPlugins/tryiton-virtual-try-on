<?php
/**
 * Product data the plugin reads and writes.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

use TryItOn\WooCommerce\Domain\ProductTargeting;

defined( 'ABSPATH' ) || exit;

/**
 * Reads product facts for the targeting rules and owns the _tryiton_* product meta.
 */
class ProductRepository {

	const META_MODE        = '_tryiton_mode';
	const META_CATEGORY    = '_tryiton_category';
	const META_SUBCATEGORY = '_tryiton_subcategory';
	const META_IMAGE       = '_tryiton_image';

	/**
	 * A product, resolving variations to their parent. Null when missing.
	 *
	 * @param int $product_id Product or variation id.
	 * @return \WC_Product|null
	 */
	public function find_parent( $product_id ) {
		$product = wc_get_product( (int) $product_id );
		if ( ! $product ) {
			return null;
		}
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			return $parent ? $parent : null;
		}
		return $product;
	}

	/**
	 * The parent products currently in the cart, each once. Empty outside a storefront request or with an empty cart.
	 *
	 * @return \WC_Product[]
	 */
	public function cart_products() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array();
		}
		$products = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = $this->find_parent( isset( $item['product_id'] ) ? (int) $item['product_id'] : 0 );
			if ( $product ) {
				$products[ $product->get_id() ] = $product;
			}
		}
		return array_values( $products );
	}

	/**
	 * Facts for ProductTargeting::is_eligible().
	 *
	 * @param \WC_Product $product Parent product.
	 * @return array<string, mixed>
	 */
	public function targeting_facts( $product ) {
		list( $is_virtual, $is_downloadable ) = $this->intangible_flags( $product );
		return array(
			'mode'            => $this->mode( $product ),
			'category_ids'    => $this->category_ids_with_ancestors( $product->get_id() ),
			'is_virtual'      => $is_virtual,
			'is_downloadable' => $is_downloadable,
		);
	}

	/**
	 * Per-product show setting: default, always or never.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function mode( $product ) {
		return ProductTargeting::sanitize_mode( $product->get_meta( self::META_MODE, true ) );
	}

	/**
	 * Try-on meta: category, subcategory and image attachment id.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{category: string, subcategory: string, image_id: int}
	 */
	public function tryon_meta( $product ) {
		return array(
			'category'    => (string) $product->get_meta( self::META_CATEGORY, true ),
			'subcategory' => (string) $product->get_meta( self::META_SUBCATEGORY, true ),
			'image_id'    => (int) $product->get_meta( self::META_IMAGE, true ),
		);
	}

	/**
	 * Saves the try-on meta right away.
	 *
	 * @param \WC_Product          $product Product.
	 * @param array<string, mixed> $meta    Keys mode, category, subcategory, image_id.
	 * @return void
	 */
	public function save_tryon_meta( $product, array $meta ) {
		$this->apply_tryon_meta( $product, $meta );
		$product->save_meta_data();
	}

	/**
	 * Sets the try-on meta on the object without saving it, for hooks where WooCommerce saves the product afterwards.
	 * Values must already be sanitised. Empty values delete the meta.
	 *
	 * @param \WC_Product          $product Product.
	 * @param array<string, mixed> $meta    Keys mode, category, subcategory, image_id.
	 * @return void
	 */
	public function apply_tryon_meta( $product, array $meta ) {
		$map = array(
			'mode'        => self::META_MODE,
			'category'    => self::META_CATEGORY,
			'subcategory' => self::META_SUBCATEGORY,
			'image_id'    => self::META_IMAGE,
		);
		foreach ( $map as $key => $meta_key ) {
			if ( ! array_key_exists( $key, $meta ) ) {
				continue;
			}
			$value = $meta[ $key ];
			if ( '' === $value || 0 === $value || ProductTargeting::MODE_DEFAULT === $value ) {
				$product->delete_meta_data( $meta_key );
			} else {
				$product->update_meta_data( $meta_key, $value );
			}
		}
	}

	/**
	 * Sets the show mode on several products (bulk actions).
	 *
	 * @param int[]  $product_ids Product ids.
	 * @param string $mode        A valid mode.
	 * @return int Number of products changed.
	 */
	public function set_mode_bulk( array $product_ids, $mode ) {
		$changed = 0;
		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( (int) $product_id );
			if ( $product ) {
				$this->save_tryon_meta( $product, array( 'mode' => $mode ) );
				++$changed;
			}
		}
		return $changed;
	}

	/**
	 * Absolute URLs of the product's featured and gallery images (large size).
	 *
	 * @param \WC_Product $product Product.
	 * @return array{featured: string, all: string[]}
	 */
	public function image_urls( $product ) {
		$featured = $this->image_url( (int) $product->get_image_id() );
		$all      = '' !== $featured ? array( $featured ) : array();
		foreach ( $product->get_gallery_image_ids() as $image_id ) {
			$url = $this->image_url( (int) $image_id );
			if ( '' !== $url ) {
				$all[] = $url;
			}
		}
		return array(
			'featured' => $featured,
			'all'      => array_values( array_unique( $all ) ),
		);
	}

	/**
	 * Absolute URL of an attachment in the "large" size, or ''.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return string
	 */
	public function image_url( $attachment_id ) {
		if ( $attachment_id <= 0 ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $attachment_id, 'large' );
		return is_string( $url ) ? $this->absolute_url( $url ) : '';
	}

	/**
	 * The product's product_cat term ids plus all their ancestors.
	 *
	 * @param int $product_id Product id.
	 * @return int[]
	 */
	private function category_ids_with_ancestors( $product_id ) {
		$ids = wc_get_product_term_ids( $product_id, 'product_cat' );
		foreach ( $ids as $term_id ) {
			$ids = array_merge( $ids, get_ancestors( (int) $term_id, 'product_cat', 'taxonomy' ) );
		}
		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	/**
	 * Whether the product never ships (virtual) and whether it is only a download. Variable products count as
	 * physical if any variation ships, like Shopify's "any variant requires shipping".
	 *
	 * @param \WC_Product $product Product.
	 * @return array{0: bool, 1: bool}
	 */
	private function intangible_flags( $product ) {
		$items = array( $product );
		if ( $product->is_type( 'variable' ) ) {
			$items = array_filter( array_map( 'wc_get_product', $product->get_children() ) );
		}
		if ( ! $items ) {
			return array( $product->is_virtual(), $product->is_downloadable() && $product->is_virtual() );
		}
		$all_virtual       = true;
		$all_download_only = true;
		foreach ( $items as $item ) {
			$all_virtual       = $all_virtual && $item->is_virtual();
			$all_download_only = $all_download_only && $item->is_downloadable() && $item->is_virtual();
		}
		return array( $all_virtual, $all_download_only );
	}

	/**
	 * Makes protocol-relative or root-relative URLs absolute, so the backend can fetch them.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function absolute_url( $url ) {
		if ( 0 === strpos( $url, '//' ) ) {
			return ( is_ssl() ? 'https:' : 'http:' ) . $url;
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return home_url( $url );
		}
		return $url;
	}
}
