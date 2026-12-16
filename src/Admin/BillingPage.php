<?php
/**
 * Plans & billing.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\BillingInterval;
use TryItOn\WooCommerce\Domain\LiveMinutes;
use TryItOn\WooCommerce\Domain\YearlySavings;
use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Services\AccountService;

defined( 'ABSPATH' ) || exit;

/**
 * Lists merchant plans and credit packs. Buttons post to BillingController, which redirects to hosted checkout.
 */
class BillingPage {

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
		AdminUi::open_page( __( 'Plans & billing', 'tryiton-virtual-try-on' ), __( 'Pick the plan that fits your store. Change or cancel it anytime.', 'tryiton-virtual-try-on' ) );
		if ( ! $this->options->is_connected() ) {
			ConnectController::render_connect_card( 'dashboard' );
			AdminUi::close_page();
			return;
		}
		$this->payment_notice();
		try {
			$catalog = $this->account->plans();
		} catch ( BackendException $e ) {
			AdminUi::notice( 'error', __( 'We could not load the plans. Please refresh in a minute.', 'tryiton-virtual-try-on' ) );
			AdminUi::close_page();
			return;
		}
		self::plans( $catalog, BillingController::RETURN_BILLING, Menu::BILLING );
		self::packs( isset( $catalog['packs'] ) ? (array) $catalog['packs'] : array(), BillingController::RETURN_BILLING );
		$this->portal_button();
		AdminUi::close_page();
	}

	/**
	 * Plan cards with a monthly/yearly toggle. Also used by the wizard.
	 *
	 * @param array<string, mixed> $catalog    /plans payload.
	 * @param string               $return_to  Return target key (see BillingController).
	 * @param string               $page_slug  Page the toggle links to.
	 * @param array<string, mixed> $page_args  Extra args for the toggle links.
	 * @return void
	 */
	public static function plans( array $catalog, $return_to, $page_slug, array $page_args = array() ) {
		$plans = isset( $catalog['plans'] ) ? (array) $catalog['plans'] : array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view toggle; BillingInterval only accepts known values.
		$requested = isset( $_GET['interval'] ) ? sanitize_key( wp_unslash( $_GET['interval'] ) ) : '';
		$interval  = BillingInterval::initial( $requested, $plans );
		$trial     = isset( $catalog['trial'] ) && is_array( $catalog['trial'] ) ? $catalog['trial'] : array();
		$live_rate = isset( $catalog['liveSecondsPerCredit'] ) ? $catalog['liveSecondsPerCredit'] : null;

		self::plans_note( $plans, $live_rate );

		$yearly_saving = self::savings_label( YearlySavings::for_plans( $plans ) );
		printf( '<nav class="tryiton-segmented tryiton-interval" aria-label="%s">', esc_attr__( 'Billing interval', 'tryiton-virtual-try-on' ) );
		foreach ( array(
			'monthly' => __( 'Monthly', 'tryiton-virtual-try-on' ),
			'yearly'  => __( 'Yearly', 'tryiton-virtual-try-on' ),
		) as $value => $label ) {
			printf(
				'<a class="%1$s" href="%2$s"%3$s>%4$s%5$s</a>',
				$value === $interval ? 'is-current' : '',
				esc_url( AdminUi::page_url( $page_slug, array_merge( $page_args, array( 'interval' => $value ) ) ) ),
				$value === $interval ? ' aria-current="page"' : '',
				esc_html( $label ),
				'yearly' === $value && '' !== $yearly_saving ? ' <span class="tryiton-saving">' . esc_html( $yearly_saving ) . '</span>' : ''
			);
		}
		echo '</nav>';
		if ( ! empty( $trial['eligible'] ) ) {
			/* translators: 1: number of days, 2: number of try-ons. */
			echo '<p class="tryiton-trial-note">' . esc_html( sprintf( __( 'Your first plan starts with a %1$d-day free trial that includes %2$d try-ons.', 'tryiton-virtual-try-on' ), (int) $trial['days'], (int) $trial['credits'] ) ) . '</p>';
		}

		echo '<div class="tryiton-plans">';
		if ( isset( $catalog['freePlan']['credits'] ) && is_numeric( $catalog['freePlan']['credits'] ) ) {
			self::free_plan_card( (int) $catalog['freePlan']['credits'], ! self::has_current_plan( $plans ) );
		}
		foreach ( $plans as $plan ) {
			if ( is_array( $plan ) ) {
				self::plan_card( $plan, $interval, $return_to, $live_rate );
			}
		}
		echo '</div>';
	}

	/**
	 * Whether one of the plans is the account's current plan.
	 *
	 * @param array<int, mixed> $plans Plans.
	 * @return bool
	 */
	public static function has_current_plan( array $plans ) {
		foreach ( $plans as $plan ) {
			if ( is_array( $plan ) && ! empty( $plan['current'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The free plan's card: what a store gets without paying, current while no paid plan is.
	 *
	 * @param int  $credits    Try-ons a month.
	 * @param bool $is_current Whether the store is on it.
	 * @return void
	 */
	private static function free_plan_card( $credits, $is_current ) {
		echo '<div class="tryiton-card tryiton-plan">';
		echo '<h3>' . esc_html__( 'Free', 'tryiton-virtual-try-on' ) . '</h3>';
		echo '<p class="tryiton-plan-description">' . esc_html__( 'Try it on your own products.', 'tryiton-virtual-try-on' ) . '</p>';
		printf( '<p class="tryiton-price"><strong>%1$s</strong> / %2$s</p>', esc_html( AdminUi::money( 0, 'USD' ) ), esc_html__( 'month', 'tryiton-virtual-try-on' ) );
		/* translators: %s: number of try-ons. */
		printf( '<p class="tryiton-allowance">%s</p>', esc_html( sprintf( __( '%s try-ons a month', 'tryiton-virtual-try-on' ), number_format_i18n( $credits ) ) ) );
		echo '<ul class="tryiton-features">';
		echo '<li>' . esc_html__( 'Top up with credit packs anytime', 'tryiton-virtual-try-on' ) . '</li>';
		echo '<li>' . esc_html__( 'Try-on analytics and conversions', 'tryiton-virtual-try-on' ) . '</li>';
		echo '<li>' . esc_html__( 'No card needed', 'tryiton-virtual-try-on' ) . '</li>';
		echo '</ul><div class="tryiton-plan-action">';
		if ( $is_current ) {
			echo '<p><span class="button disabled">' . esc_html__( 'Current plan', 'tryiton-virtual-try-on' ) . '</span></p>';
		} else {
			echo '<p class="description">' . esc_html__( 'Your store moves to Free if you cancel your plan.', 'tryiton-virtual-try-on' ) . '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * What a try-on is, and how live try-on and extra try-ons use the plan.
	 *
	 * @param array<int, mixed> $plans     Plans.
	 * @param mixed             $live_rate Seconds of live try-on per credit, or null while live try-on is off.
	 * @return void
	 */
	private static function plans_note( array $plans, $live_rate ) {
		$lines = array( __( 'A try-on is one photo result.', 'tryiton-virtual-try-on' ) );
		if ( is_numeric( $live_rate ) && $live_rate > 0 ) {
			$lines[] = __( 'Live try-on uses the same allowance, by the second.', 'tryiton-virtual-try-on' );
		}
		foreach ( $plans as $plan ) {
			if ( is_array( $plan ) && isset( $plan['overageRate'] ) && is_numeric( $plan['overageRate'] ) && $plan['overageRate'] > 0 ) {
				$lines[] = __( 'Extra try-ons are only billed if you turn them on in Settings.', 'tryiton-virtual-try-on' );
				break;
			}
		}
		echo '<p class="tryiton-plans-note">' . esc_html( implode( ' ', $lines ) ) . '</p>';
	}

	/**
	 * "2 months free" or "Save 15%", or '' without a saving.
	 *
	 * @param array{months: int, percent: int}|null $saving YearlySavings result.
	 * @return string
	 */
	private static function savings_label( $saving ) {
		if ( null === $saving ) {
			return '';
		}
		if ( $saving['months'] > 0 ) {
			/* translators: %d: number of months. */
			return sprintf( _n( '%d month free', '%d months free', $saving['months'], 'tryiton-virtual-try-on' ), $saving['months'] );
		}
		/* translators: %d: percentage saved. */
		return sprintf( __( 'Save %d%%', 'tryiton-virtual-try-on' ), $saving['percent'] );
	}

	/**
	 * One plan card.
	 *
	 * @param array<string, mixed> $plan       Plan.
	 * @param string               $interval   monthly or yearly.
	 * @param string               $return_to  Return target key (see BillingController).
	 * @param mixed                $live_rate  Seconds of live try-on per credit, or null while live try-on is off.
	 * @return void
	 */
	private static function plan_card( array $plan, $interval, $return_to, $live_rate ) {
		$yearly     = 'yearly' === $interval && isset( $plan['yearlyPricePerMonth'] ) && null !== $plan['yearlyPricePerMonth'];
		$price      = $yearly ? $plan['yearlyPricePerMonth'] : ( isset( $plan['monthlyPrice'] ) ? $plan['monthlyPrice'] : 0 );
		$currency   = isset( $plan['currency'] ) ? (string) $plan['currency'] : 'USD';
		$is_current = ! empty( $plan['current'] ) && ( ! isset( $plan['currentInterval'] ) || ( $yearly ? 'yearly' : 'monthly' ) === $plan['currentInterval'] );

		printf( '<div class="tryiton-card tryiton-plan %s">', ! empty( $plan['mostPopular'] ) ? 'is-popular' : '' );
		if ( ! empty( $plan['mostPopular'] ) ) {
			echo '<span class="tryiton-badge">' . esc_html__( 'Most popular', 'tryiton-virtual-try-on' ) . '</span>';
		}
		$credits = isset( $plan['includedCredits'] ) ? (int) $plan['includedCredits'] : 0;
		printf( '<h3>%s</h3>', esc_html( isset( $plan['name'] ) ? (string) $plan['name'] : '' ) );
		if ( ! empty( $plan['description'] ) ) {
			printf( '<p class="tryiton-plan-description">%s</p>', esc_html( PlanText::description( $plan['description'] ) ) );
		}
		printf(
			'<p class="tryiton-price"><strong>%1$s</strong> / %2$s</p>',
			esc_html( AdminUi::money( $price, $currency ) ),
			esc_html__( 'month', 'tryiton-virtual-try-on' )
		);
		if ( $yearly ) {
			echo '<p class="tryiton-price-note">' . esc_html__( 'Billed yearly', 'tryiton-virtual-try-on' ) . '</p>';
		}
		/* translators: %s: number of try-ons. */
		$allowance = sprintf( __( '%s try-ons a month', 'tryiton-virtual-try-on' ), number_format_i18n( $credits ) );
		if ( isset( $plan['overageRate'] ) && is_numeric( $plan['overageRate'] ) && $plan['overageRate'] > 0 ) {
			/* translators: 1: "350 try-ons a month", 2: price of one extra try-on, with currency. */
			$allowance = sprintf( __( '%1$s · %2$s per extra', 'tryiton-virtual-try-on' ), $allowance, AdminUi::unit_price( $plan['overageRate'], $currency ) );
		}
		printf( '<p class="tryiton-allowance">%s</p>', esc_html( $allowance ) );

		$features     = ! empty( $plan['features'] ) && is_array( $plan['features'] ) ? $plan['features'] : array();
		$live_minutes = LiveMinutes::for_credits( $credits, $live_rate );
		echo '<ul class="tryiton-features">';
		foreach ( $features as $feature ) {
			printf( '<li>%s</li>', esc_html( PlanText::feature( $feature ) ) );
		}
		if ( null !== $live_minutes ) {
			/* translators: %s: number of minutes. */
			printf( '<li>%s</li>', esc_html( sprintf( __( 'Or up to %s min of live try-on', 'tryiton-virtual-try-on' ), number_format_i18n( $live_minutes ) ) ) );
		}
		echo '</ul>';
		echo '<div class="tryiton-plan-action">';
		if ( $is_current ) {
			echo '<p><span class="button disabled">' . esc_html__( 'Current plan', 'tryiton-virtual-try-on' ) . '</span></p>';
		} elseif ( 'yearly' === $interval && ! $yearly ) {
			echo '<p class="description">' . esc_html__( 'Monthly billing only.', 'tryiton-virtual-try-on' ) . '</p>';
		} else {
			BillingController::checkout_form(
				array(
					'plan_id'  => (string) $plan['id'],
					'interval' => $interval,
				),
				$return_to,
				__( 'Choose plan', 'tryiton-virtual-try-on' ),
				'button-primary'
			);
		}
		echo '</div></div>';
	}

	/**
	 * One-time credit packs.
	 *
	 * @param array<int, mixed> $packs      Packs.
	 * @param string            $return_to  Return target key (see BillingController).
	 * @return void
	 */
	private static function packs( array $packs, $return_to ) {
		if ( ! $packs ) {
			return;
		}
		echo '<h2 id="packs">' . esc_html__( 'Extra credits', 'tryiton-virtual-try-on' ) . '</h2>';
		echo '<p>' . esc_html__( 'One-time top-ups for busy months.', 'tryiton-virtual-try-on' ) . '</p>';
		echo '<div class="tryiton-plans">';
		foreach ( $packs as $pack ) {
			if ( ! is_array( $pack ) || empty( $pack['packName'] ) ) {
				continue;
			}
			echo '<div class="tryiton-card tryiton-plan">';
			printf( '<h3>%s</h3>', esc_html( PlanText::pack_title( isset( $pack['title'] ) ? $pack['title'] : $pack['packName'] ) ) );
			/* translators: %d: number of try-ons. */
			printf( '<p>%s</p>', esc_html( sprintf( __( '%d try-ons', 'tryiton-virtual-try-on' ), isset( $pack['credits'] ) ? (int) $pack['credits'] : 0 ) ) );
			printf( '<p class="tryiton-price"><strong>%s</strong></p>', esc_html( AdminUi::money( isset( $pack['price'] ) ? $pack['price'] : 0, isset( $pack['currency'] ) ? (string) $pack['currency'] : 'USD' ) ) );
			BillingController::checkout_form( array( 'pack_name' => (string) $pack['packName'] ), $return_to, __( 'Buy', 'tryiton-virtual-try-on' ), '' );
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * The "Manage billing" button, for invoices, payment method and cancelling.
	 *
	 * @return void
	 */
	private function portal_button() {
		echo '<h2>' . esc_html__( 'Invoices and payment method', 'tryiton-virtual-try-on' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( BillingController::PORTAL ) . '">';
		wp_nonce_field( BillingController::PORTAL );
		submit_button( __( 'Manage billing', 'tryiton-virtual-try-on' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * Notice after returning from checkout. Clears the cached account so new credits show up.
	 *
	 * @return void
	 */
	private function payment_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only; Stripe appends this flag.
		$status = isset( $_GET['payment_status'] ) ? sanitize_key( wp_unslash( $_GET['payment_status'] ) ) : '';
		if ( 'success' === $status ) {
			$this->account->flush();
			AdminUi::notice( 'success', __( 'Thank you! Your payment went through. Credits can take a few seconds to appear.', 'tryiton-virtual-try-on' ) );
		} elseif ( 'cancelled' === $status ) {
			AdminUi::notice( 'info', __( 'Checkout was cancelled. Nothing was charged.', 'tryiton-virtual-try-on' ) );
		}
	}
}
