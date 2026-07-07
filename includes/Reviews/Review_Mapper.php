<?php
/**
 * Raw TMDb review response → WP post fields + Movie_Meta-keyed meta array.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Reviews;

use MovieSyncHeadless\Meta\Movie_Meta;

defined( 'ABSPATH' ) || exit;

class Review_Mapper {

	public function map( array $raw, int $movie_post_id, string $source ): array {
		return array(
			'post' => array(
				'post_title'   => sanitize_text_field( (string) ( $raw['author'] ?? '' ) ),
				'post_content' => wp_kses_post( (string) ( $raw['content'] ?? '' ) ),
				'post_date'    => ! empty( $raw['created_at'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $raw['created_at'] ) ) : current_time( 'mysql' ),
				'post_type'    => 'msh_review',
				'post_status'  => 'publish',
				'post_parent'  => $movie_post_id,
			),
			'meta' => array(
				Movie_Meta::REVIEW_META_EXTERNAL_ID => sanitize_text_field( (string) ( $raw['id'] ?? '' ) ),
				Movie_Meta::REVIEW_META_SOURCE      => sanitize_key( $source ),
				Movie_Meta::REVIEW_META_AUTHOR      => sanitize_text_field( (string) ( $raw['author'] ?? '' ) ),
				Movie_Meta::REVIEW_META_RATING      => floatval( $raw['author_details']['rating'] ?? 0 ),
				Movie_Meta::REVIEW_META_MOVIE_ID    => $movie_post_id,
			),
		);
	}
}
