<?php
/**
 * Products: which products show the button, and the default try-on category.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Store-wide targeting, saved through the Settings API.
 */
class ProductsPage {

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
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render() {
		AdminUi::guard();
		AdminUi::open_page( __( 'Products', 'tryiton-virtual-try-on' ), __( 'Choose which products get the try-on button. You can also switch single products on or off in the product editor.', 'tryiton-virtual-try-on' ) );
		echo '<form method="post" class="tryiton-form" action="options.php">';
		settings_fields( Menu::GROUP_PRODUCTS );
		Components::section_open( __( 'Which products', 'tryiton-virtual-try-on' ), __( 'Virtual and download-only products never show the button.', 'tryiton-virtual-try-on' ) );
		self::targeting_fields( $this->options->settings() );
		Components::section_close();
		Components::save_bar( __( 'Save changes', 'tryiton-virtual-try-on' ) );
		echo '</form>';
		AdminUi::close_page();
	}

	/**
	 * Targeting rows: all products or chosen categories, excluded categories, default category. Also used by the wizard,
	 * so it prints rows only; the caller provides the card around them.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	public static function targeting_fields( array $settings ) {
		$name = Options::SETTINGS;
		$all  = ! empty( $settings['all_products'] );

		Components::field_open( __( 'Show the button on', 'tryiton-virtual-try-on' ) );
		Components::segmented(
			$name . '[all_products]',
			array(
				'1' => __( 'All products', 'tryiton-virtual-try-on' ),
				'0' => __( 'Only some categories', 'tryiton-virtual-try-on' ),
			),
			$all ? '1' : '0',
			__( 'Show the button on', 'tryiton-virtual-try-on' )
		);
		Components::reveal_open( $name . '[all_products]', ! $all, '0' );
		Fields::product_categories( 'enabled_categories', (array) $settings['enabled_categories'] );
		Components::reveal_close();
		Components::field_close();

		Components::field_open( __( 'Never show it in', 'tryiton-virtual-try-on' ) );
		Fields::product_categories( 'excluded_categories', (array) $settings['excluded_categories'] );
		Components::field_close( __( 'These categories never show the button, even when chosen above.', 'tryiton-virtual-try-on' ) );

		Components::field_open( __( 'Default try-on category', 'tryiton-virtual-try-on' ), 'tryiton_default_category' );
		Fields::category_pair( $name . '[default_', 'tryiton_default_', (string) $settings['default_category'], (string) $settings['default_subcategory'], __( 'Detect automatically', 'tryiton-virtual-try-on' ) );
		Components::field_close( __( 'Used for products without their own category. Set one per product in the "Virtual try-on" tab of the product editor.', 'tryiton-virtual-try-on' ) );
	}
}
