<?php
/**
 * Short-TTL response cache for the public REST endpoints (validated
 * decision: mitigate scraping/load on an unauthenticated endpoint without
 * requiring auth). Keyed by a generation counter bumped on every sync
 * batch, so stale entries fall off without needing per-key invalidation.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Rest;

defined( 'ABSPATH' ) || exit;

class Rest_Cache {

	private const GENERATION_OPTION = 'msh_rest_cache_generation';
	public const TTL                = 180; // 3 minutes; within the validated 60-300s range.

	public static function key( string $route, array $params ): string {
		return 'msh_rest_' . md5( $route . '|' . wp_json_encode( $params ) . '|' . self::get_generation() );
	}

	public static function get( string $key ) {
		return get_transient( $key );
	}

	public static function set( string $key, $value ): void {
		set_transient( $key, $value, self::TTL );
	}

	public static function bump_generation(): void {
		update_option( self::GENERATION_OPTION, self::get_generation() + 1, false );
	}

	private static function get_generation(): int {
		return (int) get_option( self::GENERATION_OPTION, 1 );
	}
}
