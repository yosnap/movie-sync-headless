<?php
/**
 * TMDb v3 implementation of Provider_Interface. Auth via Bearer token
 * (research-02 §1). The only class in the plugin allowed to know TMDb's
 * endpoint shapes — everything else goes through Provider_Interface.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Http;

use MovieSyncHeadless\Admin\Settings;

defined( 'ABSPATH' ) || exit;

class TMDb_Provider extends Abstract_Provider {

	private const BASE_URL           = 'https://api.themoviedb.org/3';
	private const IMAGE_CONFIG_CACHE = 'msh_tmdb_image_config';
	private const IMAGE_CONFIG_TTL   = WEEK_IN_SECONDS;
	private const FALLBACK_IMAGE_URL = 'https://image.tmdb.org/t/p/';
	private const GENRE_MAP_CACHE    = 'msh_tmdb_genre_map';
	private const GENRE_MAP_TTL      = WEEK_IN_SECONDS;

	private ?string $token_override = null;

	/**
	 * Lets "Verificar conexión" test the token currently typed in the
	 * Settings field, not the one already saved — the saved token can be
	 * empty/stale if the user hasn't clicked "Guardar cambios" yet, which
	 * always fails with a 401 that has nothing to do with the token itself.
	 */
	public function set_token_override( string $token ): void {
		$this->token_override = $token;
	}

	public function get_source_name(): string {
		return 'tmdb';
	}

	public function get_movies_page( string $source, int $page ) {
		$endpoint = 'top_rated' === $source ? 'top_rated' : 'popular';

		return $this->request(
			$this->build_url(
				"/movie/{$endpoint}",
				array(
					'page'     => max( 1, $page ),
					'language' => Settings::get_language(),
					'region'   => Settings::get_region(),
				)
			),
			$this->auth_headers()
		);
	}

	public function get_movie( $id ) {
		return $this->request(
			$this->build_url( '/movie/' . rawurlencode( (string) $id ), array( 'language' => Settings::get_language() ) ),
			$this->auth_headers()
		);
	}

	public function get_movie_credits( $id ) {
		return $this->request(
			$this->build_url( '/movie/' . rawurlencode( (string) $id ) . '/credits' ),
			$this->auth_headers()
		);
	}

	public function get_movie_reviews( $id, int $page ) {
		return $this->request(
			$this->build_url(
				'/movie/' . rawurlencode( (string) $id ) . '/reviews',
				array( 'page' => max( 1, $page ) )
			),
			$this->auth_headers()
		);
	}

	public function get_image_config() {
		$cached = get_transient( self::IMAGE_CONFIG_CACHE );

		if ( false !== $cached ) {
			return $cached;
		}

		$response = $this->request( $this->build_url( '/configuration' ), $this->auth_headers() );

		if ( is_wp_error( $response ) || empty( $response['images'] ) ) {
			return array(
				'images' => array(
					'secure_base_url'  => self::FALLBACK_IMAGE_URL,
					'poster_sizes'     => array( 'w500' ),
					'backdrop_sizes'   => array( 'w1280' ),
				),
			);
		}

		set_transient( self::IMAGE_CONFIG_CACHE, $response, self::IMAGE_CONFIG_TTL );

		return $response;
	}

	public function get_genre_map() {
		$cached = get_transient( self::GENRE_MAP_CACHE );

		if ( false !== $cached ) {
			return $cached;
		}

		$response = $this->request(
			$this->build_url( '/genre/movie/list', array( 'language' => Settings::get_language() ) ),
			$this->auth_headers()
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$map = array();

		foreach ( (array) ( $response['genres'] ?? array() ) as $genre ) {
			if ( isset( $genre['id'], $genre['name'] ) ) {
				$map[ (int) $genre['id'] ] = (string) $genre['name'];
			}
		}

		set_transient( self::GENRE_MAP_CACHE, $map, self::GENRE_MAP_TTL );

		return $map;
	}

	public function test_connection() {
		$response = $this->request( $this->build_url( '/configuration' ), $this->auth_headers() );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return true;
	}

	private function auth_headers(): array {
		return array(
			'Authorization' => 'Bearer ' . ( $this->token_override ?? Settings::get_token() ),
			'Accept'        => 'application/json',
		);
	}

	private function build_url( string $path, array $query = array() ): string {
		$query = array_filter( $query, static fn( $value ) => '' !== $value && null !== $value );

		return self::BASE_URL . $path . ( $query ? '?' . http_build_query( $query ) : '' );
	}
}
