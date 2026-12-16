<?php
/**
 * Storefront script and style.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Storefront;

use TryItOn\WooCommerce\Domain\SiteLocale;
use TryItOn\WooCommerce\Services\VisitorIdService;
use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the widget assets and enqueues them only on pages that render a button.
 */
class Assets {

	const HANDLE = 'tryiton-widget';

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
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Registers (does not enqueue) the script and style.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style( self::HANDLE, TRYITON_PLUGIN_URL . 'assets/css/tryiton-widget.css', array(), TRYITON_PLUGIN_VERSION );
		wp_register_script(
			self::HANDLE,
			TRYITON_PLUGIN_URL . 'assets/js/tryiton-widget.js',
			array(),
			TRYITON_PLUGIN_VERSION,
			array( 'in_footer' => true )
		);
		$settings = array(
			'trackConversions' => ! empty( $this->options->settings()['track_conversions'] ),
			'cookieName'       => VisitorIdService::COOKIE,
			'i18n'             => array(
				'buttonText'   => __( 'Try it on virtually', 'tryiton-virtual-try-on' ),
				'close'        => __( 'Close', 'tryiton-virtual-try-on' ),
				'frameTitle'   => __( 'TryItOn Virtual Try-On', 'tryiton-virtual-try-on' ),
				'discardTitle' => __( 'Discard your try-on?', 'tryiton-virtual-try-on' ),
				'discardText'  => __( 'It’s still generating. If you leave now, it’ll be discarded.', 'tryiton-virtual-try-on' ),
				'keepWaiting'  => __( 'Keep waiting', 'tryiton-virtual-try-on' ),
				'discard'      => __( 'Discard', 'tryiton-virtual-try-on' ),
				'tryItOn'      => __( 'Try it on', 'tryiton-virtual-try-on' ),
			),
		);
		// Only a supported non-English site gets a locale, so English sites print the same settings as before.
		$locale = SiteLocale::widget_locale( determine_locale() );
		if ( null !== $locale ) {
			$settings['locale'] = $locale;
		}
		wp_add_inline_script( self::HANDLE, 'window.tryitonSettings = ' . wp_json_encode( $settings, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * Enqueues the assets. Safe to call from inside the page body: WordPress prints them in the footer.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
	}
}
