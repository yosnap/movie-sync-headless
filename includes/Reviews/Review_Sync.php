<?php
/**
 * Orchestrates review sync: one AJAX batch step = all review pages for one
 * movie (separate batch step from the movie sync — isolates rate-limit
 * usage and allows re-syncing only reviews, per Phase 04 design choice).
 * Reuses the same {page,total_pages,imported,updated,complete} progress
 * shape as Sync_Manager so the admin JS loop is shared — here "page" is
 * the movie index (1-based), "total_pages" is the total movie count.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Reviews;

use MovieSyncHeadless\Http\Provider_Factory;
use MovieSyncHeadless\Meta\Movie_Meta;
use MovieSyncHeadless\PostTypes\Movie_CPT;
use MovieSyncHeadless\PostTypes\Review_CPT;
use MovieSyncHeadless\Sync\Duplicate_Guard;
use MovieSyncHeadless\Sync\Error_Log;
use MovieSyncHeadless\Rest\Rest_Cache;

defined( 'ABSPATH' ) || exit;

class Review_Sync {

	private const SLEEP_BETWEEN_US = 150000;

	private Review_Mapper $mapper;

	public function __construct() {
		$this->mapper = new Review_Mapper();
	}

	/**
	 * @return array{page:int,total_pages:int,imported:int,updated:int,complete:bool}
	 */
	public function process_movie_at_index( int $movie_index ) {
		$movie_index = max( 1, $movie_index );
		$movies      = $this->get_synced_movies();
		$total       = count( $movies );

		if ( 0 === $total ) {
			return array(
				'page'        => 1,
				'total_pages' => 1,
				'imported'    => 0,
				'updated'     => 0,
				'complete'    => true,
			);
		}

		$counts = array(
			'imported' => 0,
			'updated'  => 0,
		);

		$movie = $movies[ $movie_index - 1 ] ?? null;

		if ( $movie ) {
			$this->sync_reviews_for_movie( $movie['post_id'], $movie['external_id'], $counts );
		}

		if ( class_exists( Rest_Cache::class ) ) {
			Rest_Cache::bump_generation();
		}

		return array(
			'page'        => $movie_index,
			'total_pages' => $total,
			'imported'    => $counts['imported'],
			'updated'     => $counts['updated'],
			'complete'    => $movie_index >= $total,
		);
	}

	private function sync_reviews_for_movie( int $movie_post_id, string $external_id, array &$counts ): void {
		$provider = Provider_Factory::make();
		$page     = 1;
		$total_pages = 1;

		do {
			$response = $provider->get_movie_reviews( $external_id, $page );

			if ( is_wp_error( $response ) ) {
				Error_Log::log( sprintf( 'Fallo al obtener reseñas de película #%d: %s', $movie_post_id, $response->get_error_message() ) );

				return;
			}

			$total_pages = max( 1, (int) ( $response['total_pages'] ?? 1 ) );

			foreach ( (array) ( $response['results'] ?? array() ) as $raw ) {
				$this->upsert_review( $raw, $movie_post_id, $provider->get_source_name(), $counts );
				usleep( self::SLEEP_BETWEEN_US );
			}

			++$page;
		} while ( $page <= $total_pages );
	}

	private function upsert_review( array $raw, int $movie_post_id, string $source, array &$counts ): void {
		if ( empty( $raw['id'] ) ) {
			return;
		}

		$mapped      = $this->mapper->map( $raw, $movie_post_id, $source );
		$external_id = $mapped['meta'][ Movie_Meta::REVIEW_META_EXTERNAL_ID ];

		$existing_id = Duplicate_Guard::find( Review_CPT::POST_TYPE, $external_id, $source );

		if ( $existing_id ) {
			wp_update_post( array_merge( array( 'ID' => $existing_id ), $mapped['post'] ) );
			$post_id = $existing_id;
			++$counts['updated'];
		} else {
			$post_id = wp_insert_post( $mapped['post'], true );

			if ( is_wp_error( $post_id ) ) {
				Error_Log::log( 'No se pudo insertar reseña: ' . $post_id->get_error_message() );

				return;
			}

			++$counts['imported'];
		}

		foreach ( $mapped['meta'] as $key => $value ) {
			update_post_meta( $post_id, $key, $value );
		}
	}

	/**
	 * @return array<int,array{post_id:int,external_id:string}>
	 */
	private function get_synced_movies(): array {
		$query = new \WP_Query(
			array(
				'post_type'              => Movie_CPT::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => Movie_Meta::META_EXTERNAL_ID,
						'compare' => 'EXISTS',
					),
				),
			)
		);

		return array_map(
			static fn( $post_id ) => array(
				'post_id'     => (int) $post_id,
				'external_id' => (string) get_post_meta( $post_id, Movie_Meta::META_EXTERNAL_ID, true ),
			),
			$query->posts
		);
	}
}
