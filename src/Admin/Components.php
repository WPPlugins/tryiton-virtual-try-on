<?php
/**
 * Layout pieces shared by the admin screens: sections, switch rows, fields, reveal groups and the save bar.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Markup only, styled by assets/css/admin.css. Open and close calls come in pairs. A reveal group is shown while its
 * switch is on (or its radio has a given value); admin.js keeps it in step, and the server renders it hidden already so
 * nothing flashes before the script runs. Hidden fields still post, so a section that is switched off keeps its values.
 */
final class Components {

	/**
	 * Opens a settings section: title and description on the left, a card on the right.
	 *
	 * @param string $title       Section title.
	 * @param string $description Plain text under the title.
	 * @param string $id          Optional element id.
	 * @return void
	 */
	public static function section_open( $title, $description = '', $id = '' ) {
		printf( '<section class="tryiton-section"%s>', '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' );
		echo '<div class="tryiton-section__intro"><h2>' . esc_html( $title ) . '</h2>';
		if ( '' !== $description ) {
			echo '<p>' . esc_html( $description ) . '</p>';
		}
		echo '</div><div class="tryiton-section__card">';
	}

	/**
	 * Closes a section.
	 *
	 * @return void
	 */
	public static function section_close() {
		echo '</div></section>';
	}

	/**
	 * Opens a titled panel: a card for a group of fields that needs no description column (button style).
	 *
	 * @param string $title Panel title.
	 * @param string $only  Optional display mode the panel belongs to (inline or floating); admin.js hides it otherwise.
	 * @return void
	 */
	public static function panel_open( $title, $only = '' ) {
		printf( '<div class="tryiton-panel"%s>', '' !== $only ? ' data-tryiton-only="' . esc_attr( $only ) . '"' : '' );
		echo '<h3 class="tryiton-panel__title">' . esc_html( $title ) . '</h3>';
	}

	/**
	 * Closes a panel.
	 *
	 * @return void
	 */
	public static function panel_close() {
		echo '</div>';
	}

	/**
	 * A row with a label, optional help and an on/off switch on the right.
	 *
	 * @param array<string, mixed> $args id and name of the input, checked, label, help (plain text), disabled (locked by
	 *                                   the plan), post_zero (post "0" when off, for local settings that merge partial
	 *                                   posts), and locked, locked_url and locked_cta for the note shown when disabled.
	 * @return void
	 */
	public static function switch_row( array $args ) {
		$args = array_merge(
			array(
				'id'         => '',
				'name'       => '',
				'checked'    => false,
				'label'      => '',
				'help'       => '',
				'disabled'   => false,
				'post_zero'  => false,
				'locked'     => '',
				'locked_url' => '',
				'locked_cta' => '',
			),
			$args
		);

		echo '<div class="tryiton-row tryiton-row--switch">';
		printf( '<div class="tryiton-row__text"><label class="tryiton-row__label" for="%1$s">%2$s</label>', esc_attr( $args['id'] ), esc_html( $args['label'] ) );
		if ( '' !== $args['help'] ) {
			echo '<p class="tryiton-row__help">' . esc_html( $args['help'] ) . '</p>';
		}
		if ( $args['disabled'] && '' !== $args['locked'] ) {
			echo '<p class="tryiton-locked"><span class="dashicons dashicons-lock" aria-hidden="true"></span> ' . esc_html( $args['locked'] );
			if ( '' !== $args['locked_url'] ) {
				printf( ' <a href="%1$s">%2$s</a>', esc_url( $args['locked_url'] ), esc_html( $args['locked_cta'] ) );
			}
			echo '</p>';
		}
		echo '</div>';
		if ( $args['post_zero'] && ! $args['disabled'] ) {
			printf( '<input type="hidden" name="%s" value="0">', esc_attr( $args['name'] ) );
		}
		printf(
			'<span class="tryiton-switch"><input type="checkbox" role="switch" id="%1$s" name="%2$s" value="1" %3$s %4$s><span class="tryiton-switch__track" aria-hidden="true"></span></span>',
			esc_attr( $args['id'] ),
			esc_attr( $args['name'] ),
			checked( (bool) $args['checked'], true, false ),
			disabled( (bool) $args['disabled'], true, false )
		);
		echo '</div>';
	}

	/**
	 * Opens a group shown only while a switch is on, or while a radio group has one value.
	 *
	 * @param string $control Id of the switch, or the name of the radio group.
	 * @param bool   $is_open Whether it starts open.
	 * @param string $when    For a radio group: the value that opens it.
	 * @return void
	 */
	public static function reveal_open( $control, $is_open, $when = '' ) {
		printf(
			'<div class="tryiton-reveal" data-tryiton-reveal="%1$s"%2$s%3$s>',
			esc_attr( $control ),
			'' !== $when ? ' data-tryiton-reveal-when="' . esc_attr( $when ) . '"' : '',
			$is_open ? '' : ' hidden'
		);
	}

	/**
	 * Closes a reveal group.
	 *
	 * @return void
	 */
	public static function reveal_close() {
		echo '</div>';
	}

	/**
	 * Opens a labelled field row. The caller prints the control, then calls field_close().
	 *
	 * @param string $label      Label text.
	 * @param string $control_id Id of the control, or '' for a group (radios).
	 * @return void
	 */
	public static function field_open( $label, $control_id = '' ) {
		echo '<div class="tryiton-row tryiton-field">';
		if ( '' !== $control_id ) {
			printf( '<label class="tryiton-row__label" for="%1$s">%2$s</label>', esc_attr( $control_id ), esc_html( $label ) );
		} else {
			echo '<span class="tryiton-row__label">' . esc_html( $label ) . '</span>';
		}
		echo '<div class="tryiton-field__control">';
	}

	/**
	 * Closes a field row, with optional help under the control.
	 *
	 * @param string $help Plain text.
	 * @return void
	 */
	public static function field_close( $help = '' ) {
		if ( '' !== $help ) {
			echo '<p class="tryiton-row__help">' . esc_html( $help ) . '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * A number input with a unit after it.
	 *
	 * @param string          $id     Input id.
	 * @param string          $name   Input name.
	 * @param int|string      $value  Current value ('' for empty).
	 * @param array<int, int> $bounds Min and max (max 0 = none).
	 * @param string          $unit   Text after the input.
	 * @return void
	 */
	public static function number( $id, $name, $value, array $bounds, $unit ) {
		printf(
			'<span class="tryiton-number"><input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d"%5$s step="1"> <span>%6$s</span></span>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( (string) $value ),
			(int) $bounds[0],
			! empty( $bounds[1] ) ? ' max="' . (int) $bounds[1] . '"' : '',
			esc_html( $unit )
		);
	}

	/**
	 * Radio buttons drawn as one segmented control.
	 *
	 * @param string                $name    Input name.
	 * @param array<string, string> $options Value => label.
	 * @param string                $current Selected value.
	 * @param string                $label   Accessible group label.
	 * @return void
	 */
	public static function segmented( $name, array $options, $current, $label ) {
		printf( '<span class="tryiton-segmented" role="radiogroup" aria-label="%s">', esc_attr( $label ) );
		foreach ( $options as $value => $text ) {
			printf(
				'<label><input type="radio" name="%1$s" value="%2$s" %3$s><span>%4$s</span></label>',
				esc_attr( $name ),
				esc_attr( (string) $value ),
				checked( (string) $current, (string) $value, false ),
				esc_html( $text )
			);
		}
		echo '</span>';
	}

	/**
	 * The bar that stays at the bottom of the screen while the form scrolls, with the save button.
	 *
	 * @param string $label Save button text.
	 * @return void
	 */
	public static function save_bar( $label ) {
		echo '<div class="tryiton-savebar" data-tryiton-savebar><span class="tryiton-savebar__status" data-tryiton-dirty hidden>';
		esc_html_e( 'You have unsaved changes.', 'tryiton-virtual-try-on' );
		echo '</span>';
		echo '<button type="button" class="button tryiton-savebar__discard" data-tryiton-discard hidden>' . esc_html__( 'Discard', 'tryiton-virtual-try-on' ) . '</button>';
		submit_button( $label, 'primary', 'submit', false );
		echo '</div>';
	}
}
