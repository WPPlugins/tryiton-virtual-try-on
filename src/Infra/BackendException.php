<?php
/**
 * The one error type for backend calls.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

defined( 'ABSPATH' ) || exit;

/**
 * Raised for transport errors, non-JSON replies and { ok: false } envelopes.
 */
class BackendException extends \RuntimeException {

	const TOKEN_INVALID = 'StoreTokenInvalid';
	const NETWORK       = 'NetworkError';
	const BAD_RESPONSE  = 'BadResponse';

	/**
	 * Backend error name, or one of the constants above.
	 *
	 * @var string
	 */
	private $error_name;

	/**
	 * HTTP status, 0 when the request never got a reply.
	 *
	 * @var int
	 */
	private $status;

	/**
	 * Constructor.
	 *
	 * @param string $error_name Error name.
	 * @param string $message    Error message from the backend (English, for logs and details).
	 * @param int    $status     HTTP status.
	 */
	public function __construct( $error_name, $message, $status = 0 ) {
		parent::__construct( (string) $message );
		$this->error_name = (string) $error_name;
		$this->status     = (int) $status;
	}

	/**
	 * Backend error name.
	 *
	 * @return string
	 */
	public function error_name() {
		return $this->error_name;
	}

	/**
	 * HTTP status, 0 for transport errors.
	 *
	 * @return int
	 */
	public function status() {
		return $this->status;
	}

	/**
	 * Whether the store token was revoked and the merchant must reconnect.
	 *
	 * @return bool
	 */
	public function is_token_invalid() {
		return self::TOKEN_INVALID === $this->error_name && in_array( $this->status, array( 401, 403 ), true );
	}

	/**
	 * Whether the backend could not be reached.
	 *
	 * @return bool
	 */
	public function is_network_error() {
		return self::NETWORK === $this->error_name;
	}
}
