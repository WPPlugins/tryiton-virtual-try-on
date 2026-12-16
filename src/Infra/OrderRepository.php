<?php
/**
 * Order data the plugin reads and writes.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

defined( 'ABSPATH' ) || exit;

/**
 * Owns the _tryiton_* order meta. Uses the WC_Order CRUD API only, so it works with HPOS and legacy post storage.
 */
class OrderRepository {

	const META_VISITOR_ID    = '_tryiton_visitor_id';
	const META_PURCHASE_SENT = '_tryiton_purchase_sent';

	const MAX_ORDERS_PER_EMAIL = 200;

	/**
	 * An order by id, or null.
	 *
	 * @param int $order_id Order id.
	 * @return \WC_Order|null
	 */
	public function find( $order_id ) {
		$order = wc_get_order( (int) $order_id );
		return $order instanceof \WC_Order ? $order : null;
	}

	/**
	 * Stores the shopper's visitor id on the order.
	 *
	 * @param \WC_Order $order      Order.
	 * @param string    $visitor_id Sanitised visitor id.
	 * @return void
	 */
	public function set_visitor_id( $order, $visitor_id ) {
		$order->update_meta_data( self::META_VISITOR_ID, $visitor_id );
		$order->save_meta_data();
	}

	/**
	 * The visitor id stored on the order, or ''.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public function visitor_id( $order ) {
		return (string) $order->get_meta( self::META_VISITOR_ID, true );
	}

	/**
	 * Claims the right to send the purchase event. Returns false if it was already claimed, so the event goes once.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public function claim_purchase_sent( $order ) {
		// Re-read from storage: payment_complete and the status hooks can fire in the same request on stale objects.
		$fresh = $this->find( $order->get_id() );
		if ( ! $fresh || '' !== (string) $fresh->get_meta( self::META_PURCHASE_SENT, true ) ) {
			return false;
		}
		$fresh->update_meta_data( self::META_PURCHASE_SENT, (string) time() );
		$fresh->save_meta_data();
		return true;
	}

	/**
	 * Line items as plain rows: parent product id, name, line total and line tax.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int, array{product_id: int, title: string, total: float, tax: float}>
	 */
	public function line_rows( $order ) {
		$rows = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			$rows[]  = array(
				'product_id' => (int) $item->get_product_id(),
				'title'      => $product ? $product->get_name() : $item->get_name(),
				'total'      => (float) $item->get_total(),
				'tax'        => (float) $item->get_total_tax(),
			);
		}
		return $rows;
	}

	/**
	 * Distinct visitor ids on the orders placed with a billing email.
	 *
	 * @param string $email Billing email.
	 * @return string[]
	 */
	public function visitor_ids_for_email( $email ) {
		$ids = array();
		foreach ( $this->orders_for_email( $email ) as $order ) {
			$visitor_id = $this->visitor_id( $order );
			if ( '' !== $visitor_id ) {
				$ids[] = $visitor_id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Removes the visitor id from every order placed with a billing email.
	 *
	 * @param string $email Billing email.
	 * @return int Number of orders changed.
	 */
	public function forget_visitor_ids_for_email( $email ) {
		$changed = 0;
		foreach ( $this->orders_for_email( $email ) as $order ) {
			if ( '' !== $this->visitor_id( $order ) ) {
				$order->delete_meta_data( self::META_VISITOR_ID );
				$order->save_meta_data();
				++$changed;
			}
		}
		return $changed;
	}

	/**
	 * Orders placed with a billing email, any status.
	 *
	 * @param string $email Billing email.
	 * @return \WC_Order[]
	 */
	private function orders_for_email( $email ) {
		$orders = wc_get_orders(
			array(
				'billing_email' => $email,
				'limit'         => self::MAX_ORDERS_PER_EMAIL,
				'type'          => 'shop_order',
				'status'        => array_keys( wc_get_order_statuses() ),
			)
		);
		return is_array( $orders ) ? array_filter( $orders, array( $this, 'is_order' ) ) : array();
	}

	/**
	 * Whether a query result is an order (refunds and other types are skipped).
	 *
	 * @param mixed $order Candidate.
	 * @return bool
	 */
	private function is_order( $order ) {
		return $order instanceof \WC_Order;
	}
}
