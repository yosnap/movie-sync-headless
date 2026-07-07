<?php
/**
 * Raw TMDb movie response → WP post fields + Movie_Meta-keyed meta array.
 * Reused by Sync_Manager (F3) and, for shared field shaping, Rest\Movie_Transformer (F5).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Sync;

use MovieSyncHeadless\Meta\Movie_Meta;

defined( 'ABSPATH' ) || exit;

class Movie_Mapper {

	/**
	 * @param array      $raw        Raw TMDb movie object.
	 * @param string     $source     Provider source name (e.g. 'tmdb').
	 * @param array|null $credits    Optional raw TMDb credits object.
	 * @param array      $genre_map  id => name, required to resolve genre_ids
	 *                                (list endpoints only return ids, not names).
	 * @return array{post: array, meta: array, genres: string[]}
	 */
	public function map( array $raw, string $source, ?array $credits = null, array $genre_map = array() ): array {
		$director = '';
		$cast     = array();

		if ( is_array( $credits ) ) {
			foreach ( (array) ( $credits['crew'] ?? array() ) as $crew_member ) {
				if ( 'Director' === ( $crew_member['job'] ?? '' ) ) {
					$director = (string) ( $crew_member['name'] ?? '' );
					break;
				}
			}

			$cast = array_map(
				static fn( $member ) => array(
					'name'      => (string) ( $member['name'] ?? '' ),
					'character' => (string) ( $member['character'] ?? '' ),
				),
				array_slice( (array) ( $credits['cast'] ?? array() ), 0, 20 )
			);
		}

		return array(
			'post'   => array(
				'post_title'   => sanitize_text_field( (string) ( $raw['title'] ?? '' ) ),
				'post_content' => sanitize_textarea_field( (string) ( $raw['overview'] ?? '' ) ),
				'post_date'    => ! empty( $raw['release_date'] ) ? sanitize_text_field( $raw['release_date'] ) . ' 00:00:00' : current_time( 'mysql' ),
				'post_type'    => 'msh_movie',
				'post_status'  => 'publish',
			),
			'meta'   => array(
				Movie_Meta::META_EXTERNAL_ID => sanitize_text_field( (string) ( $raw['id'] ?? '' ) ),
				Movie_Meta::META_SOURCE      => sanitize_key( $source ),
				Movie_Meta::META_DIRECTOR    => sanitize_text_field( $director ),
				Movie_Meta::META_CAST        => wp_json_encode( $cast ),
				Movie_Meta::META_RATING      => floatval( $raw['vote_average'] ?? 0 ),
				Movie_Meta::META_RUNTIME     => absint( $raw['runtime'] ?? 0 ),
				Movie_Meta::META_POSTER      => sanitize_text_field( (string) ( $raw['poster_path'] ?? '' ) ),
				Movie_Meta::META_BACKDROP    => sanitize_text_field( (string) ( $raw['backdrop_path'] ?? '' ) ),
			),
			'genres' => $this->resolve_genres( $raw, $genre_map ),
		);
	}

	/**
	 * @param array          $raw       Raw TMDb movie object.
	 * @param array<int,string> $genre_map id => name.
	 * @return string[]
	 */
	private function resolve_genres( array $raw, array $genre_map ): array {
		if ( ! empty( $raw['genres'] ) ) {
			return array_values(
				array_filter(
					array_map(
						static fn( $genre ) => sanitize_text_field( (string) ( $genre['name'] ?? '' ) ),
						(array) $raw['genres']
					)
				)
			);
		}

		return array_values(
			array_filter(
				array_map(
					static fn( $id ) => sanitize_text_field( $genre_map[ (int) $id ] ?? '' ),
					(array) ( $raw['genre_ids'] ?? array() )
				)
			)
		);
	}
}
