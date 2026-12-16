<?php
/**
 * Loads the plugin's bundled translations.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

use TryItOn\WooCommerce\Domain\SiteLocale;

defined( 'ABSPATH' ) || exit;

/**
 * Points WordPress at languages/ for the plugin's .mo files. A language pack from translate.wordpress.org
 * (wp-content/languages/plugins) still wins; the bundled files cover locales it doesn't have yet. Without a .mo
 * for the site's locale every string stays English.
 *
 * The bundled files exist for one spelling per language (de_DE, pt_BR; tryiton/shared/locales.js WORDPRESS_LOCALES),
 * but WordPress looks for the site's exact locale. A site on another spelling (de_DE_formal, de_CH, pt_PT, es_MX)
 * with no file of its own gets the bundled file of its language, the same language the storefront widget's try-on
 * window speaks (SiteLocale).
 */
final class Translations {

	const TEXT_DOMAIN = 'tryiton-virtual-try-on';

	/**
	 * Hooks the loader on init, where WordPress 6.7+ expects translations to load. Registered from the main plugin
	 * file, before the WooCommerce check, so the "needs WooCommerce" notice is translated too.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'init', array( self::class, 'load' ) );
	}

	/**
	 * Registers languages/ as the text domain's path, then loads the language fallback when the site's locale has no
	 * file of its own.
	 *
	 * @return bool Whether a translation file was loaded.
	 */
	public static function load() {
		$loaded = load_plugin_textdomain( self::TEXT_DOMAIN, false, dirname( plugin_basename( TRYITON_PLUGIN_FILE ) ) . '/languages' );
		$pack   = defined( 'WP_LANG_DIR' ) ? WP_LANG_DIR . '/plugins' : '';
		return self::load_fallback( determine_locale(), dirname( TRYITON_PLUGIN_FILE ) . '/languages', $pack ) || $loaded;
	}

	/**
	 * Loads the .mo of the site locale's language (SiteLocale::translation_fallback) when neither the bundled files
	 * nor a language pack have one for the exact locale. A language pack of the fallback locale wins over the bundled one.
	 *
	 * @param string $wp_locale    The site or user locale (determine_locale()).
	 * @param string $bundled_dir  The plugin's languages/ folder.
	 * @param string $pack_dir     wp-content/languages/plugins, or '' when unknown.
	 * @return bool Whether a fallback file was loaded.
	 */
	public static function load_fallback( $wp_locale, $bundled_dir, $pack_dir ) {
		$fallback = SiteLocale::translation_fallback( $wp_locale );
		if ( null === $fallback || null !== self::find_file( $wp_locale, $bundled_dir, $pack_dir ) ) {
			return false;
		}
		$file = self::find_file( $fallback, $bundled_dir, $pack_dir );
		return null !== $file && load_textdomain( self::TEXT_DOMAIN, $file );
	}

	/**
	 * The translation file of a locale: a language pack first (.l10n.php or .mo, what WordPress 6.5+ loads), then the
	 * bundled .mo.
	 *
	 * @param string $wp_locale   WordPress locale.
	 * @param string $bundled_dir The plugin's languages/ folder.
	 * @param string $pack_dir    wp-content/languages/plugins, or ''.
	 * @return string|null The file to load (always a .mo, which load_textdomain() maps to its .l10n.php), or null.
	 */
	private static function find_file( $wp_locale, $bundled_dir, $pack_dir ) {
		$name = self::TEXT_DOMAIN . '-' . $wp_locale;
		if ( '' !== $pack_dir && ( file_exists( "$pack_dir/$name.mo" ) || file_exists( "$pack_dir/$name.l10n.php" ) ) ) {
			return "$pack_dir/$name.mo";
		}
		return file_exists( "$bundled_dir/$name.mo" ) ? "$bundled_dir/$name.mo" : null;
	}
}
