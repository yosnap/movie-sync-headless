<?php
/**
 * Flat, whitelisted payload shaping for a msh_movie post. Never dumps raw
 * get_post_meta() — every field is explicit (avoids leaking internal meta).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Rest;

use MovieSyncHeadless\Http\Provider_Factory;
use MovieSyncHeadless\Meta\Movie_Meta;
use MovieSyncHeadless\Taxonomies\Genre_Taxonomy;

defined( 'ABSPATH' ) || exit;

class Movie_Transformer {

	public function to_array( \WP_Post $post, bool $embed_reviews = false ): array {
		$genres = wp_get_post_terms( $post->ID, Genre_Taxonomy::TAXONOMY, array( 'fields' => 'names' ) );
		$cast   = json_decode( (string) get_post_meta( $post->ID, Movie_Meta::META_CAST, true ), true );

		$payload = array(
			'id'           => $post->ID,
			'external_id'  => get_post_meta( $post->ID, Movie_Meta::META_EXTERNAL_ID, true ),
			'title'        => get_the_title( $post ),
			'overview'     => esc_html( $post->post_content ),
			'release_date' => get_the_date( 'Y-m-d', $post ),
			'rating'       => (float) get_post_meta( $post->ID, Movie_Meta::META_RATING, true ),
			'runtime'      => (int) get_post_meta( $post->ID, Movie_Meta::META_RUNTIME, true ),
			'director'     => esc_html( (string) get_post_meta( $post->ID, Movie_Meta::META_DIRECTOR, true ) ),
			'cast'         => is_array( $cast ) ? $cast : array(),
			'genres'       => is_array( $genres ) ? $genres : array(),
			'poster_url'   => $this->image_url( (string) get_post_meta( $post->ID, Movie_Meta::META_POSTER, true ), 'poster' ),
			'backdrop_url' => $this->image_url( (string) get_post_meta( $post->ID, Movie_Meta::META_BACKDROP, true ), 'backdrop' ),
		);

		if ( $embed_reviews ) {
			$reviews = get_children(
				array(
					'post_parent' => $post->ID,
					'post_type'   => 'msh_review',
					'post_status' => 'publish',
					'numberposts' => -1,
				)
			);

			$transformer         = new Review_Transformer();
			$payload['reviews'] = array_values( array_map( array( $transformer, 'to_array' ), $reviews ) );
		}

		return $payload;
	}

	private function image_url( string $path, string $kind ): string {
		if ( '' === $path ) {
			return '';
		}

		$config = Provider_Factory::make()->get_image_config();
		$base   = is_wp_error( $config ) ? 'https://image.tmdb.org/t/p/' : (string) ( $config['images']['secure_base_url'] ?? 'https://image.tmdb.org/t/p/' );
		$sizes  = is_wp_error( $config ) ? array() : (array) ( $config['images'][ 'poster' === $kind ? 'poster_sizes' : 'backdrop_sizes' ] ?? array() );
		$size   = 'poster' === $kind
			? ( in_array( 'w500', $sizes, true ) ? 'w500' : (string) ( $sizes[0] ?? 'w500' ) )
			: ( in_array( 'w1280', $sizes, true ) ? 'w1280' : (string) ( $sizes[0] ?? 'w1280' ) );

		return esc_url_raw( $base . $size . $path );
	}
}
