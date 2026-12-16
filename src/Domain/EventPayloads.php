<?php
/**
 * Storefront event bodies for POST /api/v1/embed/storefront-event.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Builds add_to_cart and purchase payloads in the shape the Shopify web pixel sends. Pure PHP.
 */
final class EventPayloads {

	const MAX_CLIENT_ID_LENGTH = 64;

	const MAX_TITLE_LENGTH = 255;

	/**
	 * The visitor id if it is a plausible tryiton_vid cookie value, else ''. The cookie is shopper-controlled.
	 *
	 * @param mixed $raw Raw cookie value.
	 * @return string
	 */
	public static function sanitize_client_id( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$raw = trim( $raw );
		$max = self::MAX_CLIENT_ID_LENGTH;
		return 1 === preg_match( '/^[A-Za-z0-9._-]{8,' . $max . '}$/', $raw ) ? $raw : '';
	}

	/**
	 * An add_to_cart event.
	 *
	 * @param string $client_id     Visitor id.
	 * @param string $shop          Store host.
	 * @param int    $product_id    Parent product id.
	 * @param string $product_title Product name.
	 * @return array<string, mixed>
	 */
	public static function add_to_cart( $client_id, $shop, $product_id, $product_title ) {
		return array(
			'type'         => 'add_to_cart',
			'clientId'     => (string) $client_id,
			'shop'         => (string) $shop,
			'productId'    => (string) (int) $product_id,
			'productTitle' => self::title( $product_title ),
		);
	}

	/**
	 * A purchase event. Lines of the same parent product (variations) are merged, because the backend dedupes on
	 * (orderId, productId, clientId) and would drop the second line otherwise.
	 *
	 * @param string                           $client_id Visitor id.
	 * @param string                           $shop      Store host.
	 * @param string                           $order_id  Order id.
	 * @param string                           $currency  ISO currency code.
	 * @param array<int, array<string, mixed>> $lines     Rows of { product_id, title, total, tax }.
	 * @return array<string, mixed>
	 */
	public static function purchase( $client_id, $shop, $order_id, $currency, array $lines ) {
		return array(
			'type'      => 'purchase',
			'clientId'  => (string) $client_id,
			'shop'      => (string) $shop,
			'orderId'   => (string) $order_id,
			'currency'  => strtoupper( (string) $currency ),
			'lineItems' => self::line_items( $lines ),
		);
	}

	/**
	 * A checkout_start event: the shopper reached checkout. The backend only counts it per day (type and visitor id), so no
	 * products, titles or prices are sent.
	 *
	 * @param string $client_id Visitor id.
	 * @param string $shop      Store host.
	 * @return array<string, mixed>
	 */
	public static function checkout_start( $client_id, $shop ) {
		return array(
			'type'     => 'checkout_start',
			'clientId' => (string) $client_id,
			'shop'     => (string) $shop,
		);
	}

	/**
	 * Purchase line items, one per parent product, value = line total + line tax.
	 *
	 * @param array<int, array<string, mixed>> $lines Rows of { product_id, title, total, tax }.
	 * @return array<int, array{productId: string, productTitle: string|null, value: float}>
	 */
	public static function line_items( array $lines ) {
		$by_product = array();
		foreach ( $lines as $line ) {
			$product_id = isset( $line['product_id'] ) ? (int) $line['product_id'] : 0;
			if ( $product_id <= 0 ) {
				continue;
			}
			$value = (float) ( isset( $line['total'] ) ? $line['total'] : 0 ) + (float) ( isset( $line['tax'] ) ? $line['tax'] : 0 );
			$key   = (string) $product_id;
			if ( ! isset( $by_product[ $key ] ) ) {
				$by_product[ $key ] = array(
					'productId'    => $key,
					'productTitle' => self::title( isset( $line['title'] ) ? $line['title'] : '' ),
					'value'        => 0.0,
				);
			}
			$by_product[ $key ]['value'] = round( $by_product[ $key ]['value'] + $value, 2 );
		}
		return array_values( $by_product );
	}

	/**
	 * Delay before retry number $attempt (1-based): 1, 5 then 15 minutes.
	 *
	 * @param int $attempt Attempt that just failed.
	 * @return int Seconds.
	 */
	public static function retry_delay( $attempt ) {
		$delays = array( 60, 300, 900 );
		$index  = max( 0, min( count( $delays ) - 1, (int) $attempt - 1 ) );
		return $delays[ $index ];
	}

	/**
	 * Product title or null, capped in length.
	 *
	 * @param mixed $title Raw title.
	 * @return string|null
	 */
	private static function title( $title ) {
		$title = is_scalar( $title ) ? trim( (string) $title ) : '';
		if ( '' === $title ) {
			return null;
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $title, 0, self::MAX_TITLE_LENGTH ) : substr( $title, 0, self::MAX_TITLE_LENGTH );
	}
}
