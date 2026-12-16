<?php
/**
 * Base URLs and environment facts.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

use TryItOn\WooCommerce\Domain\SiteLocale;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the TRYITON_APP_URL and TRYITON_API_URL overrides from wp-config.php. Production is the default, so nothing
 * environment specific lives in code.
 */
final class Config {

	const DEFAULT_URL = 'https://tryiton.now';

	/**
	 * Web app base URL (connect page, embed iframe, account links), without a trailing slash.
	 *
	 * @return string
	 */
	public static function app_url() {
		return self::base( defined( 'TRYITON_APP_URL' ) ? TRYITON_APP_URL : self::DEFAULT_URL );
	}

	/**
	 * API base URL, without a trailing slash.
	 *
	 * @return string
	 */
	public static function api_url() {
		return self::base( defined( 'TRYITON_API_URL' ) ? TRYITON_API_URL : self::DEFAULT_URL );
	}

	/**
	 * URL of the try-on iframe.
	 *
	 * @return string
	 */
	public static function embed_url() {
		return self::app_url() . '/embed/tryon-clothes';
	}

	/**
	 * URL the storefront events go to.
	 *
	 * @return string
	 */
	public static function ingest_url() {
		return self::api_url() . '/api/v1/embed/storefront-event';
	}

	/**
	 * URL of the connect page on the web app, in the admin's language. An account created there takes that language,
	 * so the merchant emails that follow speak it too.
	 *
	 * @return string
	 */
	public static function connect_url() {
		return self::app_url() . self::locale_prefix() . '/connect/woocommerce';
	}

	/**
	 * URL of a public legal page (privacy-policy, tos) on the production site, in the current language.
	 *
	 * @param string $page Page slug.
	 * @return string
	 */
	public static function legal_url( $page ) {
		return self::DEFAULT_URL . self::locale_prefix() . '/legal/' . $page;
	}

	/**
	 * The web app's path prefix for the current WordPress language: "/de" for German, '' for English and for
	 * languages we do not speak (English keeps its unprefixed URLs).
	 *
	 * @return string
	 */
	private static function locale_prefix() {
		$locale = SiteLocale::widget_locale( determine_locale() );
		return null === $locale ? '' : '/' . $locale;
	}

	/**
	 * Plugin version, for the version headers.
	 *
	 * @return string
	 */
	public static function plugin_version() {
		return defined( 'TRYITON_PLUGIN_VERSION' ) ? TRYITON_PLUGIN_VERSION : '0.0.0';
	}

	/**
	 * Hosts our redirects may lead to: the app, the API and Stripe's hosted pages.
	 *
	 * @return string[]
	 */
	public static function redirect_hosts() {
		$hosts = array( 'checkout.stripe.com', 'billing.stripe.com' );
		foreach ( array( self::app_url(), self::api_url() ) as $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( is_string( $host ) && '' !== $host ) {
				$hosts[] = $host;
			}
		}
		return array_values( array_unique( $hosts ) );
	}

	/**
	 * Trims trailing slashes from a configured base URL.
	 *
	 * @param mixed $url Configured URL.
	 * @return string
	 */
	private static function base( $url ) {
		return rtrim( is_string( $url ) && '' !== $url ? $url : self::DEFAULT_URL, '/' );
	}
}
