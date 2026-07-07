<?php
/**
 * Typed getters over the msh_settings option (DRY source of truth for
 * config reads) plus the token obfuscation helpers. Validated decision:
 * token stored with autoload=no and lightly obfuscated via wp_salt('auth')
 * — not strong encryption, but avoids plaintext exposure in DB dumps.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Admin;

defined( 'ABSPATH' ) || exit;

class Settings {

	public const OPTION_KEY = 'msh_settings';
	private const CIPHER    = 'aes-256-cbc';

	public static function get_option( string $key, $default = '' ) {
		$settings = get_option( self::OPTION_KEY, array() );

		return $settings[ $key ] ?? $default;
	}

	public static function get_token(): string {
		$encrypted = self::get_option( 'token_encrypted', '' );

		return '' === $encrypted ? '' : self::decrypt( $encrypted );
	}

	/**
	 * Masked, safe-to-display summary of the currently stored token —
	 * confirms a save actually persisted and decrypt() actually works,
	 * without ever exposing the secret itself (only its length + edges).
	 */
	public static function get_token_status(): array {
		$has_encrypted_value = '' !== self::get_option( 'token_encrypted', '' );
		$token                = self::get_token();

		if ( '' === $token ) {
			return array(
				'saved'          => false,
				'decrypt_failed' => $has_encrypted_value, // encrypted value exists but decrypted to empty.
				'preview'        => '',
			);
		}

		$length  = strlen( $token );
		$preview = $length > 10
			? substr( $token, 0, 6 ) . '…' . substr( $token, -4 ) . " ({$length} caracteres)"
			: str_repeat( '•', $length ) . " ({$length} caracteres)";

		return array(
			'saved'          => true,
			'decrypt_failed' => false,
			'preview'        => $preview,
		);
	}

	public static function get_source_mode(): string {
		$mode = self::get_option( 'source_mode', 'popular' );

		return in_array( $mode, array( 'popular', 'top_rated', 'search_ids' ), true ) ? $mode : 'popular';
	}

	/**
	 * @return int[] TMDb movie ids configured for the "search_ids" source mode.
	 */
	public static function get_search_ids(): array {
		$raw = (string) self::get_option( 'search_ids', '' );
		$ids = array_map( 'absint', array_filter( array_map( 'trim', explode( ',', $raw ) ) ) );

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	public static function get_language(): string {
		return (string) self::get_option( 'language', 'es-ES' );
	}

	public static function get_region(): string {
		return (string) self::get_option( 'region', '' );
	}

	public static function sideload_enabled(): bool {
		return (bool) self::get_option( 'sideload_images', false );
	}

	public static function include_credits_in_batch(): bool {
		return (bool) self::get_option( 'include_credits', false );
	}

	public static function purge_on_uninstall(): bool {
		return (bool) self::get_option( 'purge_on_uninstall', false );
	}

	public static function get_cron_frequency(): string {
		$frequency = self::get_option( 'cron_frequency', 'off' );

		return in_array( $frequency, array( 'off', 'daily', 'weekly' ), true ) ? $frequency : 'off';
	}

	/**
	 * Persist a new plaintext token as an obfuscated string. Empty input
	 * means "keep the existing token" (the admin field is never re-filled
	 * with the real value), so callers must skip this when blank.
	 */
	public static function encrypt( string $plaintext ): string {
		$iv        = openssl_random_pseudo_bytes( openssl_cipher_iv_length( self::CIPHER ) );
		$ciphertext = openssl_encrypt( $plaintext, self::CIPHER, self::derive_key(), OPENSSL_RAW_DATA, $iv );

		return base64_encode( $iv . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	private static function decrypt( string $encoded ): string {
		$raw = base64_decode( $encoded, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $raw ) {
			return '';
		}

		$iv_length = openssl_cipher_iv_length( self::CIPHER );
		$iv        = substr( $raw, 0, $iv_length );
		$ciphertext = substr( $raw, $iv_length );

		$plaintext = openssl_decrypt( $ciphertext, self::CIPHER, self::derive_key(), OPENSSL_RAW_DATA, $iv );

		return false === $plaintext ? '' : $plaintext;
	}

	private static function derive_key(): string {
		return hash( 'sha256', wp_salt( 'auth' ), true );
	}
}
