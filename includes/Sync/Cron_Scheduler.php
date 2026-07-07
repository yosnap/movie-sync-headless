<?php
/**
 * WP-Cron schedule/unschedule + the recurring sync hook. WP-Cron is not
 * reliable on low-traffic sites (research-01 §3) — document DISABLE_WP_CRON
 * + a real server cron hitting wp-cron.php as the production-grade fallback.
 * Each fire processes a time-budgeted slice and resumes from a saved cursor
 * on the next fire rather than trying to finish the whole catalog at once.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Sync;

use MovieSyncHeadless\Admin\Settings;

defined( 'ABSPATH' ) || exit;

class Cron_Scheduler {

	public const HOOK          = 'msh_cron_sync';
	private const CURSOR_KEY   = 'msh_cron_cursor';
	private const TIME_BUDGET_S = 15;

	public function register(): void {
		add_filter( 'cron_schedules', array( $this, 'register_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
		add_action( self::HOOK, array( $this, 'run_scheduled' ) );
		add_action( 'update_option_' . Settings::OPTION_KEY, array( __CLASS__, 'schedule_from_settings' ) );
	}

	public function register_schedules( array $schedules ): array {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => WEEK_IN_SECONDS,
				'display'  => __( 'Semanalmente', 'movie-sync-headless' ),
			);
		}

		return $schedules;
	}

	public static function schedule_from_settings(): void {
		self::unschedule();

		$frequency = Settings::get_cron_frequency();

		if ( 'off' === $frequency ) {
			return;
		}

		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, $frequency, self::HOOK );
		}
	}

	public static function unschedule(): void {
		$timestamp = wp_next_scheduled( self::HOOK );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK );
		}

		delete_option( self::CURSOR_KEY );
	}

	public function run_scheduled(): void {
		if ( ! Sync_Manager::acquire_lock() ) {
			Error_Log::log( 'Cron sync omitido: ya hay una sincronización en curso.' );

			return;
		}

		$start   = time();
		$source  = Settings::get_source_mode();
		$page    = (int) get_option( self::CURSOR_KEY, 1 );
		$manager = new Sync_Manager();

		do {
			Sync_Manager::touch_lock();
			$result = $manager->process_page( $source, $page );

			if ( ! empty( $result['error'] ) ) {
				Error_Log::log( 'Cron sync detenido por error: ' . $result['error'] );
				break;
			}

			$page = $result['complete'] ? 1 : $page + 1;
		} while ( ! $result['complete'] && ( time() - $start ) < self::TIME_BUDGET_S );

		update_option( self::CURSOR_KEY, $page, false );
		Sync_Manager::release_lock();
	}
}
