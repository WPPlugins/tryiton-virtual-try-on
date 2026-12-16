<?php
/**
 * PKCE (RFC 7636) helpers for the connect flow.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Generates and checks the PKCE verifier, the S256 challenge and the state value. Pure PHP.
 */
final class Pkce {

	/**
	 * A random code verifier: 64 characters from the unreserved set, inside the RFC's range of 43 to 128.
	 *
	 * @return string
	 */
	public static function generate_verifier() {
		return self::base64url( random_bytes( 48 ) );
	}

	/**
	 * The S256 code challenge for a verifier: base64url(sha256(verifier)) without padding.
	 *
	 * @param string $verifier Code verifier.
	 * @return string
	 */
	public static function challenge( $verifier ) {
		return self::base64url( hash( 'sha256', (string) $verifier, true ) );
	}

	/**
	 * A random state value for CSRF protection of the callback.
	 *
	 * @return string 32 hex characters.
	 */
	public static function generate_state() {
		return bin2hex( random_bytes( 16 ) );
	}

	/**
	 * Whether a verifier has the length and characters RFC 7636 allows.
	 *
	 * @param mixed $verifier Candidate verifier.
	 * @return bool
	 */
	public static function is_valid_verifier( $verifier ) {
		return is_string( $verifier ) && 1 === preg_match( '/^[A-Za-z0-9\-._~]{43,128}$/', $verifier );
	}

	/**
	 * Whether a state value looks like one generate_state() made. Used before it touches a transient key.
	 *
	 * @param mixed $state Candidate state.
	 * @return bool
	 */
	public static function is_valid_state( $state ) {
		return is_string( $state ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $state );
	}

	/**
	 * Constant-time comparison of two state values.
	 *
	 * @param string $expected Stored state.
	 * @param string $actual   State from the callback.
	 * @return bool
	 */
	public static function states_match( $expected, $actual ) {
		return is_string( $expected ) && is_string( $actual ) && '' !== $expected && hash_equals( $expected, $actual );
	}

	/**
	 * Base64url encoding without padding.
	 *
	 * @param string $bytes Raw bytes.
	 * @return string
	 */
	private static function base64url( $bytes ) {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- RFC 7636 requires base64url.
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
	}
}
