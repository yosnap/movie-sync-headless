<?php
/**
 * Flat, whitelisted payload shaping for a msh_review post.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Rest;

use MovieSyncHeadless\Meta\Movie_Meta;

defined( 'ABSPATH' ) || exit;

class Review_Transformer {

	public function to_array( \WP_Post $post ): array {
		return array(
			'id'       => $post->ID,
			// Plain-text JSON field: sanitized on ingestion (Review_Mapper), passed through as-is.
			'author'   => (string) get_post_meta( $post->ID, Movie_Meta::REVIEW_META_AUTHOR, true ),
			// content intentionally allows the wp_kses_post-filtered HTML stored on ingestion
			// (reviews may legitimately contain basic markup); consumers render it as HTML.
			'content'  => $post->post_content,
			'rating'   => (float) get_post_meta( $post->ID, Movie_Meta::REVIEW_META_RATING, true ),
			'movie_id' => (int) get_post_meta( $post->ID, Movie_Meta::REVIEW_META_MOVIE_ID, true ),
			'date'     => get_the_date( 'Y-m-d', $post ),
		);
	}
}
