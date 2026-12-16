<?php
/**
 * The "Virtual try-on" tab in the product editor.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\ProductTargeting;
use TryItOn\WooCommerce\Domain\TryonCategory;
use TryItOn\WooCommerce\Infra\ProductRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Per-product show mode, category, subcategory and try-on image.
 */
class ProductDataTab {

	const NONCE = 'tryiton_product_tab';

	/**
	 * Products.
	 *
	 * @var ProductRepository
	 */
	private $products;

	/**
	 * Constructor.
	 *
	 * @param ProductRepository $products Products.
	 */
	public function __construct( ProductRepository $products ) {
		$this->products = $products;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}

	/**
	 * Adds the tab.
	 *
	 * @param array<string, array<string, mixed>> $tabs Tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_tab( $tabs ) {
		$tabs['tryiton'] = array(
			'label'    => __( 'Virtual try-on', 'tryiton-virtual-try-on' ),
			'target'   => 'tryiton_product_data',
			'class'    => array(),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Renders the panel.
	 *
	 * @return void
	 */
	public function render_panel() {
		global $product_object;
		if ( ! $product_object instanceof \WC_Product ) {
			return;
		}
		$mode  = $this->products->mode( $product_object );
		$meta  = $this->products->tryon_meta( $product_object );
		$image = $this->products->image_url( $meta['image_id'] );
		$modes = array(
			ProductTargeting::MODE_DEFAULT => __( 'Use the store rules', 'tryiton-virtual-try-on' ),
			ProductTargeting::MODE_ALWAYS  => __( 'Always show', 'tryiton-virtual-try-on' ),
			ProductTargeting::MODE_NEVER   => __( 'Never show', 'tryiton-virtual-try-on' ),
		);

		echo '<div id="tryiton_product_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		wp_nonce_field( self::NONCE, 'tryiton_product_nonce' );

		echo '<p class="form-field"><label for="tryiton_mode">' . esc_html__( 'Try-on button', 'tryiton-virtual-try-on' ) . '</label>';
		Fields::select( 'tryiton_mode', 'tryiton_mode', $modes, $mode );
		echo '</p>';

		echo '<p class="form-field"><label for="tryiton_category">' . esc_html__( 'Try-on category', 'tryiton-virtual-try-on' ) . '</label>';
		Fields::category_pair( 'tryiton_', 'tryiton_', $meta['category'], $meta['subcategory'], __( 'Store default', 'tryiton-virtual-try-on' ) );
		echo '</p>';

		echo '<p class="form-field tryiton-image-field"><label>' . esc_html__( 'Try-on image', 'tryiton-virtual-try-on' ) . '</label>';
		printf( '<input type="hidden" id="tryiton_image" name="tryiton_image" value="%s">', esc_attr( $meta['image_id'] ? (string) $meta['image_id'] : '' ) );
		printf( '<img id="tryiton_image_preview" src="%1$s" alt="" %2$s>', esc_url( $image ), '' === $image ? 'hidden' : '' );
		printf( '<button type="button" class="button" id="tryiton_image_choose">%s</button> ', esc_html__( 'Choose image', 'tryiton-virtual-try-on' ) );
		printf( '<button type="button" class="button-link" id="tryiton_image_remove" %2$s>%1$s</button>', esc_html__( 'Remove', 'tryiton-virtual-try-on' ), '' === $image ? 'hidden' : '' );
		echo '<span class="description">' . esc_html__( 'Optional. A clean photo of the item on a plain background gives the best results. Without one we use the product image.', 'tryiton-virtual-try-on' ) . '</span>';
		echo '</p>';

		echo '</div></div>';
	}

	/**
	 * Saves the tab's fields. WooCommerce saves the product right after this hook.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @return void
	 */
	public function save( $product ) {
		if ( ! isset( $_POST['tryiton_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['tryiton_product_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		$mode        = isset( $_POST['tryiton_mode'] ) ? sanitize_key( wp_unslash( $_POST['tryiton_mode'] ) ) : '';
		$category    = isset( $_POST['tryiton_category'] ) ? TryonCategory::sanitize_category( sanitize_key( wp_unslash( $_POST['tryiton_category'] ) ) ) : '';
		$subcategory = isset( $_POST['tryiton_subcategory'] ) ? sanitize_key( wp_unslash( $_POST['tryiton_subcategory'] ) ) : '';
		$image_id    = isset( $_POST['tryiton_image'] ) ? absint( $_POST['tryiton_image'] ) : 0;
		if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
			$image_id = 0;
		}

		$this->products->apply_tryon_meta(
			$product,
			array(
				'mode'        => ProductTargeting::sanitize_mode( $mode ),
				'category'    => $category,
				'subcategory' => '' !== $category ? TryonCategory::sanitize_subcategory( $category, $subcategory ) : '',
				'image_id'    => $image_id,
			)
		);
	}
}
