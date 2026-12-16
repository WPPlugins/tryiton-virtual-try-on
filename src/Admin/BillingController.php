<?php
/**
 * Checkout and billing portal actions.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Services\BillingService;

defined( 'ABSPATH' ) || exit;

/**
 * Admin-post handlers that ask the backend for a hosted page and send the merchant there.
 */
class BillingController {

	const CHECKOUT = 'tryiton_checkout';
	const PORTAL   = 'tryiton_billing_portal';

	const RETURN_BILLING    = 'billing';
	const RETURN_ONBOARDING = 'onboarding';

	/**
	 * Billing service.
	 *
	 * @var BillingService
	 */
	private $billing;

	/**
	 * Constructor.
	 *
	 * @param BillingService $billing Billing service.
	 */
	public function __construct( BillingService $billing ) {
		$this->billing = $billing;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::CHECKOUT, array( $this, 'checkout' ) );
		add_action( 'admin_post_' . self::PORTAL, array( $this, 'portal' ) );
	}

	/**
	 * Starts checkout for a plan or a credit pack.
	 *
	 * @return void
	 */
	public function checkout() {
		AdminUi::guard();
		check_admin_referer( self::CHECKOUT );
		$plan_id   = isset( $_POST['plan_id'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_id'] ) ) : '';
		$interval  = isset( $_POST['interval'] ) ? sanitize_key( wp_unslash( $_POST['interval'] ) ) : 'monthly';
		$pack_name = isset( $_POST['pack_name'] ) ? sanitize_text_field( wp_unslash( $_POST['pack_name'] ) ) : '';
		$return_to = isset( $_POST['return_to'] ) ? sanitize_key( wp_unslash( $_POST['return_to'] ) ) : '';
		$back      = self::return_url( $return_to );

		try {
			$url = '' !== $pack_name
				? $this->billing->pack_checkout_url( $pack_name, $back )
				: $this->billing->plan_checkout_url( $plan_id, $interval, $back );
		} catch ( BackendException $e ) {
			AdminUi::flash( 'error', __( 'We could not start checkout. Please try again in a minute.', 'tryiton-virtual-try-on' ) );
			AdminUi::redirect( $back );
		}
		AdminUi::redirect_external( $url, $back );
	}

	/**
	 * Opens the billing portal.
	 *
	 * @return void
	 */
	public function portal() {
		AdminUi::guard();
		check_admin_referer( self::PORTAL );
		$back = self::return_url( self::RETURN_BILLING );
		try {
			$url = $this->billing->portal_url( $back );
		} catch ( BackendException $e ) {
			$message = 400 === $e->status()
				? __( 'There is nothing to manage yet. The billing portal opens after your first payment.', 'tryiton-virtual-try-on' )
				: __( 'We could not open the billing portal. Please try again in a minute.', 'tryiton-virtual-try-on' );
			AdminUi::flash( 'error', $message );
			AdminUi::redirect( $back );
		}
		AdminUi::redirect_external( $url, $back );
	}

	/**
	 * A checkout button.
	 *
	 * @param array<string, string> $fields    Hidden fields (plan_id + interval, or pack_name).
	 * @param string                $return_to RETURN_BILLING or RETURN_ONBOARDING.
	 * @param string                $label     Button text.
	 * @param string                $css_class Extra button class.
	 * @return void
	 */
	public static function checkout_form( array $fields, $return_to, $label, $css_class ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::CHECKOUT ) . '">';
		echo '<input type="hidden" name="return_to" value="' . esc_attr( $return_to ) . '">';
		foreach ( $fields as $name => $value ) {
			printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( $value ) );
		}
		wp_nonce_field( self::CHECKOUT );
		printf( '<button type="submit" class="button %1$s">%2$s</button>', esc_attr( $css_class ), esc_html( $label ) );
		echo '</form>';
	}

	/**
	 * The admin URL Stripe returns to. Only our own pages, never a posted URL.
	 *
	 * @param string $return_to Return target key.
	 * @return string
	 */
	private static function return_url( $return_to ) {
		if ( self::RETURN_ONBOARDING === $return_to ) {
			return OnboardingPage::step_url( 'done' );
		}
		return AdminUi::page_url( Menu::BILLING );
	}
}
