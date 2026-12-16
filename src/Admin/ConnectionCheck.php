<?php
/**
 * Daily check that the store is still connected.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Infra\Scheduler;
use TryItOn\WooCommerce\Services\AccountService;

defined( 'ABSPATH' ) || exit;

/**
 * A merchant can remove the store on tryiton.now. The plugin otherwise only finds out when someone opens a TryItOn
 * admin page, and until then shoppers see a button that fails. A daily background request closes that gap.
 */
class ConnectionCheck {

	const HOOK = 'tryiton_check_connection';

	/**
	 * Seconds between checks.
	 */
	const INTERVAL = DAY_IN_SECONDS;

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Account service.
	 *
	 * @var AccountService
	 */
	private $account;

	/**
	 * Scheduler.
	 *
	 * @var Scheduler
	 */
	private $scheduler;

	/**
	 * Constructor.
	 *
	 * @param Options        $options   Options.
	 * @param AccountService $account   Account service.
	 * @param Scheduler      $scheduler Scheduler.
	 */
	public function __construct( Options $options, AccountService $account, Scheduler $scheduler ) {
		$this->options   = $options;
		$this->account   = $account;
		$this->scheduler = $scheduler;
	}

	/**
	 * Hooks registration.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'action_scheduler_init', array( $this, 'schedule' ) );
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	/**
	 * Makes sure the daily job exists once a store is connected.
	 *
	 * @return void
	 */
	public function schedule() {
		if ( $this->options->is_connected() ) {
			$this->scheduler->ensure_recurring( self::HOOK, self::INTERVAL );
		}
	}

	/**
	 * Background job.
	 *
	 * @return void
	 */
	public function run() {
		$this->account->verify_connection();
	}
}
