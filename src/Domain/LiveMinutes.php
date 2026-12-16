<?php
/**
 * Minutes of live try-on a plan's credits buy.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Pure: no WordPress calls. Live try-on draws on the same credits as photo try-ons, by the second, so the plan cards
 * say how many minutes the monthly credits cover, like the Shopify app's plan cards.
 */
final class LiveMinutes {

	/**
	 * Whole minutes of live try-on, rounded down so the card never promises more than the credits cover. Null when a
	 * number is missing or it comes to under a minute, and the card then leaves the line out.
	 *
	 * @param mixed $credits            Credits included in the plan each month.
	 * @param mixed $seconds_per_credit Seconds of live video one credit buys, or null while live try-on is off.
	 * @return int|null
	 */
	public static function for_credits( $credits, $seconds_per_credit ) {
		if ( ! is_numeric( $credits ) || ! is_numeric( $seconds_per_credit ) || $credits <= 0 || $seconds_per_credit <= 0 ) {
			return null;
		}
		$minutes = (int) floor( (float) $credits * (float) $seconds_per_credit / 60 );

		return $minutes >= 1 ? $minutes : null;
	}
}
