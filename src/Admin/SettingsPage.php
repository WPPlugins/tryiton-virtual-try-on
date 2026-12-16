<?php
/**
 * Settings: placement, tracking, daily cap, branding, live try-on, newsletter, extra try-ons, disconnect.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\AccountSettingsForm;
use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Services\AccountService;

defined( 'ABSPATH' ) || exit;

/**
 * One form for local settings (WordPress options) and account settings (saved on TryItOn), so it posts to admin-post
 * instead of options.php.
 */
class SettingsPage {

	const SAVE = 'tryiton_save_settings';

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Account service.
	 *
	 * @var AccountService
	 */
	private $account;

	/**
	 * Constructor.
	 *
	 * @param Options        $options Options.
	 * @param AccountService $account Account service.
	 */
	public function __construct( Options $options, AccountService $account ) {
		$this->options = $options;
		$this->account = $account;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::SAVE, array( $this, 'save' ) );
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render() {
		AdminUi::guard();
		AdminUi::open_page( __( 'Settings', 'tryiton-virtual-try-on' ), __( 'Choose where the button shows, which extras shoppers get and how much TryItOn may use.', 'tryiton-virtual-try-on' ) );
		$settings = $this->options->settings();
		$remote   = $this->remote_settings();

		echo '<form method="post" class="tryiton-form" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::SAVE ) . '">';
		wp_nonce_field( self::SAVE );
		// Enter in a field submits with the first submit button: make that a plain save, not "Save and test".
		echo '<button type="submit" name="submit" class="tryiton-default-submit" tabindex="-1" aria-hidden="true"></button>';

		Components::section_open( __( 'Placement', 'tryiton-virtual-try-on' ), __( 'Where the try-on button appears on product pages.', 'tryiton-virtual-try-on' ) );
		Components::field_open( __( 'Button placement', 'tryiton-virtual-try-on' ), 'tryiton_placement' );
		Fields::placement( (string) $settings['placement'] );
		Components::field_close();
		Components::section_close();

		if ( null !== $remote ) {
			// Tells save() the account sections were on the page, so missing switches mean "off" and not "not shown".
			echo '<input type="hidden" name="tryiton_remote" value="1">';
			StorefrontFeaturesView::render_live( $remote );
			StorefrontFeaturesView::render_newsletter( $remote );
			StorefrontFeaturesView::render_overage( $remote );
			$this->render_daily_cap( $remote );
			$this->render_branding( $remote );
		}

		Components::section_open( __( 'Conversion tracking', 'tryiton-virtual-try-on' ), __( 'See which try-ons led to a sale.', 'tryiton-virtual-try-on' ) );
		Components::switch_row(
			array(
				'id'        => 'tryiton_track_conversions',
				'name'      => Options::SETTINGS . '[track_conversions]',
				'checked'   => ! empty( $settings['track_conversions'] ),
				'label'     => __( 'Track conversions', 'tryiton-virtual-try-on' ),
				'help'      => __( 'Off by default. When on, it sets a first-party cookie (tryiton_vid) and sends try-on and purchase events to TryItOn. With a consent plugin that supports the WP Consent API, it only runs after the shopper agrees to statistics cookies. Without one, you are responsible for asking for consent.', 'tryiton-virtual-try-on' ),
				'post_zero' => true,
			)
		);
		Components::section_close();

		Components::save_bar( __( 'Save changes', 'tryiton-virtual-try-on' ) );
		echo '</form>';

		if ( $this->options->is_connected() ) {
			$this->disconnect_section();
		}
		AdminUi::close_page();
	}

	/**
	 * Saves local settings, then account settings when connected.
	 *
	 * @return void
	 */
	public function save() {
		AdminUi::guard();
		check_admin_referer( self::SAVE );
		$posted = isset( $_POST[ Options::SETTINGS ] ) && is_array( $_POST[ Options::SETTINGS ] ) ? wp_unslash( $_POST[ Options::SETTINGS ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised by StoreSettings::sanitize.
		$this->options->update_settings( array_intersect_key( $posted, array_flip( array( 'placement', 'track_conversions' ) ) ) );

		$remote = $this->options->is_connected() && ! empty( $_POST['tryiton_remote'] );
		if ( $remote ) {
			$this->save_account_settings();
		}
		AdminUi::flash( 'success', __( 'Settings saved.', 'tryiton-virtual-try-on' ) );
		if ( $remote && isset( $_POST['tryiton_test_newsletter'] ) ) {
			$this->flash_newsletter_test();
		}
		AdminUi::redirect( AdminUi::page_url( Menu::SETTINGS ) );
	}

	/**
	 * Saves the settings kept on TryItOn. Runs after the nonce check in save(). On failure it queues an error and redirects
	 * (exits).
	 *
	 * @return void
	 */
	private function save_account_settings() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in save() before this runs.
		$body = AccountSettingsForm::payload(
			array(
				// The switch off means no cap, whatever is left in the number field.
				'daily_cap'     => ! empty( $_POST['tryiton_daily_cap_on'] ) && isset( $_POST['tryiton_daily_cap'] ) ? sanitize_text_field( wp_unslash( $_POST['tryiton_daily_cap'] ) ) : '',
				'hide_branding' => ! empty( $_POST['tryiton_hide_branding'] ),
				'live'          => self::posted_group( 'tryiton_live' ),
				'newsletter'    => self::posted_group( 'tryiton_newsletter' ),
				'overage'       => self::posted_group( 'tryiton_overage' ),
			)
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		try {
			$this->account->update_settings( $body );
		} catch ( BackendException $e ) {
			AdminUi::flash( 'error', __( 'Your store settings were saved, but we could not save the settings kept on TryItOn (daily cap, branding, live try-on, newsletter and extra try-ons). Please try again.', 'tryiton-virtual-try-on' ) );
			AdminUi::redirect( AdminUi::page_url( Menu::SETTINGS ) );
		}
	}

	/**
	 * Tests the saved email service details and queues the result as a notice.
	 *
	 * @return void
	 */
	private function flash_newsletter_test() {
		try {
			$result = $this->account->test_newsletter();
		} catch ( BackendException $e ) {
			AdminUi::flash( 'error', __( 'We could not test the email service right now. Please try again.', 'tryiton-virtual-try-on' ) );
			return;
		}
		if ( $result['ok'] ) {
			AdminUi::flash( 'success', __( 'The email service is connected. New subscribers will go to your list.', 'tryiton-virtual-try-on' ) );
			return;
		}
		/* translators: %s: what went wrong, as reported by the email service check. */
		AdminUi::flash( 'error', sprintf( __( 'The email service test failed. %s', 'tryiton-virtual-try-on' ), NewsletterTestMessage::text( $result ) ) );
	}

	/**
	 * A posted array of plain text fields, unslashed and sanitised. Only one level deep.
	 *
	 * @param string $name Field name.
	 * @return array<string, string>|null Null when the group was not posted.
	 */
	private static function posted_group( $name ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only called from save_account_settings(), after the nonce check.
		if ( ! isset( $_POST[ $name ] ) || ! is_array( $_POST[ $name ] ) ) {
			return null;
		}
		$out = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in save(); each value is sanitised below.
		foreach ( wp_unslash( $_POST[ $name ] ) as $key => $value ) {
			// Keys are camelCase (maxSeconds, klaviyoApiKey), so not sanitize_key(), which lowercases.
			if ( is_string( $value ) && preg_match( '/^[A-Za-z_]{1,40}$/', (string) $key ) ) {
				$out[ $key ] = sanitize_text_field( $value );
			}
		}
		return $out;
	}

	/**
	 * Account settings from TryItOn, or null when not connected or unavailable.
	 *
	 * @return array<string, mixed>|null
	 */
	private function remote_settings() {
		if ( ! $this->options->is_connected() ) {
			return null;
		}
		try {
			$account = $this->account->account();
		} catch ( BackendException $e ) {
			AdminUi::notice( 'warning', __( 'We could not load the settings kept on TryItOn (daily cap, branding, live try-on, newsletter and extra try-ons). Other settings still work.', 'tryiton-virtual-try-on' ) );
			return null;
		}
		return isset( $account['settings'] ) && is_array( $account['settings'] ) ? $account['settings'] : array();
	}

	/**
	 * Daily cap: off, or a number of try-ons per day for the whole store.
	 *
	 * @param array<string, mixed> $remote Account settings.
	 * @return void
	 */
	private function render_daily_cap( array $remote ) {
		$cap = isset( $remote['dailyTryonCap'] ) && is_numeric( $remote['dailyTryonCap'] ) && (int) $remote['dailyTryonCap'] > 0 ? (int) $remote['dailyTryonCap'] : 0;

		Components::section_open( __( 'Daily limit', 'tryiton-virtual-try-on' ), __( 'Keep a busy day from using up your credits.', 'tryiton-virtual-try-on' ) );
		Components::switch_row(
			array(
				'id'      => 'tryiton_daily_cap_on',
				'name'    => 'tryiton_daily_cap_on',
				'checked' => $cap > 0,
				'label'   => __( 'Limit try-ons per day', 'tryiton-virtual-try-on' ),
				'help'    => __( 'Once the store reaches the limit, try-ons pause until the next day (UTC).', 'tryiton-virtual-try-on' ),
			)
		);
		Components::reveal_open( 'tryiton_daily_cap_on', $cap > 0 );
		Components::field_open( __( 'Daily limit', 'tryiton-virtual-try-on' ), 'tryiton_daily_cap' );
		Components::number( 'tryiton_daily_cap', 'tryiton_daily_cap', $cap > 0 ? $cap : 100, array( 1, AccountSettingsForm::MAX_DAILY_CAP ), __( 'try-ons per day, for the whole store', 'tryiton-virtual-try-on' ) );
		Components::field_close();
		Components::reveal_close();
		Components::section_close();
	}

	/**
	 * Hide "Powered by TryItOn", on plans that allow it.
	 *
	 * @param array<string, mixed> $remote Account settings.
	 * @return void
	 */
	private function render_branding( array $remote ) {
		$can_hide  = ! empty( $remote['canHideBranding'] );
		$is_hidden = ! empty( $remote['hideBranding'] );

		Components::section_open( __( 'Branding', 'tryiton-virtual-try-on' ), __( 'Make the try-on window look like part of your store.', 'tryiton-virtual-try-on' ) );
		Components::switch_row(
			array(
				'id'         => 'tryiton_hide_branding',
				'name'       => 'tryiton_hide_branding',
				'checked'    => $is_hidden,
				'disabled'   => ! $can_hide,
				'label'      => __( 'Hide "Powered by TryItOn"', 'tryiton-virtual-try-on' ),
				'locked'     => __( 'Available on higher plans.', 'tryiton-virtual-try-on' ),
				'locked_url' => AdminUi::page_url( Menu::BILLING ),
				'locked_cta' => __( 'See plans', 'tryiton-virtual-try-on' ),
			)
		);
		if ( ! $can_hide && $is_hidden ) {
			// The switch is locked, so keep the saved choice: it applies again once the plan allows it.
			echo '<input type="hidden" name="tryiton_hide_branding" value="1">';
		}
		Components::section_close();
	}

	/**
	 * The connected account and the Disconnect button.
	 *
	 * @return void
	 */
	private function disconnect_section() {
		$account = $this->options->account();
		Components::section_open( __( 'Connection', 'tryiton-virtual-try-on' ), __( 'The TryItOn account this store uses.', 'tryiton-virtual-try-on' ) );
		echo '<div class="tryiton-row tryiton-row--switch"><div class="tryiton-row__text">';
		if ( ! empty( $account['email'] ) ) {
			/* translators: %s: account email. */
			echo '<span class="tryiton-row__label">' . esc_html( sprintf( __( 'Connected as %s', 'tryiton-virtual-try-on' ), $account['email'] ) ) . '</span>';
		}
		echo '<p class="tryiton-row__help">' . esc_html__( 'Disconnecting hides the button right away. Your plan, credits and analytics stay in your TryItOn account.', 'tryiton-virtual-try-on' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return window.confirm(this.dataset.confirm);" data-confirm="' . esc_attr__( 'Disconnect this store from TryItOn?', 'tryiton-virtual-try-on' ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( ConnectController::DISCONNECT ) . '">';
		wp_nonce_field( ConnectController::DISCONNECT );
		submit_button( __( 'Disconnect', 'tryiton-virtual-try-on' ), 'delete', 'submit', false );
		echo '</form></div>';
		Components::section_close();
	}
}
