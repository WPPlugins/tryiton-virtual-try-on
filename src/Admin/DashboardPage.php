<?php
/**
 * Dashboard: analytics and the credits card.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Services\AccountService;

defined( 'ABSPATH' ) || exit;

/**
 * The TryItOn landing page in wp-admin.
 */
class DashboardPage {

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
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render() {
		AdminUi::guard();
		AdminUi::open_page( __( 'Dashboard', 'tryiton-virtual-try-on' ) );
		if ( ! $this->options->is_connected() ) {
			echo '<p class="tryiton-lead">' . esc_html__( 'Let shoppers see your products on themselves before they buy. Connect your account to switch on the try-on button.', 'tryiton-virtual-try-on' ) . '</p>';
			ConnectController::render_connect_card( 'dashboard' );
			AdminUi::close_page();
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only range filter.
		$days = AccountService::sanitize_range( isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30 );
		$this->range_picker( $days );

		echo '<div class="tryiton-dashboard">';
		echo '<div class="tryiton-dashboard-main">';
		try {
			AnalyticsView::render( $this->account->analytics( $days ) );
		} catch ( BackendException $e ) {
			AdminUi::notice( 'error', __( 'We could not load your analytics. Please refresh in a minute.', 'tryiton-virtual-try-on' ) );
		}
		echo '</div><div class="tryiton-dashboard-side">';
		$this->credits_card();
		echo '</div></div>';
		AdminUi::close_page();
	}

	/**
	 * 7 / 30 / 90 day links.
	 *
	 * @param int $days Current range.
	 * @return void
	 */
	private function range_picker( $days ) {
		$labels = array(
			7  => __( 'Last 7 days', 'tryiton-virtual-try-on' ),
			30 => __( 'Last 30 days', 'tryiton-virtual-try-on' ),
			90 => __( 'Last 90 days', 'tryiton-virtual-try-on' ),
		);
		printf( '<nav class="tryiton-segmented tryiton-range" aria-label="%s">', esc_attr__( 'Date range', 'tryiton-virtual-try-on' ) );
		foreach ( $labels as $value => $label ) {
			printf(
				'<a href="%1$s" class="%2$s"%3$s>%4$s</a>',
				esc_url( AdminUi::page_url( Menu::DASHBOARD, array( 'days' => $value ) ) ),
				$value === $days ? 'is-current' : '',
				$value === $days ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
	}

	/**
	 * "Plan: Growth", "Plan: Free, 10 try-ons a month", or "Plan: free credits" (an older backend, or before the first
	 * free top-up).
	 *
	 * @param array<string, mixed>|null $plan The paid plan, or null.
	 * @param int                       $free The free plan's try-ons a month, or 0.
	 * @return string
	 */
	private static function plan_label( $plan, $free ) {
		if ( $plan ) {
			/* translators: %s: plan name. */
			return sprintf( __( 'Plan: %s', 'tryiton-virtual-try-on' ), (string) $plan['name'] );
		}
		if ( $free > 0 ) {
			/* translators: %s: number of try-ons. */
			return sprintf( __( 'Plan: Free, %s try-ons a month', 'tryiton-virtual-try-on' ), number_format_i18n( $free ) );
		}
		return __( 'Plan: free credits', 'tryiton-virtual-try-on' );
	}

	/**
	 * Plan, credits, reset date and trial.
	 *
	 * @return void
	 */
	private function credits_card() {
		echo '<div class="tryiton-card tryiton-credits"><h2>' . esc_html__( 'Plan and credits', 'tryiton-virtual-try-on' ) . '</h2>';
		try {
			$account = $this->account->account();
		} catch ( BackendException $e ) {
			echo '<p>' . esc_html__( 'We could not load your plan right now.', 'tryiton-virtual-try-on' ) . '</p></div>';
			return;
		}
		$plan    = isset( $account['plan'] ) && is_array( $account['plan'] ) ? $account['plan'] : null;
		$credits = isset( $account['credits'] ) && is_array( $account['credits'] ) ? $account['credits'] : array();
		$free    = isset( $account['freePlan']['credits'] ) ? (int) $account['freePlan']['credits'] : 0;

		printf( '<p class="tryiton-credits-number"><strong>%1$s</strong> %2$s</p>', esc_html( number_format_i18n( isset( $credits['available'] ) ? (int) $credits['available'] : 0 ) ), esc_html__( 'try-ons left', 'tryiton-virtual-try-on' ) );
		echo '<ul class="tryiton-facts">';
		$this->fact( self::plan_label( $plan, $free ) );
		$reset = AdminUi::date( isset( $credits['resetsAt'] ) ? $credits['resetsAt'] : '' );
		if ( '' !== $reset ) {
			/* translators: %s: date. */
			$this->fact( sprintf( __( 'Credits refill on %s', 'tryiton-virtual-try-on' ), $reset ) );
		}
		$trial = $plan && isset( $plan['trial'] ) && is_array( $plan['trial'] ) ? $plan['trial'] : array();
		if ( ! empty( $trial['active'] ) ) {
			/* translators: %s: date. */
			$this->fact( sprintf( __( 'Free trial until %s', 'tryiton-virtual-try-on' ), AdminUi::date( isset( $trial['endsAt'] ) ? $trial['endsAt'] : '' ) ) );
		}
		if ( $plan && ! empty( $plan['cancelAtPeriodEnd'] ) ) {
			/* translators: %s: date. */
			$this->fact( sprintf( __( 'Ends on %s', 'tryiton-virtual-try-on' ), AdminUi::date( isset( $plan['renewsAt'] ) ? $plan['renewsAt'] : '' ) ) );
		}
		echo '</ul><p>';
		printf( '<a class="button button-primary" href="%1$s">%2$s</a> ', esc_url( AdminUi::page_url( Menu::BILLING, array( 'tab' => 'packs' ) ) ), esc_html__( 'Buy credits', 'tryiton-virtual-try-on' ) );
		printf( '<a class="button" href="%1$s">%2$s</a>', esc_url( AdminUi::page_url( Menu::BILLING ) ), esc_html__( 'Change plan', 'tryiton-virtual-try-on' ) );
		echo '</p>';
		$email = isset( $account['account']['email'] ) ? (string) $account['account']['email'] : '';
		if ( '' !== $email ) {
			/* translators: %s: account email. */
			printf( '<p class="description">%s</p>', esc_html( sprintf( __( 'Connected as %s', 'tryiton-virtual-try-on' ), $email ) ) );
		}
		echo '</div>';
	}

	/**
	 * One list item.
	 *
	 * @param string $text Text.
	 * @return void
	 */
	private function fact( $text ) {
		echo '<li>' . esc_html( $text ) . '</li>';
	}
}
