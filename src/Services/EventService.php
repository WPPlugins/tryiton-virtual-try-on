<?php
/**
 * Server-side storefront events: add to cart, checkout start and purchase.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

use TryItOn\WooCommerce\Domain\EventPayloads;
use TryItOn\WooCommerce\Domain\ProductTargeting;
use TryItOn\WooCommerce\Domain\StoreSettings;
use TryItOn\WooCommerce\Infra\BackendClient;
use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Infra\OrderRepository;
use TryItOn\WooCommerce\Infra\ProductRepository;
use TryItOn\WooCommerce\Infra\Scheduler;

defined( 'ABSPATH' ) || exit;

/**
 * Queues events in Action Scheduler and sends them with retries. Sending from PHP works with any theme and with the
 * block checkout, where a browser beacon would be fragile.
 */
class EventService {

	const SEND_HOOK = 'tryiton_send_event';

	const MAX_ATTEMPTS = 3;

	/**
	 * How long a counted cart stays counted. A refresh, a back button or a second tab inside this window is the same checkout.
	 */
	const CHECKOUT_DEDUPE_TTL = 86400;

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Backend client.
	 *
	 * @var BackendClient
	 */
	private $client;

	/**
	 * Scheduler.
	 *
	 * @var Scheduler
	 */
	private $scheduler;

	/**
	 * Products.
	 *
	 * @var ProductRepository
	 */
	private $products;

	/**
	 * Orders.
	 *
	 * @var OrderRepository
	 */
	private $orders;

	/**
	 * Visitor ids.
	 *
	 * @var VisitorIdService
	 */
	private $visitors;

	/**
	 * Constructor.
	 *
	 * @param Options           $options   Options.
	 * @param BackendClient     $client    Backend client.
	 * @param Scheduler         $scheduler Scheduler.
	 * @param ProductRepository $products  Products.
	 * @param OrderRepository   $orders    Orders.
	 * @param VisitorIdService  $visitors  Visitor ids.
	 */
	public function __construct( Options $options, BackendClient $client, Scheduler $scheduler, ProductRepository $products, OrderRepository $orders, VisitorIdService $visitors ) {
		$this->options   = $options;
		$this->client    = $client;
		$this->scheduler = $scheduler;
		$this->products  = $products;
		$this->orders    = $orders;
		$this->visitors  = $visitors;
	}

	/**
	 * Queues an add_to_cart event when the shopper has a visitor id and the product shows the button.
	 *
	 * @param int $product_id Product or variation id.
	 * @return bool Whether an event was queued.
	 */
	public function queue_add_to_cart( $product_id ) {
		$client_id = $this->visitors->current();
		if ( '' === $client_id || ! $this->options->is_connected() ) {
			return false;
		}
		$product = $this->products->find_parent( $product_id );
		if ( ! $product ) {
			return false;
		}
		$rules = StoreSettings::targeting_rules( $this->options->settings() );
		if ( ! ProductTargeting::is_eligible( $rules, $this->products->targeting_facts( $product ) ) ) {
			return false;
		}
		$payload = EventPayloads::add_to_cart( $client_id, $this->shop_host(), $product->get_id(), $product->get_name() );
		$this->scheduler->enqueue_async( self::SEND_HOOK, array( $payload, 1 ) );
		return true;
	}

	/**
	 * Queues a checkout_start event when the shopper has a visitor id and the cart holds at least one product that shows
	 * the button. Skipped without a visitor id (no consent), like every other event. Sent once per visitor and cart: the
	 * checkout page renders on every load and refresh, so the same set of eligible products is claimed for a day.
	 *
	 * @return bool Whether an event was queued.
	 */
	public function queue_checkout_start() {
		$client_id = $this->visitors->current();
		if ( '' === $client_id || ! $this->options->is_connected() ) {
			return false;
		}
		$rules       = StoreSettings::targeting_rules( $this->options->settings() );
		$product_ids = array();
		foreach ( $this->products->cart_products() as $product ) {
			if ( ProductTargeting::is_eligible( $rules, $this->products->targeting_facts( $product ) ) ) {
				$product_ids[] = (int) $product->get_id();
			}
		}
		if ( ! $product_ids ) {
			return false;
		}
		sort( $product_ids );
		// Claim before queueing, so a second load never queues the same cart again.
		$claim = 'checkout_' . md5( $client_id . '|' . implode( ',', array_unique( $product_ids ) ) );
		if ( null !== $this->options->get_cache( $claim ) ) {
			return false;
		}
		$this->options->set_cache( $claim, '1', self::CHECKOUT_DEDUPE_TTL );
		$this->scheduler->enqueue_async( self::SEND_HOOK, array( EventPayloads::checkout_start( $client_id, $this->shop_host() ), 1 ) );
		return true;
	}

	/**
	 * Copies the shopper's visitor id onto a new order, so the purchase can be attributed later.
	 *
	 * @param \WC_Order $order New order.
	 * @return void
	 */
	public function capture_visitor( $order ) {
		$client_id = $this->visitors->current();
		if ( '' !== $client_id && '' === $this->orders->visitor_id( $order ) ) {
			$this->orders->set_visitor_id( $order, $client_id );
		}
	}

	/**
	 * Queues the purchase event for a paid order, once per order.
	 *
	 * @param int $order_id Order id.
	 * @return bool Whether an event was queued.
	 */
	public function queue_purchase( $order_id ) {
		if ( ! $this->options->is_connected() ) {
			return false;
		}
		$order = $this->orders->find( $order_id );
		if ( ! $order ) {
			return false;
		}
		$client_id = $this->orders->visitor_id( $order );
		if ( '' === $client_id ) {
			return false;
		}
		$payload = EventPayloads::purchase(
			$client_id,
			$this->shop_host(),
			(string) $order->get_id(),
			$order->get_currency(),
			$this->orders->line_rows( $order )
		);
		// Check before claiming: a claim on an order with nothing to send would block every later attempt.
		if ( ! $payload['lineItems'] || ! $this->orders->claim_purchase_sent( $order ) ) {
			return false;
		}
		$this->scheduler->enqueue_async( self::SEND_HOOK, array( $payload, 1 ) );
		return true;
	}

	/**
	 * Sends a queued event. On failure it reschedules itself with backoff, up to MAX_ATTEMPTS tries in total.
	 *
	 * @param mixed $payload Event body.
	 * @param mixed $attempt 1-based attempt number.
	 * @return bool Whether the event was delivered.
	 */
	public function send( $payload, $attempt ) {
		$site_key = $this->options->site_key();
		if ( ! is_array( $payload ) || '' === $site_key ) {
			return false;
		}
		$attempt = max( 1, (int) $attempt );
		try {
			$this->client->send_storefront_event( $site_key, $payload );
			return true;
		} catch ( BackendException $e ) {
			if ( $attempt < self::MAX_ATTEMPTS ) {
				$this->scheduler->schedule_single( time() + EventPayloads::retry_delay( $attempt ), self::SEND_HOOK, array( $payload, $attempt + 1 ) );
			} elseif ( function_exists( 'wc_get_logger' ) ) {
				wc_get_logger()->warning( 'Storefront event dropped after ' . $attempt . ' attempts: ' . $e->getMessage(), array( 'source' => 'tryiton' ) );
			}
			return false;
		}
	}

	/**
	 * The store host, the "shop" field of every event. Includes a non-default port, like location.host in the widget.
	 *
	 * @return string
	 */
	private function shop_host() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$port = wp_parse_url( home_url(), PHP_URL_PORT );
		if ( ! is_string( $host ) ) {
			return '';
		}
		return $port ? $host . ':' . $port : $host;
	}
}
