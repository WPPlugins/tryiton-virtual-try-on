<?php
/**
 * Small shared helpers for the admin screens.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\Config;

defined( 'ABSPATH' ) || exit;

/**
 * URLs, capability checks, redirects and one-shot flash notices.
 */
final class AdminUi {

	const CAPABILITY = 'manage_woocommerce';

	const FLASH_TTL = 120;

	/**
	 * Admin URL of one of our pages.
	 *
	 * @param string               $slug Page slug.
	 * @param array<string, mixed> $args Extra query args.
	 * @return string
	 */
	public static function page_url( $slug, array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * URL of an admin-post action.
	 *
	 * @param string               $action Action name.
	 * @param array<string, mixed> $args   Extra query args.
	 * @return string
	 */
	public static function post_url( $action, array $args = array() ) {
		return add_query_arg( array_merge( array( 'action' => $action ), $args ), admin_url( 'admin-post.php' ) );
	}

	/**
	 * Stops the request unless the user may manage the store. Handlers check their nonce right after.
	 *
	 * @return void
	 */
	public static function guard() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage TryItOn.', 'tryiton-virtual-try-on' ), 403 );
		}
	}

	/**
	 * Redirects inside wp-admin and ends the request.
	 *
	 * @param string $url Admin URL.
	 * @return void
	 */
	public static function redirect( $url ) {
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Redirects to a TryItOn or Stripe page and ends the request. Hosts outside the allowed list fall back to $fallback.
	 *
	 * @param string $url      External URL.
	 * @param string $fallback Admin URL to use when the host is not allowed.
	 * @return void
	 */
	public static function redirect_external( $url, $fallback ) {
		add_filter( 'allowed_redirect_hosts', array( self::class, 'allowed_hosts' ) );
		$safe = wp_validate_redirect( $url, '' );
		if ( '' === $safe ) {
			self::flash( 'error', __( 'TryItOn sent an unexpected address, so we stopped the redirect. Please try again.', 'tryiton-virtual-try-on' ) );
			self::redirect( $fallback );
		}
		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Host checked by wp_validate_redirect above.
		wp_redirect( $safe );
		exit;
	}

	/**
	 * Adds the TryItOn app and Stripe hosts to the redirect allow-list.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allowed_hosts( $hosts ) {
		return array_merge( (array) $hosts, Config::redirect_hosts() );
	}

	/**
	 * Queues a notice for the current user's next admin page.
	 *
	 * @param string $type    success, error, warning or info.
	 * @param string $message Plain text message.
	 * @return void
	 */
	public static function flash( $type, $message ) {
		$key        = self::flash_key();
		$messages   = get_transient( $key );
		$messages   = is_array( $messages ) ? $messages : array();
		$messages[] = array(
			'type'    => $type,
			'message' => $message,
		);
		set_transient( $key, $messages, self::FLASH_TTL );
	}

	/**
	 * Prints and clears the queued notices.
	 *
	 * @return void
	 */
	public static function render_flashes() {
		$key      = self::flash_key();
		$messages = get_transient( $key );
		if ( ! is_array( $messages ) ) {
			return;
		}
		delete_transient( $key );
		foreach ( $messages as $flash ) {
			self::notice( (string) $flash['type'], (string) $flash['message'] );
		}
	}

	/**
	 * Prints one admin notice.
	 *
	 * @param string $type    success, error, warning or info.
	 * @param string $message Plain text.
	 * @return void
	 */
	public static function notice( $type, $message ) {
		$type = in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info';
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $type ), esc_html( $message ) );
	}

	/**
	 * Opening markup of one of our pages: the header bar, then the page.
	 *
	 * @param string $title    Page title.
	 * @param string $subtitle Optional plain text under the title.
	 * @return void
	 */
	public static function open_page( $title, $subtitle = '' ) {
		self::header();
		echo '<div class="wrap tryiton-admin">';
		printf( '<h1 class="tryiton-title">%s</h1>', esc_html( $title ) );
		if ( '' !== $subtitle ) {
			echo '<p class="tryiton-subtitle">' . esc_html( $subtitle ) . '</p>';
		}
		echo '<hr class="wp-header-end">';
		self::render_flashes();
		settings_errors();
	}

	/**
	 * The TryItOn bar across the top of our pages.
	 *
	 * @return void
	 */
	public static function header() {
		echo '<div class="tryiton-header"><span class="tryiton-header__brand">';
		echo '<span class="tryiton-header__mark dashicons dashicons-camera" aria-hidden="true"></span>' . esc_html__( 'TryItOn', 'tryiton-virtual-try-on' ) . '</span></div>';
	}

	/**
	 * Closing markup of one of our pages.
	 *
	 * @return void
	 */
	public static function close_page() {
		echo '</div>';
	}

	/**
	 * Formats an ISO date for display, or '' when empty or invalid.
	 *
	 * @param mixed $iso ISO 8601 date.
	 * @return string
	 */
	public static function date( $iso ) {
		$time = is_string( $iso ) && '' !== $iso ? strtotime( $iso ) : false;
		return $time ? date_i18n( get_option( 'date_format' ), $time ) : '';
	}

	/**
	 * Formats an amount with its currency code.
	 *
	 * @param mixed  $amount   Amount.
	 * @param string $currency ISO code.
	 * @return string
	 */
	public static function money( $amount, $currency ) {
		return trim( number_format_i18n( (float) $amount, 2 ) . ' ' . strtoupper( (string) $currency ) );
	}

	/**
	 * A per-unit price, with up to 4 decimals so rates like 0.075 aren't rounded.
	 *
	 * @param float|int|string $amount   Amount.
	 * @param string           $currency ISO code.
	 * @return string
	 */
	public static function unit_price( $amount, $currency ) {
		$amount   = (float) $amount;
		$decimals = 2;
		while ( $decimals < 4 && round( $amount, $decimals ) !== round( $amount, 4 ) ) {
			++$decimals;
		}
		return trim( number_format_i18n( $amount, $decimals ) . ' ' . strtoupper( (string) $currency ) );
	}

	/**
	 * Transient key of the current user's flash queue.
	 *
	 * @return string
	 */
	private static function flash_key() {
		return 'tryiton_flash_' . get_current_user_id();
	}
}
