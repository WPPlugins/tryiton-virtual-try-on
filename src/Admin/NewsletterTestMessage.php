<?php
/**
 * The failure text of the email service check, in the admin's language.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * The backend words a failed email service check in English (backend/lib/newsletterProviders.js) and adds a `code`, the
 * `provider` and, for provider errors, the HTTP `status`. Known failures are mapped to catalog strings here, so the notice
 * is not half translated. A failure the plugin does not know (an older backend without a code, a new message) prints as the
 * backend sent it. In English the output is exactly what the backend sent.
 */
final class NewsletterTestMessage {

	const PROVIDERS = array(
		'mailchimp' => 'Mailchimp',
		'klaviyo'   => 'Klaviyo',
		'omnisend'  => 'Omnisend',
	);

	/**
	 * The text of one failed check.
	 *
	 * @param array<string, mixed> $result The check result: message, and optionally code, provider and status.
	 * @return string
	 */
	public static function text( array $result ) {
		$message  = isset( $result['message'] ) && is_string( $result['message'] ) ? $result['message'] : '';
		$code     = isset( $result['code'] ) && is_string( $result['code'] ) ? $result['code'] : '';
		$provider = isset( $result['provider'] ) && is_string( $result['provider'] ) ? $result['provider'] : '';
		$name     = isset( self::PROVIDERS[ $provider ] ) ? self::PROVIDERS[ $provider ] : '';

		if ( 'unreachable' === $code ) {
			return __( 'We couldn\'t reach the email service. Check the details and try again.', 'tryiton-virtual-try-on' );
		}
		if ( '' === $name ) {
			return self::setting_problem( $message );
		}
		switch ( $code ) {
			case 'invalid_key':
				if ( 'klaviyo' === $provider ) {
					return __( 'Klaviyo didn\'t accept that key. Use a private API key (pk_...).', 'tryiton-virtual-try-on' );
				}
				/* translators: %s: name of the email service, such as Mailchimp. */
				return sprintf( __( '%s didn\'t accept that API key.', 'tryiton-virtual-try-on' ), $name );
			case 'not_found':
				if ( 'klaviyo' === $provider ) {
					/* translators: %s: name of the email service, such as Klaviyo. */
					return sprintf( __( 'That list ID isn\'t in this %s account.', 'tryiton-virtual-try-on' ), $name );
				}
				/* translators: %s: name of the email service, such as Mailchimp. */
				return sprintf( __( 'That audience ID isn\'t in this %s account.', 'tryiton-virtual-try-on' ), $name );
			case 'provider_error':
				if ( isset( $result['status'] ) && is_int( $result['status'] ) ) {
					/* translators: 1: name of the email service, such as Mailchimp. 2: HTTP status code, such as 500. */
					return sprintf( __( '%1$s returned an error (%2$s).', 'tryiton-virtual-try-on' ), $name, (string) $result['status'] );
				}
				break;
			case 'settings':
				return self::setting_problem( $message );
		}
		return $message;
	}

	/**
	 * A saved detail that is missing or malformed.
	 *
	 * @param string $message The backend's English text.
	 * @return string The translated text, or the text itself when it is not a known one.
	 */
	private static function setting_problem( $message ) {
		// Each case is a literal call so make-pot finds the string.
		switch ( $message ) {
			case 'Choose an email service.':
				return __( 'Choose an email service.', 'tryiton-virtual-try-on' );
			case 'That doesn\'t look like a Mailchimp API key. It ends in a data center like "-us21".':
				return __( 'That doesn\'t look like a Mailchimp API key. It ends in a data center like "-us21".', 'tryiton-virtual-try-on' );
			case 'Add your Mailchimp audience ID (letters and numbers).':
				return __( 'Add your Mailchimp audience ID (letters and numbers).', 'tryiton-virtual-try-on' );
			case 'Add your Klaviyo private API key.':
				return __( 'Add your Klaviyo private API key.', 'tryiton-virtual-try-on' );
			case 'Add your Klaviyo list ID (letters and numbers).':
				return __( 'Add your Klaviyo list ID (letters and numbers).', 'tryiton-virtual-try-on' );
			case 'Add your Omnisend API key.':
				return __( 'Add your Omnisend API key.', 'tryiton-virtual-try-on' );
		}
		return $message;
	}
}
