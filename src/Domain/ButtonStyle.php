<?php
/**
 * Button style defaults and sanitising. Mirrors the settings schema of the Shopify theme block so both platforms offer the
 * same options with the same defaults.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Pure rules for the try-on button settings. No WordPress calls.
 */
final class ButtonStyle {

	const DEFAULT_TEXT = 'Try it on virtually';

	const MAX_TEXT_LENGTH = 60;

	const MAX_SELECTOR_LENGTH = 200;

	/**
	 * Allowed values per select setting. The first entry is not the default; see defaults().
	 */
	const CHOICES = array(
		'display_mode'     => array( 'inline', 'floating' ),
		'icon_type'        => array( 'camera', 'sparkles', 'shirt', 'tops', 'bottoms', 'fullbody', 'eyewear', 'footwear', 'headwear', 'jewelry', 'accessories', 'none' ),
		'button_fill'      => array( 'solid', 'outline' ),
		'button_size'      => array( 'small', 'medium', 'large' ),
		'corner_radius'    => array( 'none', 'small', 'medium', 'large', 'pill' ),
		'font_weight'      => array( '400', '500', '600', '700' ),
		'button_style'     => array( 'full_width', 'inline' ),
		'button_alignment' => array( 'left', 'center', 'right' ),
		'overlay_position' => array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ),
	);

	/**
	 * Default settings, the same as the Shopify block schema.
	 *
	 * @param string $button_text Default label, so the caller can pass a translated one.
	 * @return array<string, string>
	 */
	public static function defaults( $button_text = self::DEFAULT_TEXT ) {
		return array(
			'display_mode'         => 'inline',
			'button_text'          => (string) $button_text,
			'icon_type'            => 'camera',
			'button_fill'          => 'solid',
			'button_primary_color' => '#053369',
			'button_text_color'    => '#ffffff',
			'button_size'          => 'medium',
			'corner_radius'        => 'medium',
			'font_weight'          => '500',
			'button_style'         => 'full_width',
			'button_alignment'     => 'left',
			'overlay_position'     => 'bottom-right',
			'image_selector'       => '',
		);
	}

	/**
	 * Cleans untrusted input. Unknown keys are dropped, invalid values fall back to the default.
	 *
	 * @param mixed                 $input          Raw settings, usually from a form post.
	 * @param array<string, string> $defaults       Defaults from defaults().
	 * @param string|null           $localized_text The default label in the current user's language, as the settings form
	 *                                              prefills it. A label equal to it is stored as DEFAULT_TEXT, so a default
	 *                                              is never saved as custom text in whatever language the admin used.
	 * @return array<string, string>
	 */
	public static function sanitize( $input, array $defaults, $localized_text = null ) {
		$input = is_array( $input ) ? $input : array();
		$clean = $defaults;

		foreach ( self::CHOICES as $key => $allowed ) {
			if ( isset( $input[ $key ] ) && in_array( (string) $input[ $key ], $allowed, true ) ) {
				$clean[ $key ] = (string) $input[ $key ];
			}
		}

		foreach ( array( 'button_primary_color', 'button_text_color' ) as $key ) {
			$color = isset( $input[ $key ] ) ? self::sanitize_color( $input[ $key ] ) : '';
			if ( '' !== $color ) {
				$clean[ $key ] = $color;
			}
		}

		// An empty label is allowed: the floating badge then shows the icon alone.
		if ( isset( $input['button_text'] ) && is_scalar( $input['button_text'] ) ) {
			$clean['button_text'] = self::clean_text( (string) $input['button_text'], self::MAX_TEXT_LENGTH );
		}
		if ( isset( $input['image_selector'] ) && is_scalar( $input['image_selector'] ) ) {
			// ">" is a valid CSS child combinator, so only "<" is removed. Output is escaped where it is printed.
			$selector                = str_replace( '<', '', (string) $input['image_selector'] );
			$clean['image_selector'] = self::clean_text( $selector, self::MAX_SELECTOR_LENGTH, false );
		}

		// The storefront widget translates DEFAULT_TEXT per shopper but shows any other label as typed.
		if ( null !== $localized_text && '' !== $localized_text && (string) $localized_text === $clean['button_text'] ) {
			$clean['button_text'] = self::DEFAULT_TEXT;
		}

		return $clean;
	}

	/**
	 * Maps stored settings onto the widget config keys the storefront script reads.
	 *
	 * @param array<string, string> $style Sanitised settings.
	 * @return array<string, string>
	 */
	public static function to_widget_config( array $style ) {
		return array(
			'displayMode'        => $style['display_mode'],
			'buttonText'         => $style['button_text'],
			'buttonStyle'        => $style['button_style'],
			'buttonFill'         => $style['button_fill'],
			'buttonAlignment'    => $style['button_alignment'],
			'buttonSize'         => $style['button_size'],
			'buttonPrimaryColor' => $style['button_primary_color'],
			'buttonTextColor'    => $style['button_text_color'],
			'iconType'           => $style['icon_type'],
			'cornerRadius'       => $style['corner_radius'],
			'fontWeight'         => $style['font_weight'],
			'overlayPosition'    => $style['overlay_position'],
			'imageSelector'      => $style['image_selector'],
		);
	}

	/**
	 * Accepts #rgb or #rrggbb and returns it lower-cased, or '' when invalid.
	 *
	 * @param mixed $value Raw colour.
	 * @return string
	 */
	public static function sanitize_color( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = strtolower( trim( $value ) );
		return 1 === preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $value ) ? $value : '';
	}

	/**
	 * Strips markup, control characters and angle brackets, collapses whitespace and caps the length.
	 *
	 * @param string $value       Raw text.
	 * @param int    $max         Maximum length in characters.
	 * @param bool   $strip_angle Also remove stray "<" and ">".
	 * @return string
	 */
	private static function clean_text( $value, $max, $strip_angle = true ) {
		$value = preg_replace( '/<[^>]*>/', '', $value );
		$value = preg_replace( $strip_angle ? '/[\x00-\x1F\x7F<>]/u' : '/[\x00-\x1F\x7F]/u', '', (string) $value );
		$value = trim( (string) preg_replace( '/\s+/u', ' ', (string) $value ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}
}
