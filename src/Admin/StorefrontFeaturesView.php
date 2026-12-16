<?php
/**
 * Settings sections for live try-on, the newsletter gate and extra try-ons.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\AccountSettingsForm;

defined( 'ABSPATH' ) || exit;

/**
 * Renders these sections inside the Settings form. They are saved on TryItOn, which enforces them in the try-on window
 * and when it bills. Email service keys are write-only: the page only knows whether one is saved.
 */
class StorefrontFeaturesView {

	/**
	 * Live try-on: on/off (paid plans) and the limits that keep its cost in check. Not shown at all while live try-on
	 * is switched off for everyone: nothing here would help, and save() then leaves the stored settings alone.
	 *
	 * @param array<string, mixed> $remote Account settings from TryItOn.
	 * @return void
	 */
	public static function render_live( array $remote ) {
		$live    = isset( $remote['liveTryon'] ) && is_array( $remote['liveTryon'] ) ? $remote['liveTryon'] : array();
		$access  = isset( $remote['live'] ) && is_array( $remote['live'] ) ? $remote['live'] : array();
		$can_use = ! empty( $access['canUse'] );
		if ( ! $can_use && isset( $access['reason'] ) && 'unavailable' === $access['reason'] ) {
			return;
		}
		$enabled  = ! empty( $live['enabled'] );
		$per_cred = isset( $access['secondsPerCredit'] ) ? (int) $access['secondsPerCredit'] : 0;

		Components::section_open( __( 'Live try-on', 'tryiton-virtual-try-on' ), __( 'Shoppers try the product on live with their camera and see it on themselves as they move.', 'tryiton-virtual-try-on' ) );
		Components::switch_row(
			array(
				'id'         => 'tryiton_live_enabled',
				'name'       => 'tryiton_live[enabled]',
				'checked'    => $enabled,
				'disabled'   => ! $can_use,
				'label'      => __( 'Offer live try-on', 'tryiton-virtual-try-on' ),
				/* translators: %d: seconds of live video per try-on credit. */
				'help'       => $per_cred > 0 ? sprintf( __( 'Live video uses 1 try-on credit every %d seconds.', 'tryiton-virtual-try-on' ), $per_cred ) : '',
				'locked'     => __( 'Available on paid plans.', 'tryiton-virtual-try-on' ),
				'locked_url' => AdminUi::page_url( Menu::BILLING ),
				'locked_cta' => __( 'See plans', 'tryiton-virtual-try-on' ),
			)
		);
		if ( ! $can_use && $enabled ) {
			// The switch is locked, so keep the saved choice: it applies again once the plan allows it.
			echo '<input type="hidden" name="tryiton_live[enabled]" value="1">';
		}

		Components::reveal_open( 'tryiton_live_enabled', $can_use && $enabled );
		self::number_field(
			'tryiton_live_max_seconds',
			'tryiton_live[maxSeconds]',
			__( 'Session length', 'tryiton-virtual-try-on' ),
			isset( $live['maxSeconds'] ) ? (int) $live['maxSeconds'] : 30,
			AccountSettingsForm::LIVE_LIMITS['maxSeconds'],
			__( 'seconds at most', 'tryiton-virtual-try-on' )
		);
		self::number_field(
			'tryiton_live_per_shopper',
			'tryiton_live[sessionsPerShopper]',
			__( 'Per shopper', 'tryiton-virtual-try-on' ),
			isset( $live['sessionsPerShopper'] ) ? (int) $live['sessionsPerShopper'] : 2,
			AccountSettingsForm::LIVE_LIMITS['sessionsPerShopper'],
			__( 'sessions a day', 'tryiton-virtual-try-on' )
		);
		self::number_field(
			'tryiton_live_per_day',
			'tryiton_live[sessionsPerDay]',
			__( 'Whole store', 'tryiton-virtual-try-on' ),
			isset( $live['sessionsPerDay'] ) ? (int) $live['sessionsPerDay'] : 50,
			AccountSettingsForm::LIVE_LIMITS['sessionsPerDay'],
			__( 'sessions a day', 'tryiton-virtual-try-on' )
		);
		Components::reveal_close();
		Components::section_close();
	}

	/**
	 * Newsletter gate: when to ask, how strict, and the email service that receives the subscribers.
	 *
	 * @param array<string, mixed> $remote Account settings from TryItOn.
	 * @return void
	 */
	public static function render_newsletter( array $remote ) {
		$nl       = isset( $remote['newsletter'] ) && is_array( $remote['newsletter'] ) ? $remote['newsletter'] : array();
		$enabled  = ! empty( $nl['enabled'] );
		$mode     = isset( $nl['mode'] ) && 'hard' === $nl['mode'] ? 'hard' : 'soft';
		$provider = isset( $nl['provider'] ) && is_string( $nl['provider'] ) ? $nl['provider'] : '';
		$problem  = isset( $nl['problem'] ) && is_string( $nl['problem'] ) ? $nl['problem'] : '';
		$count    = isset( $nl['subscribers'] ) ? (int) $nl['subscribers'] : 0;

		Components::section_open( __( 'Newsletter', 'tryiton-virtual-try-on' ), __( 'Grow your list from the try-on. Shoppers tick a consent box first, and their email goes straight to your email service. TryItOn does not keep it.', 'tryiton-virtual-try-on' ) );
		Components::switch_row(
			array(
				'id'      => 'tryiton_newsletter_enabled',
				'name'    => 'tryiton_newsletter[enabled]',
				'checked' => $enabled,
				'label'   => __( 'Ask shoppers to subscribe', 'tryiton-virtual-try-on' ),
				/* translators: %s: number of shoppers. */
				'help'    => $count > 0 ? sprintf( _n( '%s shopper subscribed through the try-on so far.', '%s shoppers subscribed through the try-on so far.', $count, 'tryiton-virtual-try-on' ), number_format_i18n( $count ) ) : __( 'Asked in the try-on window after a few free try-ons.', 'tryiton-virtual-try-on' ),
			)
		);

		Components::reveal_open( 'tryiton_newsletter_enabled', $enabled );
		if ( $enabled && '' !== $problem ) {
			/* translators: %s: what is missing in the email service settings. */
			echo '<p class="tryiton-callout is-warning">' . esc_html( sprintf( __( 'Not active yet. %s', 'tryiton-virtual-try-on' ), $problem ) ) . '</p>';
		}
		self::number_field(
			'tryiton_newsletter_threshold',
			'tryiton_newsletter[threshold]',
			__( 'Ask after', 'tryiton-virtual-try-on' ),
			isset( $nl['threshold'] ) ? (int) $nl['threshold'] : 3,
			array( 0, AccountSettingsForm::MAX_THRESHOLD ),
			__( 'free try-ons (0 asks before the first one)', 'tryiton-virtual-try-on' )
		);

		Components::field_open( __( 'When they say no', 'tryiton-virtual-try-on' ) );
		Components::segmented(
			'tryiton_newsletter[mode]',
			array(
				'soft' => __( 'They can skip', 'tryiton-virtual-try-on' ),
				'hard' => __( 'Subscribing is required', 'tryiton-virtual-try-on' ),
			),
			$mode,
			__( 'When they say no', 'tryiton-virtual-try-on' )
		);
		Components::field_close( __( '"Required" stops the try-on until the shopper subscribes.', 'tryiton-virtual-try-on' ) );

		Components::field_open( __( 'Email service', 'tryiton-virtual-try-on' ), 'tryiton_newsletter_provider' );
		echo '<select id="tryiton_newsletter_provider" name="tryiton_newsletter[provider]">';
		echo '<option value="">' . esc_html__( 'Choose a service', 'tryiton-virtual-try-on' ) . '</option>';
		foreach ( self::providers() as $value => $label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $provider, $value, false ), esc_html( $label ) );
		}
		echo '</select>';
		Components::field_close();

		$has_saved_key = false;
		foreach ( self::key_fields() as $group => $fields ) {
			// Hidden here too, so the other services' fields don't flash before admin.js runs.
			printf( '<div class="tryiton-nl-keys" data-provider="%1$s"%2$s>', esc_attr( $group ), $group === $provider ? '' : ' hidden' );
			foreach ( $fields as $field => $label ) {
				$saved         = ! empty( $nl[ 'has' . ucfirst( $field ) ] );
				$has_saved_key = $has_saved_key || $saved;
				$id            = 'tryiton_newsletter_' . $field;
				Components::field_open( $label, $id );
				printf(
					'<input type="password" class="regular-text" id="%1$s" name="tryiton_newsletter[%2$s]" value="" autocomplete="new-password" placeholder="%3$s">',
					esc_attr( $id ),
					esc_attr( $field ),
					esc_attr( $saved ? __( 'Saved. Type to replace it.', 'tryiton-virtual-try-on' ) : '' )
				);
				Components::field_close();
			}
			echo '</div>';
		}

		echo '<div class="tryiton-row tryiton-row--actions">';
		submit_button( __( 'Save and test the connection', 'tryiton-virtual-try-on' ), 'secondary', 'tryiton_test_newsletter', false );
		if ( $has_saved_key ) {
			Fields::checkbox( 'tryiton_newsletter[clear_keys]', false, __( 'Remove the saved keys', 'tryiton-virtual-try-on' ) );
		}
		echo '</div>';
		Components::reveal_close();
		Components::section_close();
	}

	/**
	 * Extra try-ons: keep the try-on working past the credits, billed per try-on up to a monthly limit.
	 *
	 * @param array<string, mixed> $remote Account settings from TryItOn.
	 * @return void
	 */
	public static function render_overage( array $remote ) {
		$overage  = isset( $remote['overage'] ) && is_array( $remote['overage'] ) ? $remote['overage'] : array();
		$enabled  = ! empty( $overage['enabled'] );
		$can_use  = ! empty( $overage['canUse'] );
		$currency = isset( $overage['currency'] ) ? (string) $overage['currency'] : 'USD';
		$help     = __( 'Each extra try-on is added to your next plan invoice, up to the monthly limit you set.', 'tryiton-virtual-try-on' );
		if ( $can_use && isset( $overage['rate'] ) && is_numeric( $overage['rate'] ) ) {
			/* translators: %s: price of one extra try-on, with currency. */
			$help = sprintf( __( 'Each extra try-on costs %s and is added to your next plan invoice.', 'tryiton-virtual-try-on' ), AdminUi::unit_price( $overage['rate'], $currency ) );
		}

		Components::section_open( __( 'Extra try-ons', 'tryiton-virtual-try-on' ), __( 'Keep the try-on working when your credits run out, instead of hiding it.', 'tryiton-virtual-try-on' ) );
		Components::switch_row(
			array(
				'id'         => 'tryiton_overage_enabled',
				'name'       => 'tryiton_overage[enabled]',
				'checked'    => $enabled,
				'disabled'   => ! $can_use,
				'label'      => __( 'Keep try-ons running when credits run out', 'tryiton-virtual-try-on' ),
				'help'       => $help,
				'locked'     => __( 'Available on paid plans with extra try-ons, once any free trial has ended.', 'tryiton-virtual-try-on' ),
				'locked_url' => AdminUi::page_url( Menu::BILLING ),
				'locked_cta' => __( 'See plans', 'tryiton-virtual-try-on' ),
			)
		);
		if ( ! $can_use && $enabled ) {
			// The switch is locked, so keep the saved choice: it applies again once the plan allows it.
			echo '<input type="hidden" name="tryiton_overage[enabled]" value="1">';
		}

		Components::reveal_open( 'tryiton_overage_enabled', $can_use && $enabled );
		if ( $can_use && $enabled ) {
			$spent = isset( $overage['billedThisPeriod'] ) ? (float) $overage['billedThisPeriod'] : 0;
			$reset = ! empty( $overage['resetsAt'] ) ? AdminUi::date( (string) $overage['resetsAt'] ) : '';
			/* translators: %s: amount with currency. */
			$used = sprintf( __( '%s used this month', 'tryiton-virtual-try-on' ), AdminUi::money( $spent, $currency ) );
			if ( '' !== $reset ) {
				/* translators: 1: amount used, like "1.20 USD used this month", 2: date. */
				$used = sprintf( __( '%1$s. Starts over on %2$s.', 'tryiton-virtual-try-on' ), $used, $reset );
			}
			echo '<p class="tryiton-callout">' . esc_html( $used ) . '</p>';
		}
		Components::field_open( __( 'Monthly limit', 'tryiton-virtual-try-on' ), 'tryiton_overage_cap' );
		Components::number(
			'tryiton_overage_cap',
			'tryiton_overage[monthlyCap]',
			(int) ( isset( $overage['monthlyCap'] ) ? $overage['monthlyCap'] : AccountSettingsForm::OVERAGE_CAP[2] ),
			array( AccountSettingsForm::OVERAGE_CAP[0], AccountSettingsForm::OVERAGE_CAP[1] ),
			/* translators: %s: currency code, like USD. */
			sprintf( __( '%s a month at most', 'tryiton-virtual-try-on' ), $currency )
		);
		Components::field_close( __( 'At the limit, try-ons pause until the next month or until you raise it.', 'tryiton-virtual-try-on' ) );
		Components::reveal_close();
		Components::section_close();
	}

	/**
	 * Email services a WooCommerce store can use (AccountSettingsForm::NEWSLETTER_PROVIDERS), with their names.
	 *
	 * @return array<string, string>
	 */
	private static function providers() {
		$names = array(
			'mailchimp' => 'Mailchimp',
			'klaviyo'   => 'Klaviyo',
			'omnisend'  => 'Omnisend',
		);
		$out   = array();
		foreach ( AccountSettingsForm::NEWSLETTER_PROVIDERS as $provider ) {
			$out[ $provider ] = isset( $names[ $provider ] ) ? $names[ $provider ] : ucfirst( $provider );
		}
		return $out;
	}

	/**
	 * The key fields of each email service.
	 *
	 * @return array<string, array<string, string>>
	 */
	private static function key_fields() {
		return array(
			'mailchimp' => array(
				'mailchimpApiKey'     => __( 'Mailchimp API key', 'tryiton-virtual-try-on' ),
				'mailchimpAudienceId' => __( 'Mailchimp audience ID', 'tryiton-virtual-try-on' ),
			),
			'klaviyo'   => array(
				'klaviyoApiKey' => __( 'Klaviyo private API key', 'tryiton-virtual-try-on' ),
				'klaviyoListId' => __( 'Klaviyo list ID', 'tryiton-virtual-try-on' ),
			),
			'omnisend'  => array(
				'omnisendApiKey' => __( 'Omnisend API key', 'tryiton-virtual-try-on' ),
			),
		);
	}

	/**
	 * One labelled number field.
	 *
	 * @param string          $id     Input id.
	 * @param string          $name   Input name.
	 * @param string          $label  Field label.
	 * @param int             $value  Current value.
	 * @param array<int, int> $bounds Min and max.
	 * @param string          $unit   Text after the input.
	 * @return void
	 */
	private static function number_field( $id, $name, $label, $value, array $bounds, $unit ) {
		Components::field_open( $label, $id );
		Components::number( $id, $name, (int) $value, $bounds, $unit );
		Components::field_close();
	}
}
