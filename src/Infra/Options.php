<?php
/**
 * Typed access to the plugin's options and transients.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

use TryItOn\WooCommerce\Domain\ButtonStyle;
use TryItOn\WooCommerce\Domain\StoreSettings;

defined( 'ABSPATH' ) || exit;

/**
 * The only place that knows option names. Secrets use autoload off so they are not loaded on every request.
 */
class Options {

	const SETTINGS      = 'tryiton_settings';
	const BUTTON        = 'tryiton_button';
	const SITE_KEY      = 'tryiton_site_key';
	const SECRETS       = 'tryiton_secrets';
	const ACCOUNT       = 'tryiton_account';
	const TOKEN_INVALID = 'tryiton_token_invalid';
	const ONBOARDING    = 'tryiton_onboarding_done';

	const CACHE_PREFIX = 'tryiton_';

	/**
	 * Store-wide settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function settings() {
		$stored = get_option( self::SETTINGS, array() );
		return array_merge( StoreSettings::defaults(), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Saves a partial settings update. The option's sanitize filter merges and cleans it.
	 *
	 * @param array<string, mixed> $partial Keys to change.
	 * @return void
	 */
	public function update_settings( array $partial ) {
		update_option( self::SETTINGS, StoreSettings::sanitize( $partial, $this->settings() ) );
	}

	/**
	 * Button style merged over the defaults.
	 *
	 * @return array<string, string>
	 */
	public function button_style() {
		$stored = get_option( self::BUTTON, array() );
		return array_merge( $this->button_defaults(), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Saves the button style after sanitising it.
	 *
	 * @param array<string, mixed> $style Raw style.
	 * @return void
	 */
	public function update_button_style( array $style ) {
		update_option( self::BUTTON, $this->sanitize_button_style( $style ) );
	}

	/**
	 * Cleans a posted button style against the stored one. The label prefilled in the form is translated for the admin
	 * user, so when it comes back unchanged it is saved as the English default, not as custom text.
	 *
	 * @param mixed $input Raw style.
	 * @return array<string, string>
	 */
	public function sanitize_button_style( $input ) {
		return ButtonStyle::sanitize( $input, $this->button_style(), $this->default_button_text() );
	}

	/**
	 * Button defaults with a translated label.
	 *
	 * @return array<string, string>
	 */
	public function button_defaults() {
		return ButtonStyle::defaults( $this->default_button_text() );
	}

	/**
	 * The default button label in the current user's language.
	 *
	 * @return string
	 */
	private function default_button_text() {
		return __( 'Try it on virtually', 'tryiton-virtual-try-on' );
	}

	/**
	 * The public site key, or '' when not connected.
	 *
	 * @return string
	 */
	public function site_key() {
		return (string) get_option( self::SITE_KEY, '' );
	}

	/**
	 * The secret store token, or ''. Never send it to the browser.
	 *
	 * @return string
	 */
	public function store_token() {
		$secrets = get_option( self::SECRETS, array() );
		return is_array( $secrets ) && isset( $secrets['store_token'] ) ? (string) $secrets['store_token'] : '';
	}

	/**
	 * Whether both keys are stored.
	 *
	 * @return bool
	 */
	public function is_connected() {
		return '' !== $this->site_key() && '' !== $this->store_token();
	}

	/**
	 * Account details saved at connect time: email, name, host, connected_at.
	 *
	 * @return array<string, string>
	 */
	public function account() {
		$account = get_option( self::ACCOUNT, array() );
		return is_array( $account ) ? $account : array();
	}

	/**
	 * Stores a new connection and clears the "token invalid" flag.
	 *
	 * @param string               $site_key    Public site key.
	 * @param string               $store_token Secret store token.
	 * @param array<string, mixed> $account     Account details.
	 * @return void
	 */
	public function save_connection( $site_key, $store_token, array $account ) {
		update_option( self::SITE_KEY, $site_key, true );
		update_option( self::SECRETS, array( 'store_token' => $store_token ), false );
		update_option( self::ACCOUNT, $account, false );
		delete_option( self::TOKEN_INVALID );
	}

	/**
	 * Forgets the connection. Settings and button style stay, so reconnecting restores the storefront as it was.
	 *
	 * @return void
	 */
	public function clear_connection() {
		delete_option( self::SITE_KEY );
		delete_option( self::SECRETS );
		delete_option( self::ACCOUNT );
		delete_option( self::TOKEN_INVALID );
	}

	/**
	 * Whether the backend said the store token was revoked.
	 *
	 * @return bool
	 */
	public function is_token_invalid() {
		return '1' === get_option( self::TOKEN_INVALID, '' );
	}

	/**
	 * Flags the store token as revoked, which shows the "Reconnect" notice.
	 *
	 * @return void
	 */
	public function mark_token_invalid() {
		update_option( self::TOKEN_INVALID, '1', true );
	}

	/**
	 * Whether the first-run wizard was finished or skipped.
	 *
	 * @return bool
	 */
	public function is_onboarding_done() {
		return '1' === get_option( self::ONBOARDING, '' );
	}

	/**
	 * Marks the first-run wizard as done.
	 *
	 * @return void
	 */
	public function mark_onboarding_done() {
		update_option( self::ONBOARDING, '1', false );
	}

	/**
	 * A cached value, or null.
	 *
	 * @param string $key Cache key without the prefix.
	 * @return mixed
	 */
	public function get_cache( $key ) {
		$value = get_transient( self::CACHE_PREFIX . $key );
		return false === $value ? null : $value;
	}

	/**
	 * Caches a value.
	 *
	 * @param string $key   Cache key without the prefix.
	 * @param mixed  $value Value (not false).
	 * @param int    $ttl   Seconds.
	 * @return void
	 */
	public function set_cache( $key, $value, $ttl ) {
		set_transient( self::CACHE_PREFIX . $key, $value, $ttl );
	}

	/**
	 * Drops a cached value.
	 *
	 * @param string $key Cache key without the prefix.
	 * @return void
	 */
	public function delete_cache( $key ) {
		delete_transient( self::CACHE_PREFIX . $key );
	}
}
