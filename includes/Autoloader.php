<?php
/**
 * PSR-4-style autoloader for the MovieSyncHeadless namespace. No Composer.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless;

defined( 'ABSPATH' ) || exit;

class Autoloader {

	private const NAMESPACE_PREFIX = __NAMESPACE__ . '\\';
	private const BASE_DIR         = __DIR__;

	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	public static function autoload( string $class ): void {
		if ( 0 !== strpos( $class, self::NAMESPACE_PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::NAMESPACE_PREFIX ) );
		$relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative );
		$path     = self::BASE_DIR . DIRECTORY_SEPARATOR . $relative . '.php';

		$real_base = realpath( self::BASE_DIR );
		$real_path = realpath( $path );

		if ( false === $real_path || 0 !== strpos( $real_path, $real_base ) ) {
			return;
		}

		require $real_path;
	}
}
