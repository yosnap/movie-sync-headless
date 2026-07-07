<?php
/**
 * Orchestrates one sync batch: fetch page → map → dedup upsert → genres →
 * optional sideload. Supports both catalog source modes with equal
 * priority (validated decision): paginated popular/top_rated, and a
 * fixed list of TMDb ids ("search_ids"), chunked to the same page size
 * so the AJAX/cron progress protocol stays uniform.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Sync;

use MovieSyncHeadless\Admin\Settings;
use MovieSyncHeadless\Http\Provider_Factory;
use MovieSyncHeadless\Meta\Movie_Meta;
use MovieSyncHeadless\PostTypes\Movie_CPT;
use MovieSyncHeadless\Taxonomies\Genre_Taxonomy;
use MovieSyncHeadless\Rest\Rest_Cache;

defined( 'ABSPATH' ) || exit;

class Sync_Manager {

	private const IDS_CHUNK_SIZE   = 20;
	private const SLEEP_BETWEEN_US = 150000; // 150ms, matches TMDb rate-limit headroom (research-02 §5).
	public const LOCK_KEY          = 'msh_sync_lock';
	private const LOCK_TTL         = MINUTE_IN_SECONDS * 5;

	private Movie_Mapper $mapper;

	public function __construct() {
		$this->mapper = new Movie_Mapper();
	}

	/**
	 * @return array{page:int,total_pages:int,imported:int,updated:int,complete:bool}
	 */
	public function process_page( string $source_mode, int $page ) {
		$provider = Provider_Factory::make();
		$page     = max( 1, $page );

		if ( 'search_ids' === $source_mode ) {
			return $this->process_search_ids_page( $provider, $page );
		}

		return $this->process_catalog_page( $provider, $source_mode, $page );
	}

	private function process_catalog_page( $provider, string $source_mode, int $page ) {
		$response = $provider->get_movies_page( $source_mode, $page );

		if ( is_wp_error( $response ) ) {
			Error_Log::log( 'Fallo al obtener página de catálogo: ' . $response->get_error_message() );

			return array(
				'page'         => $page,
				'total_pages'  => $page,
				'imported'     => 0,
				'updated'      => 0,
				'complete'     => true,
				'error'        => $response->get_error_message(),
			);
		}

		$results     = (array) ( $response['results'] ?? array() );
		$total_pages = max( 1, (int) ( $response['total_pages'] ?? 1 ) );
		$genre_map   = $this->safe_genre_map( $provider );

		$counts = array(
			'imported' => 0,
			'updated'  => 0,
		);

		foreach ( $results as $raw ) {
			$this->upsert_movie( $provider, $raw, $genre_map, $counts );
			usleep( self::SLEEP_BETWEEN_US );
		}

		$this->invalidate_rest_cache();

		return array(
			'page'        => $page,
			'total_pages' => $total_pages,
			'imported'    => $counts['imported'],
			'updated'     => $counts['updated'],
			'complete'    => $page >= $total_pages,
		);
	}

	private function process_search_ids_page( $provider, int $page ) {
		$ids         = Settings::get_search_ids();
		$total_pages = max( 1, (int) ceil( count( $ids ) / self::IDS_CHUNK_SIZE ) );
		$chunk       = array_slice( $ids, ( $page - 1 ) * self::IDS_CHUNK_SIZE, self::IDS_CHUNK_SIZE );
		$genre_map   = $this->safe_genre_map( $provider );

		$counts = array(
			'imported' => 0,
			'updated'  => 0,
		);

		foreach ( $chunk as $id ) {
			$raw = $provider->get_movie( $id );

			if ( is_wp_error( $raw ) ) {
				Error_Log::log( sprintf( 'Fallo al obtener película TMDb #%s: %s', $id, $raw->get_error_message() ) );
				usleep( self::SLEEP_BETWEEN_US );
				continue;
			}

			$this->upsert_movie( $provider, $raw, $genre_map, $counts );
			usleep( self::SLEEP_BETWEEN_US );
		}

		$this->invalidate_rest_cache();

		return array(
			'page'        => $page,
			'total_pages' => $total_pages,
			'imported'    => $counts['imported'],
			'updated'     => $counts['updated'],
			'complete'    => $page >= $total_pages,
		);
	}

	private function invalidate_rest_cache(): void {
		if ( class_exists( Rest_Cache::class ) ) {
			Rest_Cache::bump_generation();
		}
	}

	private function upsert_movie( $provider, array $raw, array $genre_map, array &$counts ): void {
		if ( empty( $raw['id'] ) ) {
			return;
		}

		$credits = null;

		if ( Settings::include_credits_in_batch() ) {
			$credits_response = $provider->get_movie_credits( $raw['id'] );
			$credits           = is_wp_error( $credits_response ) ? null : $credits_response;
			usleep( self::SLEEP_BETWEEN_US );
		}

		$mapped      = $this->mapper->map( $raw, $provider->get_source_name(), $credits, $genre_map );
		$external_id = $mapped['meta'][ Movie_Meta::META_EXTERNAL_ID ];
		$source      = $mapped['meta'][ Movie_Meta::META_SOURCE ];

		$existing_id = Duplicate_Guard::find( Movie_CPT::POST_TYPE, $external_id, $source );

		if ( $existing_id ) {
			wp_update_post( array_merge( array( 'ID' => $existing_id ), $mapped['post'] ) );
			$post_id = $existing_id;
			++$counts['updated'];
		} else {
			$post_id = wp_insert_post( $mapped['post'], true );

			if ( is_wp_error( $post_id ) ) {
				Error_Log::log( sprintf( 'No se pudo insertar película TMDb #%s: %s', $external_id, $post_id->get_error_message() ) );

				return;
			}

			++$counts['imported'];
		}

		foreach ( $mapped['meta'] as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}

		if ( $mapped['genres'] ) {
			wp_set_object_terms( $post_id, $mapped['genres'], Genre_Taxonomy::TAXONOMY );
		}

		if ( Settings::sideload_enabled() && ! has_post_thumbnail( $post_id ) ) {
			$image_url = $this->build_image_url( $provider, $mapped['meta'][ Movie_Meta::META_POSTER ] );

			if ( $image_url ) {
				( new Image_Sideloader() )->attach( $post_id, $image_url );
			}
		}
	}

	private function build_image_url( $provider, string $poster_path ): string {
		if ( '' === $poster_path ) {
			return '';
		}

		$config     = $provider->get_image_config();
		$base       = is_wp_error( $config ) ? 'https://image.tmdb.org/t/p/' : (string) ( $config['images']['secure_base_url'] ?? 'https://image.tmdb.org/t/p/' );
		$sizes      = is_wp_error( $config ) ? array( 'w500' ) : (array) ( $config['images']['poster_sizes'] ?? array( 'w500' ) );
		$size       = in_array( 'w500', $sizes, true ) ? 'w500' : (string) ( $sizes[0] ?? 'w500' );

		return $base . $size . $poster_path;
	}

	private function safe_genre_map( $provider ): array {
		$map = $provider->get_genre_map();

		return is_wp_error( $map ) ? array() : $map;
	}

	/**
	 * Atomic mutex via add_option(): wp_options.option_name has a UNIQUE
	 * index, so a genuine concurrent add_option() collision fails at the
	 * DB layer for one of the two callers — unlike a transient's separate
	 * get+set, which is a real TOCTOU race under concurrent requests.
	 */
	public static function acquire_lock(): bool {
		$existing = get_option( self::LOCK_KEY, false );

		if ( false !== $existing && ( time() - (int) $existing ) > self::LOCK_TTL ) {
			delete_option( self::LOCK_KEY );
			$existing = false;
		}

		if ( false !== $existing ) {
			return false;
		}

		return (bool) add_option( self::LOCK_KEY, time(), '', 'no' );
	}

	public static function touch_lock(): void {
		update_option( self::LOCK_KEY, time(), false );
	}

	public static function release_lock(): void {
		delete_option( self::LOCK_KEY );
	}
}
