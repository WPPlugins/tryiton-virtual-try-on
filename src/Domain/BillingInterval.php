<?php
/**
 * Which billing interval the plans open on.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Pure: no WordPress calls.
 */
final class BillingInterval {

	const INTERVALS = array( 'monthly', 'yearly' );

	/**
	 * The interval the merchant picked on the toggle; else the one of their current plan; else monthly.
	 *
	 * @param mixed                            $requested The ?interval= value, or '' when none.
	 * @param array<int, array<string, mixed>> $plans     Plans from GET /plans.
	 * @return string monthly or yearly.
	 */
	public static function initial( $requested, array $plans ) {
		if ( in_array( $requested, self::INTERVALS, true ) ) {
			return $requested;
		}
		foreach ( $plans as $plan ) {
			if ( ! empty( $plan['current'] ) && isset( $plan['currentInterval'] ) && in_array( $plan['currentInterval'], self::INTERVALS, true ) ) {
				return $plan['currentInterval'];
			}
		}
		return 'monthly';
	}
}
