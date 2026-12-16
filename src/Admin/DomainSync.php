<?php
/**
 * Keeps the site key's allowed hosts in step with the store URL.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Scheduler;
use TryItOn\WooCommerce\Services\ConnectionService;

defined( 'ABSPATH' ) || exit;

/**
 * When "home" or "siteurl" changes (Settings screen, WP-CLI, a migration plugin), re-registers the domain in the
 * background. The site key only works on registered hosts, so a missed change would hide the button.
 */
class DomainSync {

	const HOOK = 'tryiton_sync_domains';

	/**
	 * Connection service.
	 *
	 * @var ConnectionService
	 */
	private $connection;

	/**
	 * Scheduler.
	 *
	 * @var Scheduler
	 */
	private $scheduler;

	/**
	 * Constructor.
	 *
	 * @param ConnectionService $connection Connection service.
	 * @param Scheduler         $scheduler  Scheduler.
	 */
	public function __construct( ConnectionService $connection, Scheduler $scheduler ) {
		$this->connection = $connection;
		$this->scheduler  = $scheduler;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'update_option_home', array( $this, 'queue' ) );
		add_action( 'update_option_siteurl', array( $this, 'queue' ) );
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	/**
	 * Queues a sync. Runs in the background so a slow API never blocks saving the General settings.
	 *
	 * @return void
	 */
	public function queue() {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			$this->scheduler->enqueue_async( self::HOOK, array() );
		}
	}

	/**
	 * Background job: tells TryItOn about the new address.
	 *
	 * @return void
	 * @throws BackendException When the backend refuses, so Action Scheduler marks the job failed and logs it.
	 */
	public function run() {
		$this->connection->sync_domains();
	}
}
