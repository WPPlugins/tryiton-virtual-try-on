<?php
/**
 * WooCommerce hooks that produce storefront events.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Storefront;

use TryItOn\WooCommerce\Services\EventService;

defined( 'ABSPATH' ) || exit;

/**
 * Maps cart, checkout and payment hooks onto EventService. The browser sends the widget beacons (widget_view,
 * widget_open, product_view and the widget_* error and cart ones).
 */
class EventHooks {

	/**
	 * Events.
	 *
	 * @var EventService
	 */
	private $events;

	/**
	 * Constructor.
	 *
	 * @param EventService $events Events.
	 */
	public function __construct( EventService $events ) {
		$this->events = $events;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_add_to_cart', array( $this, 'on_add_to_cart' ), 10, 2 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'on_checkout_start' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'on_checkout_block' ) );
		add_action( 'woocommerce_checkout_order_created', array( $this, 'on_order_created' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_order_created' ) );
		add_action( 'woocommerce_payment_complete', array( $this, 'on_order_paid' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'on_order_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'on_order_paid' ) );
		add_action( EventService::SEND_HOOK, array( $this->events, 'send' ), 10, 2 );
	}

	/**
	 * Add-to-cart from any source: the product form, AJAX buttons or the Store API.
	 *
	 * @param string $cart_item_key Cart item key (unused).
	 * @param int    $product_id    Parent product id.
	 * @return void
	 */
	public function on_add_to_cart( $cart_item_key, $product_id ) {
		unset( $cart_item_key );
		$this->events->queue_add_to_cart( absint( $product_id ) );
	}

	/**
	 * The classic checkout form is about to render.
	 *
	 * @return void
	 */
	public function on_checkout_start() {
		$this->events->queue_checkout_start();
	}

	/**
	 * The block checkout renders on the server first, so this is its checkout start. Passes the content through.
	 *
	 * @param mixed $content Block HTML.
	 * @return mixed
	 */
	public function on_checkout_block( $content ) {
		if ( ! is_admin() ) {
			$this->events->queue_checkout_start();
		}
		return $content;
	}

	/**
	 * Classic and block checkout both pass the new order.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public function on_order_created( $order ) {
		if ( $order instanceof \WC_Order ) {
			$this->events->capture_visitor( $order );
		}
	}

	/**
	 * Payment complete or the order moved to processing/completed. EventService makes sure it is sent once.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function on_order_paid( $order_id ) {
		$this->events->queue_purchase( absint( $order_id ) );
	}
}
