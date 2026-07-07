<?php
/**
 * Ring-buffer of recent sync errors, surfaced in the admin Sync page.
 * Validated decision: error visibility is mandatory, not optional — a
 * batch that dies mid-run must be diagnosable without server error_log.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Sync;

defined( 'ABSPATH' ) || exit;

class Error_Log {

	private const OPTION_KEY = 'msh_sync_errors';
	private const MAX_ENTRIES = 50;

	public static function log( string $message ): void {
		error_log( '[movie-sync-headless] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

		$entries   = get_option( self::OPTION_KEY, array() );
		$entries[] = array(
			'time'    => current_time( 'mysql' ),
			'message' => $message,
		);

		if ( count( $entries ) > self::MAX_ENTRIES ) {
			$entries = array_slice( $entries, -self::MAX_ENTRIES );
		}

		update_option( self::OPTION_KEY, $entries, false );
	}

	public static function get_recent( int $limit = 20 ): array {
		$entries = get_option( self::OPTION_KEY, array() );

		return array_slice( array_reverse( $entries ), 0, $limit );
	}

	public static function clear(): void {
		delete_option( self::OPTION_KEY );
	}
}
