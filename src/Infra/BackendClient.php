<?php
/**
 * HTTP client for the TryItOn backend.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages here are never printed: they
// go to the WooCommerce log, and the admin shows translated, escaped text chosen by the reason code instead.

/**
 * The only HTTP client in the plugin. Adds auth and version headers, parses the { ok, ...payload } envelope and turns
 * every failure into a BackendException.
 */
class BackendClient {

	const TIMEOUT = 15;

	/**
	 * Options, for the store token and the "token invalid" flag.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param Options $options Options.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Calls a store endpoint under /api/woocommerce with the store token.
	 *
	 * @param string                    $method HTTP method.
	 * @param string                    $path   Path below /api/woocommerce, starting with a slash.
	 * @param array<string, mixed>|null $body   JSON body for POST.
	 * @param int                       $timeout Seconds.
	 * @return array<string, mixed> The envelope payload (without "ok").
	 * @throws BackendException On any failure. Flags the token as invalid when the backend says so.
	 */
	public function store_request( $method, $path, $body = null, $timeout = self::TIMEOUT ) {
		$token = $this->options->store_token();
		if ( '' === $token ) {
			throw new BackendException( BackendException::TOKEN_INVALID, 'Store is not connected.', 401 );
		}
		try {
			return $this->request( $method, Config::api_url() . '/api/woocommerce' . $path, $body, $token, $timeout );
		} catch ( BackendException $e ) {
			if ( $e->is_token_invalid() ) {
				$this->options->mark_token_invalid();
			}
			throw $e;
		}
	}

	/**
	 * Calls a public /api/woocommerce/connect endpoint (no store token yet).
	 *
	 * @param string               $path Path below /api/woocommerce/connect.
	 * @param array<string, mixed> $body JSON body.
	 * @return array<string, mixed>
	 * @throws BackendException On any failure.
	 */
	public function connect_request( $path, array $body ) {
		return $this->request( 'POST', Config::api_url() . '/api/woocommerce/connect' . $path, $body, '', self::TIMEOUT );
	}

	/**
	 * Posts a storefront event with the public site key.
	 *
	 * @param string               $site_key Site key.
	 * @param array<string, mixed> $payload  Event body.
	 * @return void
	 * @throws BackendException On any failure, so the job can retry.
	 */
	public function send_storefront_event( $site_key, array $payload ) {
		$this->request( 'POST', Config::ingest_url(), $payload, $site_key, 10 );
	}

	/**
	 * Sends one request and unwraps the envelope.
	 *
	 * @param string                    $method  HTTP method.
	 * @param string                    $url     Absolute URL.
	 * @param array<string, mixed>|null $body    JSON body.
	 * @param string                    $bearer  Bearer token, '' for none.
	 * @param int                       $timeout Seconds.
	 * @return array<string, mixed>
	 * @throws BackendException On any failure.
	 */
	private function request( $method, $url, $body, $bearer, $timeout ) {
		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => $timeout,
			'headers' => $this->headers( $bearer ),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			throw new BackendException( BackendException::NETWORK, $response->get_error_message(), 0 );
		}

		$status  = (int) wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		return self::unwrap( $status, $decoded );
	}

	/**
	 * Turns a status and a decoded body into the payload, or throws.
	 *
	 * @param int   $status  HTTP status.
	 * @param mixed $decoded Decoded JSON.
	 * @return array<string, mixed>
	 * @throws BackendException When the envelope is not { ok: true }.
	 */
	public static function unwrap( $status, $decoded ) {
		if ( ! is_array( $decoded ) || ! array_key_exists( 'ok', $decoded ) ) {
			throw new BackendException( BackendException::BAD_RESPONSE, 'Unexpected response from TryItOn (HTTP ' . $status . ').', $status );
		}
		if ( true !== $decoded['ok'] || $status >= 400 ) {
			$error = isset( $decoded['error'] ) && is_array( $decoded['error'] ) ? $decoded['error'] : array();
			$name  = isset( $error['name'] ) && is_string( $error['name'] ) ? $error['name'] : 'Error';
			$msg   = isset( $error['message'] ) && is_string( $error['message'] ) ? $error['message'] : 'Request failed.';
			throw new BackendException( $name, $msg, $status );
		}
		unset( $decoded['ok'] );
		return $decoded;
	}

	/**
	 * Request headers, including the version headers the backend records.
	 *
	 * @param string $bearer Bearer token, '' for none.
	 * @return array<string, string>
	 */
	private function headers( $bearer ) {
		$headers = array(
			'Content-Type'             => 'application/json',
			'Accept'                   => 'application/json',
			'X-TryItOn-Plugin-Version' => Config::plugin_version(),
			'X-TryItOn-WP-Version'     => (string) get_bloginfo( 'version' ),
			'X-TryItOn-WC-Version'     => defined( 'WC_VERSION' ) ? (string) WC_VERSION : '',
		);
		if ( '' !== $bearer ) {
			$headers['Authorization'] = 'Bearer ' . $bearer;
		}
		return $headers;
	}
}
