<?php
/**
 * The storefront widget config.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

use TryItOn\WooCommerce\Domain\ButtonStyle;
use TryItOn\WooCommerce\Domain\ProductTargeting;
use TryItOn\WooCommerce\Domain\StoreSettings;
use TryItOn\WooCommerce\Domain\TryonCategory;
use TryItOn\WooCommerce\Infra\Config;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Infra\ProductRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the config object the widget script reads, with the same keys as the Shopify Liquid block.
 */
class WidgetConfigBuilder {

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Products.
	 *
	 * @var ProductRepository
	 */
	private $products;

	/**
	 * Constructor.
	 *
	 * @param Options           $options  Options.
	 * @param ProductRepository $products Products.
	 */
	public function __construct( Options $options, ProductRepository $products ) {
		$this->options  = $options;
		$this->products = $products;
	}

	/**
	 * The widget config for a product, or null when the store is not connected or the product is not eligible.
	 *
	 * @param \WC_Product $product  Product (variations are resolved to the parent).
	 * @param string      $block_id Unique id for the root element.
	 * @return array<string, mixed>|null
	 */
	public function build( $product, $block_id ) {
		if ( ! $this->options->is_connected() || $this->options->is_token_invalid() ) {
			return null;
		}
		$product = $this->products->find_parent( $product->get_id() );
		if ( ! $product ) {
			return null;
		}
		$settings = $this->options->settings();
		$rules    = StoreSettings::targeting_rules( $settings );
		if ( ! ProductTargeting::is_eligible( $rules, $this->products->targeting_facts( $product ) ) ) {
			return null;
		}

		$meta     = $this->products->tryon_meta( $product );
		$category = TryonCategory::resolve( $meta['category'], $meta['subcategory'], $settings['default_category'], $settings['default_subcategory'] );
		$images   = $this->products->image_urls( $product );

		$config = array(
			'blockId'          => $block_id,
			'siteKey'          => $this->options->site_key(),
			'embedUrl'         => Config::embed_url(),
			'ingestUrl'        => Config::ingest_url(),
			// Server pages can be cached, so the widget sends product_view from the browser (consent gated like widget_view).
			'trackProductView' => true,
			'productId'        => (string) $product->get_id(),
			'productTitle'     => $product->get_name(),
			'productImages'    => $images['all'],
			'featuredImage'    => $images['featured'],
			'tryonImage'       => $this->products->image_url( $meta['image_id'] ),
			'category'         => $category['category'],
			'subcategory'      => $category['subcategory'],
		);
		return array_merge( $config, ButtonStyle::to_widget_config( $this->options->button_style() ) );
	}
}
