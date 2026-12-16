<?php
/**
 * Plan checkout and the billing portal.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

use TryItOn\WooCommerce\Infra\BackendClient;
use TryItOn\WooCommerce\Infra\BackendException;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages here are never printed: they
// go to the WooCommerce log, and the admin shows translated, escaped text chosen by the reason code instead.

/**
 * Asks the backend for hosted checkout and portal URLs. Payment itself happens on our Stripe account, not in WordPress.
 */
class BillingService {

	const INTERVALS = array( 'monthly', 'yearly' );

	/**
	 * Backend client.
	 *
	 * @var BackendClient
	 */
	private $client;

	/**
	 * Constructor.
	 *
	 * @param BackendClient $client Backend client.
	 */
	public function __construct( BackendClient $client ) {
		$this->client = $client;
	}

	/**
	 * Checkout URL for a plan subscription.
	 *
	 * @param string $plan_id    Plan id from /plans.
	 * @param string $interval   monthly or yearly.
	 * @param string $return_url Admin URL Stripe returns to.
	 * @return string
	 * @throws BackendException When the backend refuses or returns no usable URL.
	 */
	public function plan_checkout_url( $plan_id, $interval, $return_url ) {
		$interval = in_array( $interval, self::INTERVALS, true ) ? $interval : 'monthly';
		return $this->redirect_from(
			'/checkout',
			array(
				'planId'    => (string) $plan_id,
				'interval'  => $interval,
				'returnUrl' => $return_url,
			)
		);
	}

	/**
	 * Checkout URL for a one-time credit pack.
	 *
	 * @param string $pack_name  Pack name from /plans.
	 * @param string $return_url Admin URL Stripe returns to.
	 * @return string
	 * @throws BackendException When the backend refuses or returns no usable URL.
	 */
	public function pack_checkout_url( $pack_name, $return_url ) {
		return $this->redirect_from(
			'/checkout',
			array(
				'packName'  => (string) $pack_name,
				'returnUrl' => $return_url,
			)
		);
	}

	/**
	 * Billing portal URL (manage or cancel the plan).
	 *
	 * @param string $return_url Admin URL the portal links back to.
	 * @return string
	 * @throws BackendException When the account never paid or the backend fails.
	 */
	public function portal_url( $return_url ) {
		return $this->redirect_from( '/billing-portal', array( 'returnUrl' => $return_url ) );
	}

	/**
	 * Posts and returns the https redirectTo URL.
	 *
	 * @param string               $path Endpoint.
	 * @param array<string, mixed> $body Body.
	 * @return string
	 * @throws BackendException When the reply has no https URL.
	 */
	private function redirect_from( $path, array $body ) {
		$payload = $this->client->store_request( 'POST', $path, $body );
		$url     = isset( $payload['redirectTo'] ) && is_string( $payload['redirectTo'] ) ? $payload['redirectTo'] : '';
		if ( 0 !== strpos( $url, 'https://' ) ) {
			throw new BackendException( BackendException::BAD_RESPONSE, 'No checkout URL returned.', 200 );
		}
		return $url;
	}
}
