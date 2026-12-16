<?php
/**
 * How much a yearly plan saves over paying monthly.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Pure: no WordPress calls. Plans carry the yearly option as its monthly equivalent (yearlyPricePerMonth), so the
 * saving is worked out from the two monthly figures, the same way the Shopify app labels its annual toggle: "N months
 * free" when the discount is close to whole months, else "Save X%".
 */
final class YearlySavings {

	/**
	 * How close to a whole number of months the discount must be to call it "N months free".
	 */
	const WHOLE_MONTH_TOLERANCE = 0.15;

	/**
	 * The saving of one plan, or null when yearly costs the same or more, or a price is missing.
	 *
	 * @param mixed $monthly          Monthly price.
	 * @param mixed $yearly_per_month Yearly price per month.
	 * @return array{months: int, percent: int}|null months is 0 when the discount isn't close to whole months.
	 */
	public static function of( $monthly, $yearly_per_month ) {
		if ( ! is_numeric( $monthly ) || ! is_numeric( $yearly_per_month ) || (float) $monthly <= 0 || (float) $yearly_per_month <= 0 ) {
			return null;
		}
		$ratio   = (float) $yearly_per_month / (float) $monthly;
		$percent = (int) round( ( 1 - $ratio ) * 100 );
		if ( $percent <= 0 ) {
			return null;
		}
		$months_free = 12 - 12 * $ratio;
		$whole       = (int) round( $months_free );

		return array(
			'months'  => $whole >= 1 && abs( $months_free - $whole ) < self::WHOLE_MONTH_TOLERANCE ? $whole : 0,
			'percent' => $percent,
		);
	}

	/**
	 * The saving every plan with a yearly option gets, for the Yearly tab: their shared whole months, else the
	 * smallest percentage, so the label holds for each plan. Null when no plan saves anything.
	 *
	 * @param array<int, array<string, mixed>> $plans Plans with monthlyPrice and yearlyPricePerMonth.
	 * @return array{months: int, percent: int}|null
	 */
	public static function for_plans( array $plans ) {
		$savings = array();
		foreach ( $plans as $plan ) {
			$saving = self::of(
				isset( $plan['monthlyPrice'] ) ? $plan['monthlyPrice'] : null,
				isset( $plan['yearlyPricePerMonth'] ) ? $plan['yearlyPricePerMonth'] : null
			);
			if ( null !== $saving ) {
				$savings[] = $saving;
			}
		}
		if ( ! $savings ) {
			return null;
		}
		$months = array_unique( array_column( $savings, 'months' ) );

		return array(
			'months'  => 1 === count( $months ) ? (int) reset( $months ) : 0,
			'percent' => (int) min( array_column( $savings, 'percent' ) ),
		);
	}
}
