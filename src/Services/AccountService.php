<?php
/**
 * Account, plans, analytics and remote settings.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

use TryItOn\WooCommerce\Infra\BackendClient;
use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the merchant's TryItOn account data, cached for a few minutes so admin pages stay fast.
 */
class AccountService {

	const CACHE_TTL = 300;

	const ANALYTICS_RANGES = array( 7, 30, 90 );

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
	 * Constructor.
	 *
	 * @param Options       $options Options.
	 * @param BackendClient $client  Backend client.
	 */
	public function __construct( Options $options, BackendClient $client ) {
		$this->options = $options;
		$this->client  = $client;
	}

	/**
	 * GET /account: plan, credits, settings and links.
	 *
	 * @return array<string, mixed>
	 * @throws BackendException When the backend fails.
	 */
	public function account() {
		return $this->cached( 'account', 'GET', '/account' );
	}

	/**
	 * Asks the backend whether the store token still works, bypassing the cache. BackendClient flags a revoked token
	 * itself, which hides the storefront button and shows the "Reconnect" notice.
	 *
	 * @return bool False when the store is not connected or the token was revoked. True otherwise, including when the
	 *              backend could not be reached: a network failure says nothing about the token.
	 */
	public function verify_connection() {
		if ( ! $this->options->is_connected() ) {
			return false;
		}
		try {
			$this->options->set_cache( 'account', $this->client->store_request( 'GET', '/account' ), self::CACHE_TTL );
		} catch ( BackendException $e ) {
			return ! $e->is_token_invalid();
		}
		return true;
	}

	/**
	 * GET /plans: merchant plans, credit packs and trial eligibility.
	 *
	 * @return array<string, mixed>
	 * @throws BackendException When the backend fails.
	 */
	public function plans() {
		return $this->cached( 'plans', 'GET', '/plans' );
	}

	/**
	 * GET /analytics for a 7, 30 or 90 day range (anything else becomes 30).
	 *
	 * @param int $days Range.
	 * @return array<string, mixed> The "data" object.
	 * @throws BackendException When the backend fails.
	 */
	public function analytics( $days ) {
		$days    = self::sanitize_range( $days );
		$payload = $this->cached( 'analytics_' . $days, 'GET', '/analytics?days=' . $days );
		return isset( $payload['data'] ) && is_array( $payload['data'] ) ? $payload['data'] : array();
	}

	/**
	 * POST /settings. Only the keys sent change (see AccountSettingsForm::payload). Clears the account cache.
	 *
	 * @param array<string, mixed> $body Settings body.
	 * @return array<string, mixed> The saved settings.
	 * @throws BackendException When the backend fails.
	 */
	public function update_settings( array $body ) {
		$payload = $this->client->store_request( 'POST', '/settings', $body );
		$this->flush();
		return isset( $payload['settings'] ) && is_array( $payload['settings'] ) ? $payload['settings'] : array();
	}

	/**
	 * POST /newsletter/test: checks the saved email service details without subscribing anyone.
	 *
	 * @return array{ok: bool, message: string, code?: string, provider?: string, status?: int}
	 * @throws BackendException When the backend fails.
	 */
	public function test_newsletter() {
		// The backend waits up to 10 seconds for the email service.
		$payload = $this->client->store_request( 'POST', '/newsletter/test', array(), 20 );
		$result  = isset( $payload['result'] ) && is_array( $payload['result'] ) ? $payload['result'] : array();
		$check   = array(
			'ok'      => ! empty( $result['ok'] ),
			'message' => isset( $result['message'] ) && is_string( $result['message'] ) ? $result['message'] : '',
		);
		// A backend that tells why the check failed lets the admin word it in its own language. Older ones do not.
		foreach ( array( 'code', 'provider' ) as $field ) {
			if ( isset( $result[ $field ] ) && is_string( $result[ $field ] ) ) {
				$check[ $field ] = $result[ $field ];
			}
		}
		if ( isset( $result['status'] ) && is_int( $result['status'] ) ) {
			$check['status'] = $result['status'];
		}
		return $check;
	}

	/**
	 * Drops every cached account response. Runs after connect, disconnect, settings changes and payments.
	 *
	 * @return void
	 */
	public function flush() {
		foreach ( array( 'account', 'plans' ) as $key ) {
			$this->options->delete_cache( $key );
		}
		foreach ( self::ANALYTICS_RANGES as $days ) {
			$this->options->delete_cache( 'analytics_' . $days );
		}
	}

	/**
	 * A valid analytics range.
	 *
	 * @param mixed $days Raw range.
	 * @return int
	 */
	public static function sanitize_range( $days ) {
		$days = (int) $days;
		return in_array( $days, self::ANALYTICS_RANGES, true ) ? $days : 30;
	}

	/**
	 * A GET through the transient cache.
	 *
	 * @param string $key    Cache key.
	 * @param string $method HTTP method.
	 * @param string $path   Path.
	 * @return array<string, mixed>
	 * @throws BackendException When the backend fails.
	 */
	private function cached( $key, $method, $path ) {
		$hit = $this->options->get_cache( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$payload = $this->client->store_request( $method, $path );
		$this->options->set_cache( $key, $payload, self::CACHE_TTL );
		return $payload;
	}
}
