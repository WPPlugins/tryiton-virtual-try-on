<?php
/**
 * Connecting the store to a TryItOn account.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

use TryItOn\WooCommerce\Domain\Pkce;
use TryItOn\WooCommerce\Infra\BackendClient;
use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Config;
use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages here are never printed: they
// go to the WooCommerce log, and the admin shows translated, escaped text chosen by the reason code instead.

/**
 * Authorization code + PKCE connect, the paste-a-key fallback, disconnect and domain sync.
 */
class ConnectionService {

	const STATE_TTL = 600;

	const CHANGED_ACTION = 'tryiton_connection_changed';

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
	 * Starts the connect flow. Stores the state and verifier for 10 minutes, bound to the current user.
	 *
	 * @param string $return_url Absolute admin-post callback URL.
	 * @return string URL of the TryItOn connect page to send the browser to.
	 */
	public function begin( $return_url ) {
		$state    = Pkce::generate_state();
		$verifier = Pkce::generate_verifier();
		$this->options->set_cache(
			'connect_' . $state,
			array(
				'verifier' => $verifier,
				'user_id'  => get_current_user_id(),
			),
			self::STATE_TTL
		);

		$query = array(
			'store_url'             => $this->store_url(),
			'return_url'            => $return_url,
			'state'                 => $state,
			'code_challenge'        => Pkce::challenge( $verifier ),
			'code_challenge_method' => 'S256',
		);
		return Config::connect_url() . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Finishes the connect flow from the callback's query values.
	 *
	 * @param string $code  Authorization code ('' if absent).
	 * @param string $state State echoed back.
	 * @param string $error Error from the connect page ('' if none).
	 * @return array<string, string> Saved account details.
	 * @throws ConnectionException On denial, a state mismatch or a failed exchange. Stores the keys on success.
	 */
	public function complete( $code, $state, $error ) {
		$stored = Pkce::is_valid_state( $state ) ? $this->options->get_cache( 'connect_' . $state ) : null;
		if ( Pkce::is_valid_state( $state ) ) {
			// Single use: a replayed callback must fail.
			$this->options->delete_cache( 'connect_' . $state );
		}
		if ( ! is_array( $stored ) || (int) get_current_user_id() !== (int) $stored['user_id'] ) {
			throw new ConnectionException( ConnectionException::STATE_MISMATCH, 'State missing, expired or for another user.' );
		}
		if ( '' !== $error ) {
			throw new ConnectionException( ConnectionException::DENIED, $error );
		}
		if ( '' === $code ) {
			throw new ConnectionException( ConnectionException::REJECTED, 'No code returned.' );
		}
		return $this->exchange( $code, (string) $stored['verifier'] );
	}

	/**
	 * Connects with a pasted connection key (no PKCE).
	 *
	 * @param string $key Connection key, "tiwcc_..." from the connect page.
	 * @return array<string, string> Saved account details.
	 * @throws ConnectionException When the key is malformed or rejected. Stores the keys on success.
	 */
	public function connect_with_key( $key ) {
		$key = trim( (string) $key );
		if ( 1 !== preg_match( '/^tiwcc_[A-Za-z0-9_\-]{8,200}$/', $key ) ) {
			throw new ConnectionException( ConnectionException::INVALID_KEY, 'Malformed connection key.' );
		}
		return $this->exchange( $key, '' );
	}

	/**
	 * Revokes the connection on the backend (best-effort) and forgets it locally.
	 *
	 * @param bool $purge Ask the backend to erase this store's shopper data after 48 hours.
	 * @return bool Whether the backend confirmed.
	 */
	public function disconnect( $purge ) {
		$confirmed = false;
		if ( '' !== $this->options->store_token() ) {
			try {
				$this->client->store_request( 'POST', '/disconnect', array( 'purge' => (bool) $purge ), 10 );
				$confirmed = true;
			} catch ( BackendException $e ) {
				// Best-effort: the merchant must always be able to disconnect locally, even if we are unreachable.
				$confirmed = false;
			}
		}
		$this->options->clear_connection();
		do_action( self::CHANGED_ACTION ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed: tryiton_connection_changed.
		return $confirmed;
	}

	/**
	 * Registers the current store URL with the site key, after the home or site URL changed.
	 *
	 * @return void
	 * @throws BackendException When the backend refuses or is unreachable.
	 */
	public function sync_domains() {
		if ( ! $this->options->is_connected() ) {
			return;
		}
		$this->client->store_request( 'POST', '/domains', array( 'storeUrl' => $this->store_url() ) );
	}

	/**
	 * Trades a code or connection key for the site key and store token.
	 *
	 * @param string $code     Authorization code or connection key.
	 * @param string $verifier PKCE verifier, '' for a pasted key.
	 * @return array<string, string>
	 * @throws ConnectionException On failure.
	 */
	private function exchange( $code, $verifier ) {
		$body = array(
			'code'          => $code,
			'storeUrl'      => $this->store_url(),
			'pluginVersion' => Config::plugin_version(),
			'wpVersion'     => (string) get_bloginfo( 'version' ),
			'wcVersion'     => defined( 'WC_VERSION' ) ? (string) WC_VERSION : '',
		);
		if ( '' !== $verifier ) {
			$body['codeVerifier'] = $verifier;
		}

		try {
			$payload = $this->client->connect_request( '/token', $body );
		} catch ( BackendException $e ) {
			throw new ConnectionException( self::reason_for( $e ), $e->getMessage() );
		}

		$site_key    = isset( $payload['siteKey'] ) && is_string( $payload['siteKey'] ) ? $payload['siteKey'] : '';
		$store_token = isset( $payload['storeToken'] ) && is_string( $payload['storeToken'] ) ? $payload['storeToken'] : '';
		if ( '' === $site_key || '' === $store_token ) {
			throw new ConnectionException( ConnectionException::SERVER, 'Token response is missing keys.' );
		}

		$account = self::account_from( $payload );
		$this->options->save_connection( $site_key, $store_token, $account );
		do_action( self::CHANGED_ACTION ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed: tryiton_connection_changed.
		return $account;
	}

	/**
	 * Maps a backend error onto a connect failure reason.
	 *
	 * @param BackendException $e Backend error.
	 * @return string
	 */
	public static function reason_for( BackendException $e ) {
		if ( $e->is_network_error() ) {
			return ConnectionException::UNREACHABLE;
		}
		if ( $e->status() >= 400 && $e->status() < 500 ) {
			return ConnectionException::REJECTED;
		}
		return ConnectionException::SERVER;
	}

	/**
	 * Account details worth keeping from the token response.
	 *
	 * @param array<string, mixed> $payload Token response.
	 * @return array<string, string>
	 */
	private static function account_from( array $payload ) {
		$account = isset( $payload['account'] ) && is_array( $payload['account'] ) ? $payload['account'] : array();
		$store   = isset( $payload['store'] ) && is_array( $payload['store'] ) ? $payload['store'] : array();
		return array(
			'email'        => isset( $account['email'] ) ? (string) $account['email'] : '',
			'name'         => isset( $account['name'] ) ? (string) $account['name'] : '',
			'host'         => isset( $store['host'] ) ? (string) $store['host'] : '',
			'connected_at' => gmdate( 'c' ),
		);
	}

	/**
	 * The store URL sent to the backend.
	 *
	 * @return string
	 */
	private function store_url() {
		return untrailingslashit( home_url() );
	}
}
