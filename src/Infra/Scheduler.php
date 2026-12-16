<?php
/**
 * Background jobs.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Infra;

defined( 'ABSPATH' ) || exit;

/**
 * Adapter over Action Scheduler, which ships with WooCommerce. All jobs share the "tryiton" group so uninstall can
 * remove them in one call.
 */
class Scheduler {

	const GROUP = 'tryiton';

	/**
	 * Runs a hook as soon as possible in the background.
	 *
	 * @param string            $hook Action hook.
	 * @param array<int, mixed> $args Arguments.
	 * @return void
	 */
	public function enqueue_async( $hook, array $args ) {
		as_enqueue_async_action( $hook, $args, self::GROUP );
	}

	/**
	 * Runs a hook once at a later time.
	 *
	 * @param int               $timestamp Unix time.
	 * @param string            $hook      Action hook.
	 * @param array<int, mixed> $args      Arguments.
	 * @return void
	 */
	public function schedule_single( $timestamp, $hook, array $args ) {
		as_schedule_single_action( $timestamp, $hook, $args, self::GROUP );
	}

	/**
	 * Runs a hook every $interval seconds. Safe to call on every request: it does nothing when the job already exists.
	 *
	 * @param string $hook     Action hook.
	 * @param int    $interval Seconds between runs.
	 * @return void
	 */
	public function ensure_recurring( $hook, $interval ) {
		if ( ! function_exists( 'as_schedule_recurring_action' ) || false !== as_next_scheduled_action( $hook, array(), self::GROUP ) ) {
			return;
		}
		as_schedule_recurring_action( time() + $interval, $interval, $hook, array(), self::GROUP );
	}

	/**
	 * Removes every pending job of the plugin.
	 *
	 * @return void
	 */
	public static function unschedule_all() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( '', array(), self::GROUP );
		}
	}
}
