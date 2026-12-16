<?php
/**
 * Connect flow failures.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

defined( 'ABSPATH' ) || exit;

/**
 * A connect failure with a reason code the admin screen turns into a translated message.
 */
class ConnectionException extends \RuntimeException {

	const DENIED         = 'denied';
	const STATE_MISMATCH = 'state_mismatch';
	const INVALID_KEY    = 'invalid_key';
	const REJECTED       = 'rejected';
	const UNREACHABLE    = 'unreachable';
	const SERVER         = 'server';

	/**
	 * Reason code.
	 *
	 * @var string
	 */
	private $reason;

	/**
	 * Constructor.
	 *
	 * @param string $reason  One of the constants above.
	 * @param string $message Detail for logs or the "details" line.
	 */
	public function __construct( $reason, $message = '' ) {
		parent::__construct( (string) $message );
		$this->reason = (string) $reason;
	}

	/**
	 * Reason code.
	 *
	 * @return string
	 */
	public function reason() {
		return $this->reason;
	}
}
