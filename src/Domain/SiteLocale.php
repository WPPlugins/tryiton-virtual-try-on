<?php
/**
 * The site's WordPress locale as one of TryItOn's locale codes.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

use TryItOn\WooCommerce\Generated\Locales;

defined( 'ABSPATH' ) || exit;

/**
 * Maps WordPress locales (de_DE, de_DE_formal, pt_PT, ja) onto the generated allowlist, like resolveLocale() in
 * tryiton/shared/locales.js: the exact locale first, then its language. Pure PHP.
 */
final class SiteLocale {

	/**
	 * Our locale code for a WordPress locale; anything unsupported or malformed gives the default (en).
	 *
	 * @param mixed $wp_locale WordPress locale, e.g. "de_DE".
	 * @return string One of Locales::SUPPORTED.
	 */
	public static function from_wp_locale( $wp_locale ) {
		if ( ! is_string( $wp_locale ) || ! preg_match( '/^[a-z]{2,3}(?:[_-][a-z0-9]{1,8})*$/i', $wp_locale ) ) {
			return Locales::DEFAULT_LOCALE;
		}
		$tag = strtolower( str_replace( '_', '-', $wp_locale ) );

		foreach ( Locales::WORDPRESS as $locale => $wordpress ) {
			if ( strtolower( str_replace( '_', '-', $wordpress ) ) === $tag || strtolower( $locale ) === $tag ) {
				return $locale;
			}
		}

		// Region and variant fall back to the language (de_CH and de_DE_formal -> de). Portuguese has one entry
		// (pt-BR), so pt_PT and pt_AO get it too, as in resolveLocale().
		$language = explode( '-', $tag )[0];
		foreach ( Locales::SUPPORTED as $locale ) {
			if ( strtolower( explode( '-', $locale )[0] ) === $language ) {
				return $locale;
			}
		}
		return Locales::DEFAULT_LOCALE;
	}

	/**
	 * The locale the storefront widget passes to the try-on window, or null for English (which is the default, so
	 * English sites keep the exact settings and URLs they had).
	 *
	 * @param mixed $wp_locale WordPress locale.
	 * @return string|null
	 */
	public static function widget_locale( $wp_locale ) {
		$locale = self::from_wp_locale( $wp_locale );
		return Locales::DEFAULT_LOCALE === $locale ? null : $locale;
	}

	/**
	 * The WordPress locale whose bundled .mo serves a site on another spelling of the same language (de_DE_formal,
	 * de_CH -> de_DE; pt_PT -> pt_BR), or null when there is none: English, unsupported, or already that spelling.
	 *
	 * @param mixed $wp_locale WordPress locale, e.g. "de_DE_formal".
	 * @return string|null
	 */
	public static function translation_fallback( $wp_locale ) {
		$locale = self::widget_locale( $wp_locale );
		if ( null === $locale || Locales::WORDPRESS[ $locale ] === $wp_locale ) {
			return null;
		}
		return Locales::WORDPRESS[ $locale ];
	}
}
