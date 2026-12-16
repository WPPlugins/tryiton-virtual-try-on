<?php
/**
 * Connect, paste key and disconnect actions.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Services\ConnectionException;
use TryItOn\WooCommerce\Services\ConnectionService;
use TryItOn\WooCommerce\Infra\Config;

defined( 'ABSPATH' ) || exit;

/**
 * Admin-post handlers for the connect flow, plus the connect card the pages show.
 */
class ConnectController {

	const START      = 'tryiton_connect_start';
	const CALLBACK   = 'tryiton_connect_callback';
	const PASTE      = 'tryiton_connect_paste';
	const DISCONNECT = 'tryiton_disconnect';

	/**
	 * Connection service.
	 *
	 * @var ConnectionService
	 */
	private $connection;

	/**
	 * Constructor.
	 *
	 * @param ConnectionService $connection Connection service.
	 */
	public function __construct( ConnectionService $connection ) {
		$this->connection = $connection;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_post_' . self::START, array( $this, 'start' ) );
		add_action( 'admin_post_' . self::CALLBACK, array( $this, 'callback' ) );
		add_action( 'admin_post_' . self::PASTE, array( $this, 'paste' ) );
		add_action( 'admin_post_' . self::DISCONNECT, array( $this, 'disconnect' ) );
	}

	/**
	 * Sends the merchant to the TryItOn connect page.
	 *
	 * @return void
	 */
	public function start() {
		AdminUi::guard();
		check_admin_referer( self::START );
		$from     = $this->posted_from();
		$callback = AdminUi::post_url( self::CALLBACK, array( 'tryiton_from' => $from ) );
		AdminUi::redirect_external( $this->connection->begin( $callback ), $this->back_url( $from, false ) );
	}

	/**
	 * Return leg of the connect flow. The state value is the CSRF check: it is random, single use, bound to this user
	 * and expires after 10 minutes. A nonce can't be used because the URL round-trips through TryItOn.
	 *
	 * @return void
	 */
	public function callback() {
		AdminUi::guard();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Protected by the PKCE state, see above.
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$state = isset( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : '';
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		$from  = isset( $_GET['tryiton_from'] ) ? sanitize_key( wp_unslash( $_GET['tryiton_from'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		try {
			$account = $this->connection->complete( $code, $state, $error );
			$this->flash_connected( $account );
			AdminUi::redirect( $this->back_url( $from, true ) );
		} catch ( ConnectionException $e ) {
			AdminUi::flash( 'error', self::message_for( $e ) );
			AdminUi::redirect( $this->back_url( $from, false ) );
		}
	}

	/**
	 * Connects with a pasted connection key.
	 *
	 * @return void
	 */
	public function paste() {
		AdminUi::guard();
		check_admin_referer( self::PASTE );
		$from = $this->posted_from();
		$key  = isset( $_POST['tryiton_connection_key'] ) ? sanitize_text_field( wp_unslash( $_POST['tryiton_connection_key'] ) ) : '';
		try {
			$this->flash_connected( $this->connection->connect_with_key( $key ) );
			AdminUi::redirect( $this->back_url( $from, true ) );
		} catch ( ConnectionException $e ) {
			AdminUi::flash( 'error', self::message_for( $e ) );
			AdminUi::redirect( $this->back_url( $from, false ) );
		}
	}

	/**
	 * Disconnects the store. The widget disappears at once.
	 *
	 * @return void
	 */
	public function disconnect() {
		AdminUi::guard();
		check_admin_referer( self::DISCONNECT );
		$confirmed = $this->connection->disconnect( false );
		AdminUi::flash(
			$confirmed ? 'success' : 'warning',
			$confirmed
				? __( 'Your store is disconnected. The try-on button is no longer shown.', 'tryiton-virtual-try-on' )
				: __( 'Your store is disconnected here, but we could not reach TryItOn to confirm. The button is hidden either way.', 'tryiton-virtual-try-on' )
		);
		AdminUi::redirect( AdminUi::page_url( Menu::SETTINGS ) );
	}

	/**
	 * The connect card: a Connect button and, under "Advanced", the paste-a-key form.
	 *
	 * @param string $from Where to come back to: "dashboard" or "onboarding".
	 * @return void
	 */
	public static function render_connect_card( $from ) {
		?>
		<div class="tryiton-card tryiton-connect">
			<h2><?php esc_html_e( 'Connect your TryItOn account', 'tryiton-virtual-try-on' ); ?></h2>
			<p><?php esc_html_e( 'Log in or sign up on TryItOn and approve this store. It takes a minute. Your plan, credits and analytics live in that account.', 'tryiton-virtual-try-on' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::START ); ?>">
				<input type="hidden" name="tryiton_from" value="<?php echo esc_attr( $from ); ?>">
				<?php wp_nonce_field( self::START ); ?>
				<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Connect to TryItOn', 'tryiton-virtual-try-on' ); ?></button>
			</form>
			<details class="tryiton-advanced">
				<summary><?php esc_html_e( 'Advanced: connect with a key', 'tryiton-virtual-try-on' ); ?></summary>
				<p><?php esc_html_e( 'If the redirect does not work on your host, create a connection key on TryItOn and paste it here. Keys work once and expire after an hour.', 'tryiton-virtual-try-on' ); ?></p>
				<p>
					<a href="<?php echo esc_url( self::key_page_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Get a connection key', 'tryiton-virtual-try-on' ); ?>
					</a>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::PASTE ); ?>">
					<input type="hidden" name="tryiton_from" value="<?php echo esc_attr( $from ); ?>">
					<?php wp_nonce_field( self::PASTE ); ?>
					<label class="screen-reader-text" for="tryiton_connection_key"><?php esc_html_e( 'Connection key', 'tryiton-virtual-try-on' ); ?></label>
					<input type="text" id="tryiton_connection_key" name="tryiton_connection_key" class="regular-text code" placeholder="tiwcc_..." autocomplete="off" required>
					<button type="submit" class="button"><?php esc_html_e( 'Connect with key', 'tryiton-virtual-try-on' ); ?></button>
				</form>
			</details>
		</div>
		<?php
	}

	/**
	 * The connect page's connection key view for this store.
	 *
	 * @return string
	 */
	private static function key_page_url() {
		$query = array(
			'store_url' => home_url(),
			'mode'      => 'key',
		);

		return Config::connect_url() . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Translated message for a connect failure.
	 *
	 * @param ConnectionException $e Failure.
	 * @return string
	 */
	public static function message_for( ConnectionException $e ) {
		switch ( $e->reason() ) {
			case ConnectionException::DENIED:
				return __( 'You cancelled the connection. Nothing was changed.', 'tryiton-virtual-try-on' );
			case ConnectionException::STATE_MISMATCH:
				return __( 'That connection link expired or was opened in another session. Please try again.', 'tryiton-virtual-try-on' );
			case ConnectionException::INVALID_KEY:
				return __( 'That does not look like a connection key. Copy it again from the TryItOn connect page.', 'tryiton-virtual-try-on' );
			case ConnectionException::REJECTED:
				return __( 'TryItOn did not accept that code. It may have expired or been used already. Please try again.', 'tryiton-virtual-try-on' );
			case ConnectionException::UNREACHABLE:
				return __( 'We could not reach TryItOn. Check that your server can make outgoing requests, then try again.', 'tryiton-virtual-try-on' );
			default:
				return __( 'Something went wrong on our side. Please try again in a minute.', 'tryiton-virtual-try-on' );
		}
	}

	/**
	 * Success notice after connecting.
	 *
	 * @param array<string, string> $account Account details.
	 * @return void
	 */
	private function flash_connected( array $account ) {
		$email   = isset( $account['email'] ) ? $account['email'] : '';
		$message = __( 'Connected to TryItOn.', 'tryiton-virtual-try-on' );
		if ( '' !== $email ) {
			/* translators: %s: TryItOn account email. */
			$message = sprintf( __( 'Connected to TryItOn as %s.', 'tryiton-virtual-try-on' ), $email );
		}
		AdminUi::flash( 'success', $message );
	}

	/**
	 * The "from" field of a posted form.
	 *
	 * @return string
	 */
	private function posted_from() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Callers verify the nonce first.
		return isset( $_POST['tryiton_from'] ) ? sanitize_key( wp_unslash( $_POST['tryiton_from'] ) ) : '';
	}

	/**
	 * Where to go after a connect attempt.
	 *
	 * @param string $from      "onboarding" or anything else.
	 * @param bool   $succeeded Whether the store is now connected.
	 * @return string
	 */
	private function back_url( $from, $succeeded ) {
		if ( 'onboarding' === $from ) {
			return OnboardingPage::step_url( $succeeded ? OnboardingPage::next_step( 'connect' ) : 'connect' );
		}
		return AdminUi::page_url( Menu::DASHBOARD );
	}
}
