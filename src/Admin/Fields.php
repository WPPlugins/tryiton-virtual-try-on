<?php
/**
 * Form fields shared by the settings pages and the wizard.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Domain\Placement;
use TryItOn\WooCommerce\Generated\Categories;
use TryItOn\WooCommerce\Infra\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Renders inputs named tryiton_settings[...] and tryiton_button[...], so the same markup posts to the Settings API and
 * to the wizard's handler.
 */
final class Fields {

	/**
	 * Translated labels for the button select options.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function button_choice_labels() {
		return array(
			'display_mode'     => array(
				'inline'   => __( 'Inline button', 'tryiton-virtual-try-on' ),
				'floating' => __( 'Floating on product image', 'tryiton-virtual-try-on' ),
			),
			'icon_type'        => array(
				'camera'      => __( 'Camera', 'tryiton-virtual-try-on' ),
				'sparkles'    => __( 'Sparkles', 'tryiton-virtual-try-on' ),
				'shirt'       => __( 'Shirt', 'tryiton-virtual-try-on' ),
				'tops'        => __( 'Top / T-shirt', 'tryiton-virtual-try-on' ),
				'bottoms'     => __( 'Bottoms / Pants', 'tryiton-virtual-try-on' ),
				'fullbody'    => __( 'Full body', 'tryiton-virtual-try-on' ),
				'eyewear'     => __( 'Eyewear', 'tryiton-virtual-try-on' ),
				'footwear'    => __( 'Footwear', 'tryiton-virtual-try-on' ),
				'headwear'    => __( 'Headwear', 'tryiton-virtual-try-on' ),
				'jewelry'     => __( 'Jewelry', 'tryiton-virtual-try-on' ),
				'accessories' => __( 'Accessories', 'tryiton-virtual-try-on' ),
				'none'        => __( 'None', 'tryiton-virtual-try-on' ),
			),
			'button_fill'      => array(
				'solid'   => __( 'Solid', 'tryiton-virtual-try-on' ),
				'outline' => __( 'Outline', 'tryiton-virtual-try-on' ),
			),
			'button_size'      => array(
				'small'  => __( 'Small', 'tryiton-virtual-try-on' ),
				'medium' => __( 'Medium', 'tryiton-virtual-try-on' ),
				'large'  => __( 'Large', 'tryiton-virtual-try-on' ),
			),
			'corner_radius'    => array(
				'none'   => __( 'None', 'tryiton-virtual-try-on' ),
				'small'  => __( 'Small', 'tryiton-virtual-try-on' ),
				'medium' => __( 'Medium', 'tryiton-virtual-try-on' ),
				'large'  => __( 'Large', 'tryiton-virtual-try-on' ),
				'pill'   => __( 'Fully rounded', 'tryiton-virtual-try-on' ),
			),
			'font_weight'      => array(
				'400' => __( 'Regular (400)', 'tryiton-virtual-try-on' ),
				'500' => __( 'Medium (500)', 'tryiton-virtual-try-on' ),
				'600' => __( 'Semi bold (600)', 'tryiton-virtual-try-on' ),
				'700' => __( 'Bold (700)', 'tryiton-virtual-try-on' ),
			),
			'button_style'     => array(
				'full_width' => __( 'Full width', 'tryiton-virtual-try-on' ),
				'inline'     => __( 'Inline', 'tryiton-virtual-try-on' ),
			),
			'button_alignment' => array(
				'left'   => __( 'Left', 'tryiton-virtual-try-on' ),
				'center' => __( 'Center', 'tryiton-virtual-try-on' ),
				'right'  => __( 'Right', 'tryiton-virtual-try-on' ),
			),
			'overlay_position' => array(
				'top-left'     => __( 'Top left', 'tryiton-virtual-try-on' ),
				'top-right'    => __( 'Top right', 'tryiton-virtual-try-on' ),
				'bottom-left'  => __( 'Bottom left', 'tryiton-virtual-try-on' ),
				'bottom-right' => __( 'Bottom right', 'tryiton-virtual-try-on' ),
			),
		);
	}

	/**
	 * The button style form, in panels, with the live preview next to it. Also used by the wizard.
	 *
	 * @param array<string, string> $style Current style.
	 * @return void
	 */
	public static function button_style( array $style ) {
		$labels = self::button_choice_labels();

		echo '<div class="tryiton-style-layout"><div class="tryiton-style-form">';

		Components::panel_open( __( 'Type', 'tryiton-virtual-try-on' ) );
		self::style_segmented( 'display_mode', __( 'Display style', 'tryiton-virtual-try-on' ), $labels, $style );
		self::style_text( 'button_text', __( 'Button text', 'tryiton-virtual-try-on' ), $style, __( 'Leave empty on a floating button to show the icon alone.', 'tryiton-virtual-try-on' ) );
		self::style_select( 'icon_type', __( 'Icon', 'tryiton-virtual-try-on' ), $labels, $style );
		Components::panel_close();

		Components::panel_open( __( 'Colors', 'tryiton-virtual-try-on' ) );
		self::style_segmented( 'button_fill', __( 'Fill', 'tryiton-virtual-try-on' ), $labels, $style );
		self::style_color( 'button_primary_color', __( 'Button color', 'tryiton-virtual-try-on' ), $style );
		self::style_color( 'button_text_color', __( 'Text color', 'tryiton-virtual-try-on' ), $style );
		Components::panel_close();

		Components::panel_open( __( 'Shape', 'tryiton-virtual-try-on' ) );
		self::style_segmented( 'button_size', __( 'Size', 'tryiton-virtual-try-on' ), $labels, $style );
		self::style_segmented( 'corner_radius', __( 'Corners', 'tryiton-virtual-try-on' ), $labels, $style );
		self::style_select( 'font_weight', __( 'Font weight', 'tryiton-virtual-try-on' ), $labels, $style );
		Components::panel_close();

		Components::panel_open( __( 'Layout', 'tryiton-virtual-try-on' ), 'inline' );
		self::style_segmented( 'button_style', __( 'Width', 'tryiton-virtual-try-on' ), $labels, $style );
		self::style_segmented( 'button_alignment', __( 'Alignment', 'tryiton-virtual-try-on' ), $labels, $style );
		Components::panel_close();

		Components::panel_open( __( 'Position', 'tryiton-virtual-try-on' ), 'floating' );
		self::style_select( 'overlay_position', __( 'Corner of the image', 'tryiton-virtual-try-on' ), $labels, $style );
		self::style_text( 'image_selector', __( 'Custom image selector (advanced)', 'tryiton-virtual-try-on' ), $style, __( 'Optional. A CSS selector for your product image, for example .my-gallery img. Only set it if the button lands on the wrong image.', 'tryiton-virtual-try-on' ) );
		Components::panel_close();

		echo '</div>';
		echo '<div class="tryiton-preview-wrap"><p class="tryiton-preview-label">' . esc_html__( 'Preview', 'tryiton-virtual-try-on' ) . '</p><div id="tryiton-preview" class="tryiton-preview"></div></div>';
		echo '</div>';
	}

	/**
	 * Input name of a button style key.
	 *
	 * @param string $key Style key.
	 * @return string
	 */
	private static function style_name( $key ) {
		return Options::BUTTON . '[' . $key . ']';
	}

	/**
	 * A button style choice as a segmented control.
	 *
	 * @param string                               $key    Style key.
	 * @param string                               $label  Field label.
	 * @param array<string, array<string, string>> $labels Choice labels.
	 * @param array<string, string>                $style  Current style.
	 * @return void
	 */
	private static function style_segmented( $key, $label, array $labels, array $style ) {
		Components::field_open( $label );
		Components::segmented( self::style_name( $key ), $labels[ $key ], $style[ $key ], $label );
		Components::field_close();
	}

	/**
	 * A button style choice as a select.
	 *
	 * @param string                               $key    Style key.
	 * @param string                               $label  Field label.
	 * @param array<string, array<string, string>> $labels Choice labels.
	 * @param array<string, string>                $style  Current style.
	 * @return void
	 */
	private static function style_select( $key, $label, array $labels, array $style ) {
		$id = 'tryiton_button_' . $key;
		Components::field_open( $label, $id );
		self::select( $id, self::style_name( $key ), $labels[ $key ], $style[ $key ] );
		Components::field_close();
	}

	/**
	 * A button style text field.
	 *
	 * @param string                $key   Style key.
	 * @param string                $label Field label.
	 * @param array<string, string> $style Current style.
	 * @param string                $help  Help text.
	 * @return void
	 */
	private static function style_text( $key, $label, array $style, $help ) {
		$id = 'tryiton_button_' . $key;
		Components::field_open( $label, $id );
		printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $id ), esc_attr( self::style_name( $key ) ), esc_attr( $style[ $key ] ) );
		Components::field_close( $help );
	}

	/**
	 * A button style color picker.
	 *
	 * @param string                $key   Style key.
	 * @param string                $label Field label.
	 * @param array<string, string> $style Current style.
	 * @return void
	 */
	private static function style_color( $key, $label, array $style ) {
		$id = 'tryiton_button_' . $key;
		Components::field_open( $label, $id );
		printf( '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="tryiton-color" data-default-color="%3$s">', esc_attr( $id ), esc_attr( self::style_name( $key ) ), esc_attr( $style[ $key ] ) );
		Components::field_close();
	}

	/**
	 * Placement select.
	 *
	 * @param string $current Current placement.
	 * @return void
	 */
	public static function placement( $current ) {
		$labels = array(
			'after_add_to_cart'     => __( 'After the add to cart button (recommended)', 'tryiton-virtual-try-on' ),
			'before_add_to_cart'    => __( 'Before the add to cart button', 'tryiton-virtual-try-on' ),
			'summary_after_title'   => __( 'Below the product title', 'tryiton-virtual-try-on' ),
			'summary_after_price'   => __( 'Below the price', 'tryiton-virtual-try-on' ),
			'summary_after_excerpt' => __( 'Below the short description', 'tryiton-virtual-try-on' ),
			'summary_after_meta'    => __( 'Below the product meta (SKU, categories)', 'tryiton-virtual-try-on' ),
			Placement::MANUAL       => __( 'Only where I add the shortcode or block', 'tryiton-virtual-try-on' ),
		);
		self::select( 'tryiton_placement', Options::SETTINGS . '[placement]', $labels, $current );
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Block themes add the button after the add to cart form on their own. You can also place it anywhere with the [tryiton_button] shortcode or the "Virtual try-on button" block.', 'tryiton-virtual-try-on' )
		);
	}

	/**
	 * Category and subcategory selects. admin.js narrows the subcategory list to the chosen category.
	 *
	 * @param string $name_prefix Input name prefix, e.g. "tryiton_settings[default_".
	 * @param string $id_prefix   Id prefix.
	 * @param string $category    Current category.
	 * @param string $subcategory Current subcategory.
	 * @param string $empty_label Label of the "not set" option.
	 * @return void
	 */
	public static function category_pair( $name_prefix, $id_prefix, $category, $subcategory, $empty_label ) {
		$categories = array( '' => $empty_label );
		$subs       = array();
		foreach ( Categories::all() as $row ) {
			$categories[ $row['value'] ] = $row['label'];
			if ( $row['value'] === $category ) {
				$subs = self::subcategory_options( $row['subs'] );
			}
		}
		echo '<span class="tryiton-category-pair">';
		self::select( $id_prefix . 'category', $name_prefix . 'category]', $categories, $category, 'data-tryiton-category' );
		echo ' ';
		self::select( $id_prefix . 'subcategory', $name_prefix . 'subcategory]', $subs, $subcategory, 'data-tryiton-subcategory' );
		echo '</span>';
	}

	/**
	 * Subcategory select options for one category. Categories with their own "auto" keep it; others get an
	 * "Auto" entry with an empty value, which resolves to auto-detection.
	 *
	 * @param array<int, array{value: string, label: string}> $subs Subcategory rows.
	 * @return array<string, string>
	 */
	public static function subcategory_options( array $subs ) {
		if ( ! $subs ) {
			return array();
		}
		$options = array();
		$values  = wp_list_pluck( $subs, 'value' );
		if ( ! in_array( 'auto', $values, true ) ) {
			$options[''] = __( 'Auto', 'tryiton-virtual-try-on' );
		}
		foreach ( $subs as $sub ) {
			$options[ $sub['value'] ] = $sub['label'];
		}
		return $options;
	}

	/**
	 * A product category checklist for the targeting settings.
	 *
	 * @param string $key      Settings key: enabled_categories or excluded_categories.
	 * @param int[]  $selected Selected term ids.
	 * @return void
	 */
	public static function product_categories( $key, array $selected ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$name  = Options::SETTINGS . '[' . $key . '][]';
		// The empty value makes an all-unchecked list still reach the sanitizer as "clear".
		printf( '<input type="hidden" name="%s" value="">', esc_attr( $name ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			printf( '<p class="description">%s</p>', esc_html__( 'You have no product categories yet.', 'tryiton-virtual-try-on' ) );
			return;
		}
		echo '<ul class="tryiton-checklist">';
		foreach ( $terms as $term ) {
			printf(
				'<li><label><input type="checkbox" name="%1$s" value="%2$d" %3$s> %4$s <span class="count">(%5$d)</span></label></li>',
				esc_attr( $name ),
				(int) $term->term_id,
				checked( in_array( (int) $term->term_id, $selected, true ), true, false ),
				esc_html( $term->name ),
				(int) $term->count
			);
		}
		echo '</ul>';
	}

	/**
	 * A checkbox that posts "0" when unchecked.
	 *
	 * @param string $name    Input name.
	 * @param bool   $checked Current state.
	 * @param string $label   Label text.
	 * @return void
	 */
	public static function checkbox( $name, $checked, $label ) {
		printf( '<input type="hidden" name="%s" value="0">', esc_attr( $name ) );
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
			esc_attr( $name ),
			checked( $checked, true, false ),
			esc_html( $label )
		);
	}

	/**
	 * A select element.
	 *
	 * @param string                $id      Element id.
	 * @param string                $name    Input name.
	 * @param array<string, string> $options Value => label.
	 * @param string                $current Selected value.
	 * @param string                $attr    Extra attribute name (no value).
	 * @return void
	 */
	public static function select( $id, $name, array $options, $current, $attr = '' ) {
		printf( '<select id="%1$s" name="%2$s" %3$s>', esc_attr( $id ), esc_attr( $name ), '' !== $attr ? esc_attr( $attr ) : '' );
		foreach ( $options as $value => $label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( (string) $value ), selected( (string) $current, (string) $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}
}
