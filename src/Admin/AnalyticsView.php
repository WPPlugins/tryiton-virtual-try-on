<?php
/**
 * Analytics widgets for the dashboard, drawn with plain HTML and CSS bars.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the /analytics "data" object. No chart library: bars are divs sized in percent.
 */
final class AnalyticsView {

	/**
	 * Everything below the range picker.
	 *
	 * @param array<string, mixed> $data Analytics data.
	 * @return void
	 */
	public static function render( array $data ) {
		$conversion = isset( $data['conversion'] ) && is_array( $data['conversion'] ) ? $data['conversion'] : null;
		self::tiles( $data, $conversion );
		echo '<div class="tryiton-grid">';
		self::volume( isset( $data['byDay'] ) ? (array) $data['byDay'] : array() );
		self::funnel( isset( $data['engagement'] ) && is_array( $data['engagement'] ) ? $data['engagement'] : null, $conversion );
		self::ranked( __( 'By category', 'tryiton-virtual-try-on' ), isset( $data['byCategory'] ) ? (array) $data['byCategory'] : array(), 'category' );
		self::ranked( __( 'Most tried-on products', 'tryiton-virtual-try-on' ), isset( $data['topProducts'] ) ? (array) $data['topProducts'] : array(), 'title' );
		echo '</div>';
	}

	/**
	 * Headline numbers.
	 *
	 * @param array<string, mixed>      $data       Analytics data.
	 * @param array<string, mixed>|null $conversion Conversion block.
	 * @return void
	 */
	private static function tiles( array $data, $conversion ) {
		$tiles = array(
			__( 'Try-ons', 'tryiton-virtual-try-on' )      => number_format_i18n( (int) self::num( $data, 'total' ) ),
			__( 'Success rate', 'tryiton-virtual-try-on' ) => self::percent( self::num( $data, 'successRate' ) ),
		);
		if ( $conversion ) {
			$tiles[ __( 'Added to cart after a try-on', 'tryiton-virtual-try-on' ) ] = self::percent( self::num( $conversion, 'atcRate' ) );
			$tiles[ __( 'Attributed revenue', 'tryiton-virtual-try-on' ) ]           = AdminUi::money( self::num( $conversion, 'attributedRevenue' ), isset( $conversion['currency'] ) ? (string) $conversion['currency'] : '' );
		}
		echo '<div class="tryiton-tiles">';
		foreach ( $tiles as $label => $value ) {
			printf( '<div class="tryiton-card tryiton-tile"><span class="tryiton-tile-label">%1$s</span><strong class="tryiton-tile-value">%2$s</strong></div>', esc_html( $label ), esc_html( $value ) );
		}
		echo '</div>';
	}

	/**
	 * Try-ons per day as vertical bars.
	 *
	 * @param array<int, array<string, mixed>> $days Rows of { date, count }.
	 * @return void
	 */
	private static function volume( array $days ) {
		echo '<div class="tryiton-card tryiton-span-2"><h2>' . esc_html__( 'Try-ons over time', 'tryiton-virtual-try-on' ) . '</h2>';
		$max = $days ? max( array_map( array( self::class, 'count_of' ), $days ) ) : 0;
		if ( $max < 1 ) {
			// A row of zero-height bars reads as broken, so say there is nothing yet.
			self::empty_state();
			echo '</div>';
			return;
		}
		echo '<div class="tryiton-columns" role="img" aria-label="' . esc_attr__( 'Try-ons per day', 'tryiton-virtual-try-on' ) . '">';
		foreach ( $days as $day ) {
			$count = self::count_of( $day );
			$date  = isset( $day['date'] ) ? (string) $day['date'] : '';
			printf(
				'<span class="tryiton-column" style="height:%1$s%%" title="%2$s"></span>',
				esc_attr( (string) round( $count / $max * 100, 1 ) ),
				/* translators: 1: date, 2: number of try-ons. */
				esc_attr( sprintf( __( '%1$s: %2$d', 'tryiton-virtual-try-on' ), $date, $count ) )
			);
		}
		echo '</div></div>';
	}

	/**
	 * Engagement and conversion funnels.
	 *
	 * @param array<string, mixed>|null $engagement Engagement block.
	 * @param array<string, mixed>|null $conversion Conversion block.
	 * @return void
	 */
	private static function funnel( $engagement, $conversion ) {
		echo '<div class="tryiton-card tryiton-span-2"><h2>' . esc_html__( 'Funnel', 'tryiton-virtual-try-on' ) . '</h2>';
		if ( ! $engagement && ! $conversion ) {
			self::empty_state();
			echo '</div>';
			return;
		}
		// Engagement counts shoppers; conversion counts items (shopper and product pairs), so they stay two lists.
		if ( $engagement ) {
			echo '<h3>' . esc_html__( 'Shoppers', 'tryiton-virtual-try-on' ) . '</h3>';
			self::bars(
				array(
					__( 'Saw the button', 'tryiton-virtual-try-on' ) => self::num( $engagement, 'viewers' ),
					__( 'Opened it', 'tryiton-virtual-try-on' )      => self::num( $engagement, 'openers' ),
					__( 'Tried something on', 'tryiton-virtual-try-on' ) => self::num( $engagement, 'tryonVisitors' ),
				)
			);
		}
		if ( $conversion ) {
			echo '<h3>' . esc_html__( 'Items tried on', 'tryiton-virtual-try-on' ) . '</h3>';
			self::bars(
				array(
					__( 'Tried on', 'tryiton-virtual-try-on' )      => self::num( $conversion, 'triedOn' ),
					__( 'Then added to cart', 'tryiton-virtual-try-on' ) => self::num( $conversion, 'addedToCart' ),
					__( 'Then bought', 'tryiton-virtual-try-on' )   => self::num( $conversion, 'purchased' ),
				)
			);
			printf(
				'<p class="description">%s</p>',
				/* translators: %s: revenue amount with currency. */
				esc_html( sprintf( __( 'Revenue from shoppers who tried on first: %s', 'tryiton-virtual-try-on' ), AdminUi::money( self::num( $conversion, 'attributedRevenue' ), isset( $conversion['currency'] ) ? (string) $conversion['currency'] : '' ) ) )
			);
		}
		echo '</div>';
	}

	/**
	 * A ranked list (categories or products) as horizontal bars.
	 *
	 * @param string                           $title Card title.
	 * @param array<int, array<string, mixed>> $rows  Rows with a label key and count.
	 * @param string                           $key   Label key.
	 * @return void
	 */
	private static function ranked( $title, array $rows, $key ) {
		echo '<div class="tryiton-card"><h2>' . esc_html( $title ) . '</h2>';
		if ( ! $rows ) {
			self::empty_state();
			echo '</div>';
			return;
		}
		$bars = array();
		foreach ( array_slice( $rows, 0, 10 ) as $row ) {
			$label          = isset( $row[ $key ] ) && '' !== (string) $row[ $key ] ? (string) $row[ $key ] : __( 'Unknown', 'tryiton-virtual-try-on' );
			$bars[ $label ] = self::count_of( $row );
		}
		self::bars( $bars );
		echo '</div>';
	}

	/**
	 * Horizontal bars scaled to the largest value.
	 *
	 * @param array<string, float> $bars Label => value.
	 * @return void
	 */
	private static function bars( array $bars ) {
		$max = max( 1, max( $bars ) );
		echo '<ul class="tryiton-bars">';
		foreach ( $bars as $label => $value ) {
			printf(
				'<li><span class="tryiton-bar-label">%1$s</span><span class="tryiton-bar-track"><span class="tryiton-bar" style="width:%2$s%%"></span></span><span class="tryiton-bar-value">%3$s</span></li>',
				esc_html( (string) $label ),
				esc_attr( (string) round( $value / $max * 100, 1 ) ),
				esc_html( number_format_i18n( $value ) )
			);
		}
		echo '</ul>';
	}

	/**
	 * Placeholder for an empty widget.
	 *
	 * @return void
	 */
	private static function empty_state() {
		echo '<p class="tryiton-empty">' . esc_html__( 'No data for this period yet.', 'tryiton-virtual-try-on' ) . '</p>';
	}

	/**
	 * The "count" of a row.
	 *
	 * @param mixed $row Row.
	 * @return int
	 */
	private static function count_of( $row ) {
		return is_array( $row ) && isset( $row['count'] ) ? (int) $row['count'] : 0;
	}

	/**
	 * A numeric field or 0.
	 *
	 * @param array<string, mixed> $data Source.
	 * @param string               $key  Key.
	 * @return float
	 */
	private static function num( array $data, $key ) {
		return isset( $data[ $key ] ) && is_numeric( $data[ $key ] ) ? (float) $data[ $key ] : 0.0;
	}

	/**
	 * Formats a rate. The backend already sends percentages (0 to 100).
	 *
	 * @param float $rate Rate.
	 * @return string
	 */
	private static function percent( $rate ) {
		return number_format_i18n( $rate, 1 ) . '%';
	}
}
