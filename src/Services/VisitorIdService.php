<?php
/**
 * The shopper's anonymous visitor id.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Services;

use TryItOn\WooCommerce\Domain\EventPayloads;
use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the tryiton_vid cookie the widget sets, and decides whether tracking is allowed.
 */
class VisitorIdService {

	const COOKIE = 'tryiton_vid';

	/**
	 * Options.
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
	 * Whether conversion tracking may run for this shopper. It is off until the merchant switches on "Track conversions".
	 * When a consent plugin (WP Consent API) is present, the shopper must also have agreed to statistics cookies.
	 *
	 * @return bool
	 */
	public function is_tracking_allowed() {
		if ( empty( $this->options->settings()['track_conversions'] ) ) {
			return false;
		}
		if ( function_exists( 'wp_has_consent' ) ) {
			return (bool) wp_has_consent( 'statistics' );
		}
		return true;
	}

	/**
	 * The current shopper's visitor id, or '' when absent, malformed or tracking is not allowed.
	 *
	 * @return string
	 */
	public function current() {
		if ( ! isset( $_COOKIE[ self::COOKIE ] ) || ! $this->is_tracking_allowed() ) {
			return '';
		}
		// The value is validated against a strict pattern, which is stronger than sanitize_text_field.
		$raw = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
		return EventPayloads::sanitize_client_id( $raw );
	}
}
