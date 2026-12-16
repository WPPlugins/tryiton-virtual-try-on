<?php
/**
 * Composition root.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce;

use TryItOn\WooCommerce\Admin\BillingController;
use TryItOn\WooCommerce\Admin\BillingPage;
use TryItOn\WooCommerce\Admin\ButtonPage;
use TryItOn\WooCommerce\Admin\ConnectController;
use TryItOn\WooCommerce\Admin\ConnectionCheck;
use TryItOn\WooCommerce\Admin\DashboardPage;
use TryItOn\WooCommerce\Admin\DomainSync;
use TryItOn\WooCommerce\Admin\Menu;
use TryItOn\WooCommerce\Admin\Notices;
use TryItOn\WooCommerce\Admin\OnboardingController;
use TryItOn\WooCommerce\Admin\OnboardingPage;
use TryItOn\WooCommerce\Admin\ProductDataTab;
use TryItOn\WooCommerce\Admin\ProductListColumn;
use TryItOn\WooCommerce\Admin\ProductsPage;
use TryItOn\WooCommerce\Admin\SettingsPage;
use TryItOn\WooCommerce\Infra\BackendClient;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Infra\OrderRepository;
use TryItOn\WooCommerce\Infra\ProductRepository;
use TryItOn\WooCommerce\Infra\Scheduler;
use TryItOn\WooCommerce\Privacy\PrivacyHooks;
use TryItOn\WooCommerce\Services\AccountService;
use TryItOn\WooCommerce\Services\BillingService;
use TryItOn\WooCommerce\Services\ConnectionService;
use TryItOn\WooCommerce\Services\EventService;
use TryItOn\WooCommerce\Services\PrivacyService;
use TryItOn\WooCommerce\Services\VisitorIdService;
use TryItOn\WooCommerce\Services\WidgetConfigBuilder;
use TryItOn\WooCommerce\Storefront\Assets;
use TryItOn\WooCommerce\Storefront\EventHooks;
use TryItOn\WooCommerce\Storefront\WidgetRenderer;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the object graph and registers hooks. No logic lives here.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Wires every hook. Called on plugins_loaded once WooCommerce is active.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		$options    = new Options();
		$client     = new BackendClient( $options );
		$scheduler  = new Scheduler();
		$products   = new ProductRepository();
		$orders     = new OrderRepository();
		$visitors   = new VisitorIdService( $options );
		$connection = new ConnectionService( $options, $client );
		$account    = new AccountService( $options, $client );
		$events     = new EventService( $options, $client, $scheduler, $products, $orders, $visitors );

		add_action( ConnectionService::CHANGED_ACTION, array( $account, 'flush' ) );

		$assets = new Assets( $options );
		$assets->register();
		( new WidgetRenderer( new WidgetConfigBuilder( $options, $products ), $assets, $options ) )->register();
		( new EventHooks( $events ) )->register();
		( new PrivacyHooks( new PrivacyService( $options, $client, $orders ) ) )->register();
		( new DomainSync( $connection, $scheduler ) )->register();
		( new ConnectionCheck( $options, $account, $scheduler ) )->register();

		if ( is_admin() ) {
			self::boot_admin( $options, $client, $account, $connection, $products );
		}
	}

	/**
	 * Admin-only wiring.
	 *
	 * @param Options           $options    Options.
	 * @param BackendClient     $client     Backend client.
	 * @param AccountService    $account    Account service.
	 * @param ConnectionService $connection Connection service.
	 * @param ProductRepository $products   Products.
	 * @return void
	 */
	private static function boot_admin( Options $options, BackendClient $client, AccountService $account, ConnectionService $connection, ProductRepository $products ) {
		$settings_page = new SettingsPage( $options, $account );
		$pages         = array(
			Menu::DASHBOARD  => new DashboardPage( $options, $account ),
			Menu::PRODUCTS   => new ProductsPage( $options ),
			Menu::BUTTON     => new ButtonPage( $options ),
			Menu::BILLING    => new BillingPage( $options, $account ),
			Menu::SETTINGS   => $settings_page,
			Menu::ONBOARDING => new OnboardingPage( $options, $account ),
		);
		( new Menu( $options, $pages ) )->register();
		$settings_page->register();
		( new ConnectController( $connection ) )->register();
		( new BillingController( new BillingService( $client ) ) )->register();
		( new OnboardingController( $options ) )->register();
		( new ProductDataTab( $products ) )->register();
		( new ProductListColumn( $products, $options ) )->register();
		( new Notices( $options ) )->register();
	}

	/**
	 * Activation: queue the one-time redirect to the setup wizard.
	 *
	 * @return void
	 */
	public static function activate() {
		set_transient( OnboardingController::ACTIVATION_TRANSIENT, '1', 60 );
	}

	/**
	 * Shown instead of booting when WooCommerce is not active.
	 *
	 * @return void
	 */
	public static function render_missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'TryItOn needs WooCommerce. Please install and activate WooCommerce first.', 'tryiton-virtual-try-on' )
		);
	}
}
