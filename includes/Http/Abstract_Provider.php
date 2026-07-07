<?php
/**
 * Shared HTTP request plumbing for any Provider_Interface implementation:
 * wp_remote_get wrapper, 429 backoff, and WP_Error normalization. Stateless
 * per request — only the /configuration transient persists.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Http;

defined( 'ABSPATH' ) || exit;

abstract class Abstract_Provider implements Provider_Interface {

	private const MAX_RETRIES  = 3;
	private const BASE_DELAY_S = 1;
	private const TIMEOUT_S    = 15;

	/**
	 * @param string $url
	 * @param array  $headers
	 * @return array|\WP_Error Decoded JSON body as associative array.
	 */
	protected function request( string $url, array $headers = array() ) {
		if ( 'Bearer ' === ( $headers['Authorization'] ?? '' ) ) {
			return new \WP_Error(
				'msh_missing_token',
				__( 'No hay token de TMDb guardado (o no se pudo desencriptar). Guardá el token en Ajustes antes de sincronizar.', 'movie-sync-headless' )
			);
		}

		$attempt = 0;

		do {
			$response = wp_remote_get(
				$url,
				array(
					'timeout' => self::TIMEOUT_S,
					'headers' => $headers,
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = wp_remote_retrieve_response_code( $response );

			if ( 429 === (int) $code && $attempt < self::MAX_RETRIES ) {
				++$attempt;
				sleep( self::BASE_DELAY_S * ( 2 ** $attempt ) );
				continue;
			}

			if ( $code < 200 || $code >= 300 ) {
				$body_message = '';
				$decoded_body = json_decode( wp_remote_retrieve_body( $response ), true );

				if ( is_array( $decoded_body ) && ! empty( $decoded_body['status_message'] ) ) {
					$body_message = ' ' . sanitize_text_field( $decoded_body['status_message'] );
				}

				return new \WP_Error(
					'msh_http_error',
					sprintf(
						/* translators: 1: HTTP status code, 2: provider error detail (may be empty). */
						__( 'La API del proveedor respondió con el código %1$d.%2$s', 'movie-sync-headless' ),
						$code,
						$body_message
					),
					array( 'status' => $code )
				);
			}

			$body    = wp_remote_retrieve_body( $response );
			$decoded = json_decode( $body, true );

			if ( JSON_ERROR_NONE !== json_last_error() ) {
				return new \WP_Error( 'msh_invalid_json', __( 'Respuesta del proveedor no es JSON válido.', 'movie-sync-headless' ) );
			}

			return $decoded;
		} while ( $attempt <= self::MAX_RETRIES );

		return new \WP_Error( 'msh_rate_limited', __( 'Límite de tasa del proveedor excedido tras varios reintentos.', 'movie-sync-headless' ) );
	}
}
