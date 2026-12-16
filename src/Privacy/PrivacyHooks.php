<?php
/**
 * WordPress privacy tools integration.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Privacy;

use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Config;
use TryItOn\WooCommerce\Services\PrivacyService;
use TryItOn\WooCommerce\Services\VisitorIdService;

defined( 'ABSPATH' ) || exit;

/**
 * Personal data exporter and eraser, privacy policy text, and WP Consent API registration.
 */
class PrivacyHooks {

	const GROUP_ID = 'tryiton';

	/**
	 * Privacy service.
	 *
	 * @var PrivacyService
	 */
	private $privacy;

	/**
	 * Constructor.
	 *
	 * @param PrivacyService $privacy Privacy service.
	 */
	public function __construct( PrivacyService $privacy ) {
		$this->privacy = $privacy;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'add_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_text' ) );
		add_filter( 'wp_consent_api_registered_' . plugin_basename( TRYITON_PLUGIN_FILE ), '__return_true' );
		add_action( 'init', array( $this, 'register_cookie_info' ) );
	}

	/**
	 * Registers the exporter.
	 *
	 * @param array<string, array<string, mixed>> $exporters Exporters.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_exporter( $exporters ) {
		$exporters['tryiton-virtual-try-on'] = array(
			'exporter_friendly_name' => __( 'TryItOn virtual try-on', 'tryiton-virtual-try-on' ),
			'callback'               => array( $this, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param array<string, array<string, mixed>> $erasers Erasers.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_eraser( $erasers ) {
		$erasers['tryiton-virtual-try-on'] = array(
			'eraser_friendly_name' => __( 'TryItOn virtual try-on', 'tryiton-virtual-try-on' ),
			'callback'             => array( $this, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Exporter callback.
	 *
	 * @param string $email Customer email.
	 * @param int    $page  Page (all data fits in one).
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export( $email, $page = 1 ) {
		unset( $page );
		$items = array();
		foreach ( $this->privacy->visitor_ids( $email ) as $visitor_id ) {
			$items[] = $this->item( 'visitor-' . $visitor_id, array( __( 'Visitor id', 'tryiton-virtual-try-on' ) => $visitor_id ) );
		}
		try {
			$data = $this->privacy->export( $email );
		} catch ( BackendException $e ) {
			$items[] = $this->item( 'error', array( __( 'Note', 'tryiton-virtual-try-on' ) => __( 'TryItOn could not be reached, so try-on history is missing from this export. Please run it again later.', 'tryiton-virtual-try-on' ) ) );
			$data    = array(
				'tryons' => array(),
				'events' => array(),
			);
		}
		foreach ( $data['tryons'] as $index => $tryon ) {
			$items[] = $this->item( 'tryon-' . $index, $this->tryon_fields( (array) $tryon ) );
		}
		foreach ( $data['events'] as $index => $event ) {
			$items[] = $this->item( 'event-' . $index, $this->event_fields( (array) $event ) );
		}
		return array(
			'data' => $items,
			'done' => true,
		);
	}

	/**
	 * Eraser callback.
	 *
	 * @param string $email Customer email.
	 * @param int    $page  Page (all data fits in one).
	 * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
	 */
	public function erase( $email, $page = 1 ) {
		unset( $page );
		$result = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
		if ( ! $this->privacy->visitor_ids( $email ) ) {
			return $result;
		}
		if ( ! $this->privacy->is_connected() ) {
			$result['items_retained'] = true;
			$result['messages'][]     = __( 'TryItOn is not connected, so try-on data held by TryItOn could not be erased. Reconnect and run the eraser again.', 'tryiton-virtual-try-on' );
			return $result;
		}
		try {
			$counts                  = $this->privacy->erase( $email );
			$result['items_removed'] = $counts['remote'] > 0 || $counts['local'] > 0;
		} catch ( BackendException $e ) {
			$result['items_retained'] = true;
			$result['messages'][]     = __( 'TryItOn could not be reached, so try-on data was not erased. Please run the eraser again later.', 'tryiton-virtual-try-on' );
		}
		return $result;
	}

	/**
	 * Suggested privacy policy text.
	 *
	 * @return void
	 */
	public function add_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p>' . esc_html__( 'Our product pages offer a virtual try-on powered by TryItOn (tryiton.now). When you use it, the photo you upload and the product image are sent to TryItOn to create the try-on picture.', 'tryiton-virtual-try-on' ) . '</p>';
		$text .= '<p>' . esc_html__( 'If you allow statistics cookies, we set a cookie called tryiton_vid with a random id for one year. It lets us count product page views and checkouts that show the try-on button, and measure whether a try-on led to adding the product to the cart or buying it. With a checkout start we send TryItOn only the random id and our store address, and with a product view we add the product id. With an add to cart we send the product id and name, and for purchases the order id, line values and currency. We do not send your name, email or address.', 'tryiton-virtual-try-on' ) . '</p>';
		$text .= '<p>' . esc_html__( 'If you use the live try-on, the video from your camera is streamed to the live video service TryItOn uses, for that session only, to show the product on you as you move. TryItOn does not record it.', 'tryiton-virtual-try-on' ) . '</p>';
		$text .= '<p>' . esc_html__( 'If you subscribe to our newsletter in the try-on window, the email address you enter is passed through TryItOn to our email service. TryItOn does not keep it.', 'tryiton-virtual-try-on' ) . '</p>';
		$text .= '<p>' . sprintf(
			/* translators: 1: privacy policy URL, 2: terms URL. */
			wp_kses_post( __( 'See the TryItOn <a href="%1$s">privacy policy</a> and <a href="%2$s">terms</a>.', 'tryiton-virtual-try-on' ) ),
			esc_url( Config::legal_url( 'privacy-policy' ) ),
			esc_url( Config::legal_url( 'tos' ) )
		) . '</p>';
		wp_add_privacy_policy_content( __( 'TryItOn Virtual Try-On', 'tryiton-virtual-try-on' ), wp_kses_post( $text ) );
	}

	/**
	 * Describes the cookie to consent plugins that support the WP Consent API.
	 *
	 * @return void
	 */
	public function register_cookie_info() {
		if ( function_exists( 'wp_add_cookie_info' ) ) {
			wp_add_cookie_info(
				VisitorIdService::COOKIE,
				'TryItOn',
				'statistics',
				__( '1 year', 'tryiton-virtual-try-on' ),
				__( 'Counts product views and checkouts, and links a virtual try-on to a later add to cart or purchase.', 'tryiton-virtual-try-on' ),
				__( 'A random visitor id', 'tryiton-virtual-try-on' )
			);
		}
	}

	/**
	 * One export item.
	 *
	 * @param string                $id     Item id.
	 * @param array<string, string> $fields Label => value.
	 * @return array<string, mixed>
	 */
	private function item( $id, array $fields ) {
		$data = array();
		foreach ( $fields as $name => $value ) {
			$data[] = array(
				'name'  => $name,
				'value' => $value,
			);
		}
		return array(
			'group_id'    => self::GROUP_ID,
			'group_label' => __( 'Virtual try-on', 'tryiton-virtual-try-on' ),
			'item_id'     => 'tryiton-' . $id,
			'data'        => $data,
		);
	}

	/**
	 * Export fields of one try-on.
	 *
	 * @param array<string, mixed> $tryon Try-on.
	 * @return array<string, string>
	 */
	private function tryon_fields( array $tryon ) {
		return array(
			__( 'Type', 'tryiton-virtual-try-on' )     => __( 'Try-on', 'tryiton-virtual-try-on' ),
			__( 'Product', 'tryiton-virtual-try-on' )  => self::text( $tryon, 'productTitle' ),
			__( 'Category', 'tryiton-virtual-try-on' ) => trim( self::text( $tryon, 'category' ) . ' ' . self::text( $tryon, 'subcategory' ) ),
			__( 'Status', 'tryiton-virtual-try-on' )   => self::text( $tryon, 'status' ),
			__( 'Date', 'tryiton-virtual-try-on' )     => self::text( $tryon, 'createdAt' ),
		);
	}

	/**
	 * Export fields of one storefront event.
	 *
	 * @param array<string, mixed> $event Event.
	 * @return array<string, string>
	 */
	private function event_fields( array $event ) {
		$labels = array(
			'widget_view' => __( 'Saw the try-on button', 'tryiton-virtual-try-on' ),
			'widget_open' => __( 'Opened the try-on window', 'tryiton-virtual-try-on' ),
			'add_to_cart' => __( 'Added to cart', 'tryiton-virtual-try-on' ),
			'purchase'    => __( 'Bought', 'tryiton-virtual-try-on' ),
		);
		$type   = self::text( $event, 'type' );
		$fields = array(
			__( 'Type', 'tryiton-virtual-try-on' )    => isset( $labels[ $type ] ) ? $labels[ $type ] : $type,
			__( 'Product', 'tryiton-virtual-try-on' ) => self::text( $event, 'productTitle' ),
		);
		// Only purchases carry a value.
		$value = trim( self::text( $event, 'value' ) . ' ' . self::text( $event, 'currency' ) );
		if ( '' !== $value ) {
			$fields[ __( 'Value', 'tryiton-virtual-try-on' ) ] = $value;
		}
		$fields[ __( 'Date', 'tryiton-virtual-try-on' ) ] = self::text( $event, 'createdAt' );
		return $fields;
	}

	/**
	 * A scalar field as text.
	 *
	 * @param array<string, mixed> $row Row.
	 * @param string               $key Key.
	 * @return string
	 */
	private static function text( array $row, $key ) {
		return isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
	}
}
