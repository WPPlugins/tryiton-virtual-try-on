<?php
/**
 * Shopper data export and erasure.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

use TryItOn\WooCommerce\Infra\BackendClient;
use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Infra\OrderRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Maps an email to the visitor ids on that customer's orders, then asks the backend to export or erase what it holds.
 */
class PrivacyService {

	const BATCH_SIZE = 100;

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
	 * Orders.
	 *
	 * @var OrderRepository
	 */
	private $orders;

	/**
	 * Constructor.
	 *
	 * @param Options         $options Options.
	 * @param BackendClient   $client  Backend client.
	 * @param OrderRepository $orders  Orders.
	 */
	public function __construct( Options $options, BackendClient $client, OrderRepository $orders ) {
		$this->options = $options;
		$this->client  = $client;
		$this->orders  = $orders;
	}

	/**
	 * Visitor ids found for an email.
	 *
	 * @param string $email Customer email.
	 * @return string[]
	 */
	public function visitor_ids( $email ) {
		return $this->orders->visitor_ids_for_email( $email );
	}

	/**
	 * Try-ons and storefront events stored by TryItOn for the customer.
	 *
	 * @param string $email Customer email.
	 * @return array{tryons: array<int, array<string, mixed>>, events: array<int, array<string, mixed>>}
	 * @throws BackendException When the store is connected but the backend fails.
	 */
	public function export( $email ) {
		$result = array(
			'tryons' => array(),
			'events' => array(),
		);
		foreach ( $this->batches( $email ) as $batch ) {
			$payload = $this->client->store_request( 'POST', '/privacy/export', array( 'visitorIds' => $batch ) );
			$data    = isset( $payload['data'] ) && is_array( $payload['data'] ) ? $payload['data'] : array();
			foreach ( array( 'tryons', 'events' ) as $key ) {
				if ( isset( $data[ $key ] ) && is_array( $data[ $key ] ) ) {
					$result[ $key ] = array_merge( $result[ $key ], $data[ $key ] );
				}
			}
		}
		return $result;
	}

	/**
	 * Erases the customer's data on the backend, then the visitor ids on their orders. Local ids are kept when the
	 * backend fails, so a retry can still find the remote data.
	 *
	 * @param string $email Customer email.
	 * @return array{remote: int, local: int} Records deleted on TryItOn and orders cleaned here.
	 * @throws BackendException When the store is connected but the backend fails.
	 */
	public function erase( $email ) {
		$deleted = 0;
		foreach ( $this->batches( $email ) as $batch ) {
			$payload  = $this->client->store_request( 'POST', '/privacy/erase', array( 'visitorIds' => $batch ) );
			$deleted += isset( $payload['deleted'] ) ? (int) $payload['deleted'] : 0;
		}
		return array(
			'remote' => $deleted,
			'local'  => $this->orders->forget_visitor_ids_for_email( $email ),
		);
	}

	/**
	 * Whether the backend can be asked at all.
	 *
	 * @return bool
	 */
	public function is_connected() {
		return $this->options->is_connected();
	}

	/**
	 * Visitor ids in batches the backend accepts. Empty when not connected.
	 *
	 * @param string $email Customer email.
	 * @return array<int, string[]>
	 */
	private function batches( $email ) {
		if ( ! $this->options->is_connected() ) {
			return array();
		}
		return array_chunk( $this->visitor_ids( $email ), self::BATCH_SIZE );
	}
}
