<?php
/**
 * Activation / deactivation hooks.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless;

use MovieSyncHeadless\Sync\Cron_Scheduler;

defined( 'ABSPATH' ) || exit;

class Activator {

	public static function activate(): void {
		if ( class_exists( Cron_Scheduler::class ) ) {
			Cron_Scheduler::schedule_from_settings();
		}

		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		if ( class_exists( Cron_Scheduler::class ) ) {
			Cron_Scheduler::unschedule();
		}

		flush_rewrite_rules();
	}
}
