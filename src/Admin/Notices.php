<?php
/**
 * Admin notices shown outside our own pages.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * "Reconnect" when the store token was revoked, and a setup reminder on the Plugins screen.
 */
class Notices {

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
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Prints the notices that apply.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( AdminUi::CAPABILITY ) ) {
			return;
		}
		if ( $this->options->is_connected() && $this->options->is_token_invalid() ) {
			$this->reconnect_notice();
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'plugins' === $screen->id && ! $this->options->is_connected() && ! $this->options->is_onboarding_done() ) {
			printf(
				'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
				esc_html__( 'TryItOn is almost ready. Connect your account to show the try-on button.', 'tryiton-virtual-try-on' ),
				esc_url( OnboardingPage::step_url( 'connect' ) ),
				esc_html__( 'Finish setup', 'tryiton-virtual-try-on' )
			);
		}
	}

	/**
	 * The store token no longer works: the button is hidden until the merchant reconnects.
	 *
	 * @return void
	 */
	private function reconnect_notice() {
		echo '<div class="notice notice-error"><p>';
		esc_html_e( 'TryItOn lost access to this store, so the try-on button is hidden. Reconnect to turn it back on.', 'tryiton-virtual-try-on' );
		echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0 0 10px">';
		echo '<input type="hidden" name="action" value="' . esc_attr( ConnectController::START ) . '">';
		echo '<input type="hidden" name="tryiton_from" value="dashboard">';
		wp_nonce_field( ConnectController::START );
		submit_button( __( 'Reconnect', 'tryiton-virtual-try-on' ), 'primary small', 'submit', false );
		echo '</form></div>';
	}
}
