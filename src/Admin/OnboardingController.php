<?php
/**
 * First-run wizard actions.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\StoreSettings;
use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Saves wizard steps, finishes the wizard and sends the admin there once after activation.
 */
class OnboardingController {

	const SAVE   = 'tryiton_onboarding_save';
	const FINISH = 'tryiton_onboarding_finish';

	const ACTIVATION_TRANSIENT = 'tryiton_activation_redirect';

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
		add_action( 'admin_post_' . self::SAVE, array( $this, 'save' ) );
		add_action( 'admin_post_' . self::FINISH, array( $this, 'finish' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect_after_activation' ) );
	}

	/**
	 * URL that finishes the wizard.
	 *
	 * @return string
	 */
	public static function finish_url() {
		return wp_nonce_url( AdminUi::post_url( self::FINISH ), self::FINISH );
	}

	/**
	 * Saves one step and moves on.
	 *
	 * @return void
	 */
	public function save() {
		AdminUi::guard();
		check_admin_referer( self::SAVE );
		$step = isset( $_POST['tryiton_step'] ) ? sanitize_key( wp_unslash( $_POST['tryiton_step'] ) ) : '';
		// Arrays below are sanitised by StoreSettings::sanitize and ButtonStyle::sanitize inside Options.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		switch ( $step ) {
			case 'sell':
				$primary = isset( $_POST['tryiton_primary'] ) ? sanitize_key( wp_unslash( $_POST['tryiton_primary'] ) ) : '';
				$this->options->update_settings( StoreSettings::defaults_for_primary( $primary ) );
				break;
			case 'products':
				$posted = isset( $_POST[ Options::SETTINGS ] ) && is_array( $_POST[ Options::SETTINGS ] ) ? wp_unslash( $_POST[ Options::SETTINGS ] ) : array();
				$this->options->update_settings( $posted );
				break;
			case 'button':
				$posted = isset( $_POST[ Options::BUTTON ] ) && is_array( $_POST[ Options::BUTTON ] ) ? wp_unslash( $_POST[ Options::BUTTON ] ) : array();
				$this->options->update_button_style( $posted );
				break;
		}
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		AdminUi::redirect( OnboardingPage::step_url( OnboardingPage::next_step( $step ) ) );
	}

	/**
	 * Marks the wizard done and opens the dashboard.
	 *
	 * @return void
	 */
	public function finish() {
		AdminUi::guard();
		check_admin_referer( self::FINISH );
		$this->options->mark_onboarding_done();
		AdminUi::redirect( AdminUi::page_url( Menu::DASHBOARD ) );
	}

	/**
	 * Sends the admin to the wizard once, right after activation. Skipped for bulk and network activations.
	 *
	 * @return void
	 */
	public function maybe_redirect_after_activation() {
		if ( ! get_transient( self::ACTIVATION_TRANSIENT ) ) {
			return;
		}
		delete_transient( self::ACTIVATION_TRANSIENT );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core flag, read only.
		$is_bulk = isset( $_GET['activate-multi'] ) || is_network_admin();
		if ( $is_bulk || wp_doing_ajax() || $this->options->is_onboarding_done() || ! current_user_can( AdminUi::CAPABILITY ) ) {
			return;
		}
		AdminUi::redirect( OnboardingPage::step_url( 'connect' ) );
	}
}
