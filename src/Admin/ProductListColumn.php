<?php
/**
 * Try-on column and bulk actions on the Products list.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\ProductTargeting;
use TryItOn\WooCommerce\Domain\StoreSettings;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Infra\ProductRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Shows whether each product gets the button, and lets merchants switch many products at once.
 */
class ProductListColumn {

	const COLUMN = 'tryiton';

	const ACTION_ENABLE  = 'tryiton_enable';
	const ACTION_DISABLE = 'tryiton_disable';

	/**
	 * Products.
	 *
	 * @var ProductRepository
	 */
	private $products;

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Targeting rules, read once per request.
	 *
	 * @var array<string, mixed>|null
	 */
	private $rules = null;

	/**
	 * Constructor.
	 *
	 * @param ProductRepository $products Products.
	 * @param Options           $options  Options.
	 */
	public function __construct( ProductRepository $products, Options $options ) {
		$this->products = $products;
		$this->options  = $options;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'manage_edit-product_columns', array( $this, 'add_column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'bulk_actions-edit-product', array( $this, 'add_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle_bulk_action' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'bulk_notice' ) );
	}

	/**
	 * Adds the column before the date.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function add_column( $columns ) {
		$result = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$result[ self::COLUMN ] = __( 'Try-on', 'tryiton-virtual-try-on' );
			}
			$result[ $key ] = $label;
		}
		if ( ! isset( $result[ self::COLUMN ] ) ) {
			$result[ self::COLUMN ] = __( 'Try-on', 'tryiton-virtual-try-on' );
		}
		return $result;
	}

	/**
	 * Prints the status for one product.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product id.
	 * @return void
	 */
	public function render_column( $column, $post_id ) {
		if ( self::COLUMN !== $column ) {
			return;
		}
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		if ( null === $this->rules ) {
			$this->rules = StoreSettings::targeting_rules( $this->options->settings() );
		}
		$facts = $this->products->targeting_facts( $product );
		$shown = ProductTargeting::is_eligible( $this->rules, $facts );
		$label = $shown ? __( 'Shown', 'tryiton-virtual-try-on' ) : __( 'Hidden', 'tryiton-virtual-try-on' );
		if ( ProductTargeting::MODE_ALWAYS === $facts['mode'] && $shown ) {
			$label = __( 'Always', 'tryiton-virtual-try-on' );
		} elseif ( ProductTargeting::MODE_NEVER === $facts['mode'] ) {
			$label = __( 'Never', 'tryiton-virtual-try-on' );
		}
		printf(
			'<span class="tryiton-status %1$s"><span class="dashicons %2$s" aria-hidden="true"></span> %3$s</span>',
			$shown ? 'is-on' : 'is-off',
			$shown ? 'dashicons-yes-alt' : 'dashicons-minus',
			esc_html( $label )
		);
	}

	/**
	 * Adds the bulk actions.
	 *
	 * @param array<string, string> $actions Actions.
	 * @return array<string, string>
	 */
	public function add_bulk_actions( $actions ) {
		$actions[ self::ACTION_ENABLE ]  = __( 'Enable try-on', 'tryiton-virtual-try-on' );
		$actions[ self::ACTION_DISABLE ] = __( 'Disable try-on', 'tryiton-virtual-try-on' );
		return $actions;
	}

	/**
	 * Applies a bulk action. Core has already checked the bulk-posts nonce.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $post_ids Selected products.
	 * @return string
	 */
	public function handle_bulk_action( $redirect, $action, $post_ids ) {
		if ( ! in_array( $action, array( self::ACTION_ENABLE, self::ACTION_DISABLE ), true ) || ! current_user_can( AdminUi::CAPABILITY ) ) {
			return $redirect;
		}
		$mode    = self::ACTION_ENABLE === $action ? ProductTargeting::MODE_ALWAYS : ProductTargeting::MODE_NEVER;
		$changed = $this->products->set_mode_bulk( array_map( 'absint', (array) $post_ids ), $mode );
		return add_query_arg(
			array(
				'tryiton_bulk'    => self::ACTION_ENABLE === $action ? 'enabled' : 'disabled',
				'tryiton_changed' => $changed,
			),
			$redirect
		);
	}

	/**
	 * Confirms a bulk action.
	 *
	 * @return void
	 */
	public function bulk_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( ! isset( $_GET['tryiton_bulk'], $_GET['tryiton_changed'] ) ) {
			return;
		}
		$count   = absint( $_GET['tryiton_changed'] );
		$enabled = 'enabled' === sanitize_key( wp_unslash( $_GET['tryiton_bulk'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		/* translators: %d: number of products. */
		$message = _n( 'Try-on disabled on %d product.', 'Try-on disabled on %d products.', $count, 'tryiton-virtual-try-on' );
		if ( $enabled ) {
			/* translators: %d: number of products. */
			$message = _n( 'Try-on enabled on %d product.', 'Try-on enabled on %d products.', $count, 'tryiton-virtual-try-on' );
		}
		AdminUi::notice( 'success', sprintf( $message, $count ) );
	}
}
