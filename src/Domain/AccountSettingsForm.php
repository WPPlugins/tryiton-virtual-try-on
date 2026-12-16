<?php
/**
 * The account settings part of the Settings form, turned into the POST /settings body.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Pure: no WordPress calls. The caller unslashes and sanitises the raw text first. TryItOn validates everything again;
 * the limits here mirror it so the form can't send what would be clamped anyway.
 */
class AccountSettingsForm {

	const MAX_DAILY_CAP = 100000;

	const LIVE_LIMITS = array(
		'maxSeconds'         => array( 10, 120 ),
		'sessionsPerShopper' => array( 1, 20 ),
		'sessionsPerDay'     => array( 1, 10000 ),
	);

	const NEWSLETTER_PROVIDERS = array( 'mailchimp', 'klaviyo', 'omnisend' );

	const NEWSLETTER_SECRETS = array( 'mailchimpApiKey', 'mailchimpAudienceId', 'klaviyoApiKey', 'klaviyoListId', 'omnisendApiKey' );

	const MAX_THRESHOLD = 100;

	/**
	 * Extra try-on monthly limit in USD: min, max, default.
	 */
	const OVERAGE_CAP = array( 1, 2000, 50 );

	/**
	 * The POST /settings body for the posted form.
	 *
	 * @param array<string, mixed> $post Sanitised form values: daily_cap, hide_branding, and the live, newsletter and
	 *                                   overage arrays.
	 * @return array<string, mixed>
	 */
	public static function payload( array $post ) {
		$body = array(
			'dailyTryonCap' => self::daily_cap( isset( $post['daily_cap'] ) ? $post['daily_cap'] : '' ),
			'hideBranding'  => ! empty( $post['hide_branding'] ),
		);
		if ( isset( $post['live'] ) && is_array( $post['live'] ) ) {
			$body['liveTryon'] = self::live( $post['live'] );
		}
		if ( isset( $post['newsletter'] ) && is_array( $post['newsletter'] ) ) {
			$body['newsletter'] = self::newsletter( $post['newsletter'] );
		}
		if ( isset( $post['overage'] ) && is_array( $post['overage'] ) ) {
			$body['overage'] = self::overage( $post['overage'] );
		}
		return $body;
	}

	/**
	 * Parses the daily cap field: blank or 0 means no cap.
	 *
	 * @param mixed $raw Raw value.
	 * @return int|null
	 */
	public static function daily_cap( $raw ) {
		if ( ! is_numeric( $raw ) || (int) $raw <= 0 ) {
			return null;
		}
		return min( self::MAX_DAILY_CAP, (int) $raw );
	}

	/**
	 * Live try-on settings.
	 *
	 * @param array<string, mixed> $live Posted values.
	 * @return array<string, mixed>
	 */
	private static function live( array $live ) {
		$out = array( 'enabled' => ! empty( $live['enabled'] ) );
		foreach ( self::LIVE_LIMITS as $key => $bounds ) {
			if ( isset( $live[ $key ] ) && is_numeric( $live[ $key ] ) ) {
				$out[ $key ] = max( $bounds[0], min( $bounds[1], (int) $live[ $key ] ) );
			}
		}
		return $out;
	}

	/**
	 * Extra try-on settings. The limit is never empty: blank or junk becomes the default.
	 *
	 * @param array<string, mixed> $overage Posted values.
	 * @return array<string, mixed>
	 */
	private static function overage( array $overage ) {
		list( $min, $max, $default ) = self::OVERAGE_CAP;
		$cap                         = isset( $overage['monthlyCap'] ) && is_numeric( $overage['monthlyCap'] ) ? (int) $overage['monthlyCap'] : $default;
		return array(
			'enabled'    => ! empty( $overage['enabled'] ),
			'monthlyCap' => max( $min, min( $max, $cap ) ),
		);
	}

	/**
	 * Newsletter gate settings. Secrets are write-only: a blank field keeps the saved one, unless "remove keys" is ticked.
	 * A key typed in the same save always wins, so switching services in one go (remove the old keys, paste the new ones)
	 * keeps the new ones.
	 *
	 * @param array<string, mixed> $newsletter Posted values.
	 * @return array<string, mixed>
	 */
	private static function newsletter( array $newsletter ) {
		$provider = isset( $newsletter['provider'] ) ? (string) $newsletter['provider'] : '';
		$out      = array(
			'enabled'   => ! empty( $newsletter['enabled'] ),
			'mode'      => isset( $newsletter['mode'] ) && 'hard' === $newsletter['mode'] ? 'hard' : 'soft',
			'threshold' => isset( $newsletter['threshold'] ) && is_numeric( $newsletter['threshold'] )
				? max( 0, min( self::MAX_THRESHOLD, (int) $newsletter['threshold'] ) )
				: 3,
		);
		if ( in_array( $provider, self::NEWSLETTER_PROVIDERS, true ) ) {
			$out['provider'] = $provider;
		}
		$clear = ! empty( $newsletter['clear_keys'] );
		foreach ( self::NEWSLETTER_SECRETS as $field ) {
			$value = isset( $newsletter[ $field ] ) ? trim( (string) $newsletter[ $field ] ) : '';
			if ( '' !== $value ) {
				$out[ $field ] = $value;
			} elseif ( $clear ) {
				$out[ $field ] = '';
			}
		}
		return $out;
	}
}
