<?php
/**
 * Renders the try-on button on product pages.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Storefront;

use TryItOn\WooCommerce\Domain\ButtonStyle;
use TryItOn\WooCommerce\Domain\Placement;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Services\WidgetConfigBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Three entry points share one renderer: the classic template hook, the [tryiton_button] shortcode and the
 * tryiton/try-on-button block. A guard keeps it to one button per product per request.
 */
class WidgetRenderer {

	const SHORTCODE = 'tryiton_button';

	/**
	 * Block name from blocks/try-on-button/block.json.
	 */
	const BLOCK_NAME = 'tryiton/try-on-button';

	/**
	 * Products already rendered in this request.
	 *
	 * @var array<int, bool>
	 */
	private $rendered = array();

	/**
	 * Config builder.
	 *
	 * @var WidgetConfigBuilder
	 */
	private $builder;

	/**
	 * Assets.
	 *
	 * @var Assets
	 */
	private $assets;

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param WidgetConfigBuilder $builder Config builder.
	 * @param Assets              $assets  Assets.
	 * @param Options             $options Options.
	 */
	public function __construct( WidgetConfigBuilder $builder, Assets $assets, Options $options ) {
		$this->builder = $builder;
		$this->assets  = $assets;
		$this->options = $options;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		$hook = Placement::hook_for( Placement::sanitize( $this->options->settings()['placement'] ) );
		if ( $hook ) {
			add_action( $hook[0], array( $this, 'render_current' ), $hook[1] );
		}
		add_shortcode( self::SHORTCODE, array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'hooked_block_types', array( $this, 'filter_hooked_blocks' ), 10, 2 );
	}

	/**
	 * Keeps WordPress from auto-inserting the block (block.json blockHooks) when the merchant chose manual placement.
	 *
	 * @param string[] $hooked_block_types Block types hooked next to the anchor.
	 * @param string   $relative_position  Position relative to the anchor block.
	 * @return string[]
	 */
	public function filter_hooked_blocks( $hooked_block_types, $relative_position ) {
		unset( $relative_position );
		if ( Placement::MANUAL !== Placement::sanitize( $this->options->settings()['placement'] ) ) {
			return $hooked_block_types;
		}
		return array_values( array_diff( (array) $hooked_block_types, array( self::BLOCK_NAME ) ) );
	}

	/**
	 * Registers the server-rendered block.
	 *
	 * @return void
	 */
	public function register_block() {
		register_block_type( TRYITON_PLUGIN_DIR . 'blocks/try-on-button', array( 'render_callback' => array( $this, 'render_block' ) ) );
	}

	/**
	 * Classic hook callback: prints the button for the global product.
	 *
	 * @return void
	 */
	public function render_current() {
		global $product;
		if ( $product instanceof \WC_Product ) {
			echo $this->render_for_product( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
	}

	/**
	 * Shortcode callback. [tryiton_button] or [tryiton_button product_id="123"].
	 *
	 * @param array<string, string>|string $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'product_id' => 0 ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		return $this->render_for_id( absint( $atts['product_id'] ) );
	}

	/**
	 * Block render callback.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Inner content (unused).
	 * @param \WP_Block|null       $block      Block instance, for the postId context.
	 * @return string
	 */
	public function render_block( $attributes, $content = '', $block = null ) {
		unset( $content );
		$product_id = isset( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0;
		if ( ! $product_id && $block instanceof \WP_Block && isset( $block->context['postId'] ) ) {
			$product_id = absint( $block->context['postId'] );
		}
		if ( ! $product_id && $this->is_editor_request() ) {
			return $this->editor_preview();
		}
		return $this->render_for_id( $product_id );
	}

	/**
	 * Markup for a product id, or the current product when the id is 0.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	private function render_for_id( $product_id ) {
		if ( ! $product_id ) {
			global $product;
			return $product instanceof \WC_Product ? $this->render_for_product( $product ) : '';
		}
		$found = wc_get_product( $product_id );
		return $found && $this->can_view( $found ) ? $this->render_for_product( $found ) : '';
	}

	/**
	 * Whether the current visitor may see this product. The shortcode and block take any id, so without this a
	 * Contributor could preview a post and read the name and images of a draft or private product.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return bool
	 */
	private function can_view( $product ) {
		// A variation is only as visible as its parent, and a disabled variation is itself private.
		$ids = array_unique( array_filter( array( $product->get_id(), $product->get_parent_id() ) ) );
		foreach ( $ids as $id ) {
			if ( post_password_required( $id ) ) {
				return false;
			}
			if ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'read_post', $id ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Root element plus the inline config, like the Liquid block. Empty when not eligible or already rendered.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function render_for_product( $product ) {
		$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		if ( isset( $this->rendered[ $product_id ] ) ) {
			return '';
		}
		$block_id = 'wc-' . $product_id;
		$config   = $this->builder->build( $product, $block_id );
		if ( null === $config ) {
			return '';
		}
		$this->rendered[ $product_id ] = true;
		$this->assets->enqueue();

		// JSON_HEX_TAG keeps a product title like "</script>" from closing the tag early.
		$script = '(function(){var c=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';'
			. 'if(window.TryItOnWidget){window.TryItOnWidget.init(c);}'
			. 'else{window.__tryitonConfigs=window.__tryitonConfigs||[];window.__tryitonConfigs.push(c);}})();';

		return sprintf(
			'<div id="%1$s" class="tryiton-widget-root" data-block-id="%2$s"></div>',
			esc_attr( 'tryiton-widget-' . $block_id ),
			esc_attr( $block_id )
		) . wp_get_inline_script_tag( $script );
	}

	/**
	 * A static button for the block editor, where no product is in context.
	 *
	 * @return string
	 */
	private function editor_preview() {
		$style = ButtonStyle::to_widget_config( $this->options->button_style() );
		$label = '' !== $style['buttonText'] ? $style['buttonText'] : __( 'Try it on virtually', 'tryiton-virtual-try-on' );
		return sprintf(
			'<div class="tryiton-widget-root"><button type="button" disabled style="%1$s">%2$s</button></div>',
			esc_attr( 'padding:12px 22px;border:none;border-radius:8px;color:' . $style['buttonTextColor'] . ';background:' . $style['buttonPrimaryColor'] ),
			esc_html( $label )
		);
	}

	/**
	 * Whether this is a block editor preview request (ServerSideRender goes through the REST API).
	 *
	 * @return bool
	 */
	private function is_editor_request() {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}
}
