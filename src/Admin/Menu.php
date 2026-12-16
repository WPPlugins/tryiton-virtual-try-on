<?php
/**
 * The TryItOn admin menu, settings registration and admin assets.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\StoreSettings;
use TryItOn\WooCommerce\Generated\Categories;
use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the pages and routes each one to its page object.
 */
class Menu {

	const DASHBOARD  = 'tryiton';
	const PRODUCTS   = 'tryiton-products';
	const BUTTON     = 'tryiton-button';
	const BILLING    = 'tryiton-billing';
	const SETTINGS   = 'tryiton-settings';
	const ONBOARDING = 'tryiton-onboarding';

	const GROUP_PRODUCTS = 'tryiton_products';
	const GROUP_BUTTON   = 'tryiton_button';

	/**
	 * Page objects by slug. Each has a render() method.
	 *
	 * @var array<string, object>
	 */
	private $pages;

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param Options               $options Options.
	 * @param array<string, object> $pages   Page objects keyed by slug.
	 */
	public function __construct( Options $options, array $pages ) {
		$this->options = $options;
		$this->pages   = $pages;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_pages' ) );
		add_action( 'admin_head', array( $this, 'hide_onboarding' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		// options.php demands manage_options unless told otherwise. Every other TryItOn screen uses manage_woocommerce, so a
		// Shop Manager who can open Products and Button must be able to save them.
		add_filter( 'option_page_capability_' . self::GROUP_PRODUCTS, array( $this, 'settings_capability' ) );
		add_filter( 'option_page_capability_' . self::GROUP_BUTTON, array( $this, 'settings_capability' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TRYITON_PLUGIN_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds the top-level menu and its pages. The wizard is registered but hidden from the menu.
	 *
	 * @return void
	 */
	public function add_pages() {
		$cap = AdminUi::CAPABILITY;
		add_menu_page( __( 'TryItOn', 'tryiton-virtual-try-on' ), __( 'TryItOn', 'tryiton-virtual-try-on' ), $cap, self::DASHBOARD, $this->renderer( self::DASHBOARD ), 'dashicons-camera', 56 );
		$titles = array(
			self::DASHBOARD  => __( 'Dashboard', 'tryiton-virtual-try-on' ),
			self::PRODUCTS   => __( 'Products', 'tryiton-virtual-try-on' ),
			self::BUTTON     => __( 'Button', 'tryiton-virtual-try-on' ),
			self::BILLING    => __( 'Plans & billing', 'tryiton-virtual-try-on' ),
			self::SETTINGS   => __( 'Settings', 'tryiton-virtual-try-on' ),
			self::ONBOARDING => __( 'Set up TryItOn', 'tryiton-virtual-try-on' ),
		);
		foreach ( $titles as $slug => $title ) {
			add_submenu_page( self::DASHBOARD, $title, $title, $cap, $slug, $this->renderer( $slug ) );
		}
	}

	/**
	 * Hides the wizard from the menu. It must stay registered until admin_head, or WordPress denies access to it.
	 *
	 * @return void
	 */
	public function hide_onboarding() {
		remove_submenu_page( self::DASHBOARD, self::ONBOARDING );
	}

	/**
	 * Capability needed to save the TryItOn Settings API pages.
	 *
	 * @return string
	 */
	public function settings_capability() {
		return AdminUi::CAPABILITY;
	}

	/**
	 * Registers the options edited through the Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP_PRODUCTS,
			Options::SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => StoreSettings::defaults(),
			)
		);
		register_setting(
			self::GROUP_BUTTON,
			Options::BUTTON,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_button' ),
				'default'           => $this->options->button_defaults(),
			)
		);
	}

	/**
	 * Sanitize callback for tryiton_settings: merges the posted subset into the stored settings.
	 *
	 * @param mixed $input Posted value.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		return StoreSettings::sanitize( $input, $this->options->settings() );
	}

	/**
	 * Sanitize callback for tryiton_button.
	 *
	 * @param mixed $input Posted value.
	 * @return array<string, string>
	 */
	public function sanitize_button( $input ) {
		return $this->options->sanitize_button_style( $input );
	}

	/**
	 * Loads admin.js and admin.css on our pages and on the product editor.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		$screen     = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_product = $screen && 'product' === $screen->post_type;
		if ( ! $is_product && false === strpos( (string) $hook_suffix, 'tryiton' ) ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'tryiton-admin', TRYITON_PLUGIN_URL . 'assets/css/admin.css', array(), TRYITON_PLUGIN_VERSION );
		if ( $is_product ) {
			wp_enqueue_media();
		}
		// The storefront script only exposes helpers until a config is queued, so it is safe here and gives the preview
		// the exact icons.
		wp_enqueue_script( 'tryiton-widget-preview', TRYITON_PLUGIN_URL . 'assets/js/tryiton-widget.js', array(), TRYITON_PLUGIN_VERSION, true );
		wp_enqueue_script( 'tryiton-admin', TRYITON_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker', 'tryiton-widget-preview' ), TRYITON_PLUGIN_VERSION, true );
		wp_localize_script(
			'tryiton-admin',
			'tryitonAdmin',
			array(
				'categories' => Categories::all(),
				'i18n'       => array(
					'auto'        => __( 'Auto', 'tryiton-virtual-try-on' ),
					'defaultText' => __( 'Try it on virtually', 'tryiton-virtual-try-on' ),
					'addToCart'   => __( 'Add to cart', 'tryiton-virtual-try-on' ),
					'chooseImage' => __( 'Choose the try-on image', 'tryiton-virtual-try-on' ),
					'useImage'    => __( 'Use this image', 'tryiton-virtual-try-on' ),
				),
			)
		);
	}

	/**
	 * Adds "Settings" and "Set up" links on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$slug = $this->options->is_onboarding_done() ? self::DASHBOARD : self::ONBOARDING;
		$text = $this->options->is_onboarding_done() ? __( 'Dashboard', 'tryiton-virtual-try-on' ) : __( 'Set up', 'tryiton-virtual-try-on' );
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( AdminUi::page_url( $slug ) ), esc_html( $text ) ) );
		return $links;
	}

	/**
	 * The render callback for a page slug.
	 *
	 * @param string $slug Page slug.
	 * @return callable
	 */
	private function renderer( $slug ) {
		$page = $this->pages[ $slug ];
		return array( $page, 'render' );
	}
}
