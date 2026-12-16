<?php
/**
 * Plan descriptions and feature lines in the admin's language.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * The backend stores plan descriptions and feature lines as English text (backend/migrations/seed-shopify-plans.js). Known
 * ones are mapped to catalog strings here, so the billing page is not half translated. Anything else (a line added in the
 * backend, a custom plan) prints as stored. In English the output is exactly what the backend sent.
 */
final class PlanText {

	/**
	 * One feature line.
	 *
	 * @param mixed $line The line as stored on the plan.
	 * @return string The translated line, or the line itself when it is not a known one.
	 */
	public static function feature( $line ) {
		$line = (string) $line;

		// Each case is a literal call so make-pot finds the string.
		switch ( $line ) {
			case 'Basic try-on':
				return __( 'Basic try-on', 'tryiton-virtual-try-on' );
			case 'Live try-on':
				return __( 'Live try-on', 'tryiton-virtual-try-on' );
			case 'Unlimited products':
				return __( 'Unlimited products', 'tryiton-virtual-try-on' );
			case 'Basic analytics':
				return __( 'Basic analytics', 'tryiton-virtual-try-on' );
			case 'Conversion analytics':
				return __( 'Conversion analytics', 'tryiton-virtual-try-on' );
			case 'TryItOn branding':
				return __( 'TryItOn branding', 'tryiton-virtual-try-on' );
			case 'Remove TryItOn branding':
				return __( 'Remove TryItOn branding', 'tryiton-virtual-try-on' );
			case 'Email support':
				return __( 'Email support', 'tryiton-virtual-try-on' );
			case 'Priority support':
				return __( 'Priority support', 'tryiton-virtual-try-on' );
			case 'Dedicated support':
				return __( 'Dedicated support', 'tryiton-virtual-try-on' );
			case 'Top up with credit packs anytime':
				return __( 'Top up with credit packs anytime', 'tryiton-virtual-try-on' );
			case 'Try-on analytics and conversions':
				return __( 'Try-on analytics and conversions', 'tryiton-virtual-try-on' );
		}

		// Plain digits only, so "1,000 try-ons per month" stays as stored rather than being reformatted.
		if ( 1 === preg_match( '/^(\d{1,3}) try-ons per month$/', $line, $match ) ) {
			/* translators: %s: number of try-ons. */
			return sprintf( __( '%s try-ons per month', 'tryiton-virtual-try-on' ), $match[1] );
		}

		// Stored prices are US dollars. The decimals stay as stored ("$0.19", "$1").
		if ( 1 === preg_match( '/^\$(\d+)(?:\.(\d+))? per extra try-on$/', $line, $match ) ) {
			$decimals = isset( $match[2] ) ? strlen( $match[2] ) : 0;
			$price    = '$' . number_format_i18n( (float) ( $match[1] . ( isset( $match[2] ) ? '.' . $match[2] : '' ) ), $decimals );
			/* translators: %s: price of one extra try-on, with currency symbol, e.g. $0.19. */
			return sprintf( __( '%s per extra try-on', 'tryiton-virtual-try-on' ), $price );
		}

		return $line;
	}

	/**
	 * A plan's description.
	 *
	 * @param mixed $text The description as stored on the plan.
	 * @return string The translated description, or the text itself when it is not a known one.
	 */
	public static function description( $text ) {
		$text = (string) $text;

		switch ( $text ) {
			case 'Try TryItOn on a handful of products.':
				return __( 'Try TryItOn on a handful of products.', 'tryiton-virtual-try-on' );
			case 'For small stores getting started.':
				return __( 'For small stores getting started.', 'tryiton-virtual-try-on' );
			case 'For growing stores that need more volume.':
				return __( 'For growing stores that need more volume.', 'tryiton-virtual-try-on' );
			case 'For high-volume stores and brands.':
				return __( 'For high-volume stores and brands.', 'tryiton-virtual-try-on' );
		}

		return $text;
	}

	/**
	 * A credit pack's title.
	 *
	 * @param mixed $title The title as stored on the pack.
	 * @return string The translated title, or the title itself when it is not a known one.
	 */
	public static function pack_title( $title ) {
		$title = (string) $title;

		switch ( $title ) {
			case 'Small pack':
				return __( 'Small pack', 'tryiton-virtual-try-on' );
			case 'Medium pack':
				return __( 'Medium pack', 'tryiton-virtual-try-on' );
			case 'Large pack':
				return __( 'Large pack', 'tryiton-virtual-try-on' );
		}

		return $title;
	}
}
