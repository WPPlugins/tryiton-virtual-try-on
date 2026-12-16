<?php
/**
 * Button: style options with a live preview.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * The button style, saved through the Settings API. Same options as the Shopify theme block.
 */
class ButtonPage {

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
		AdminUi::open_page( __( 'Button', 'tryiton-virtual-try-on' ), __( 'Style the try-on button to match your store. The preview updates as you go.', 'tryiton-virtual-try-on' ) );
		echo '<form method="post" class="tryiton-form" action="options.php">';
		settings_fields( Menu::GROUP_BUTTON );
		Fields::button_style( $this->options->button_style() );
		Components::save_bar( __( 'Save changes', 'tryiton-virtual-try-on' ) );
		echo '</form>';
		printf(
			'<p class="tryiton-footnote">%1$s <a href="%2$s">%3$s</a></p>',
			esc_html__( 'Where the button appears is set under', 'tryiton-virtual-try-on' ),
			esc_url( AdminUi::page_url( Menu::SETTINGS ) ),
			esc_html__( 'Settings', 'tryiton-virtual-try-on' )
		);
		AdminUi::close_page();
	}
}
