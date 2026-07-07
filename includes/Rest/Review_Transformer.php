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
			'author'   => esc_html( (string) get_post_meta( $post->ID, Movie_Meta::REVIEW_META_AUTHOR, true ) ),
			'content'  => wp_kses_post( $post->post_content ),
			'rating'   => (float) get_post_meta( $post->ID, Movie_Meta::REVIEW_META_RATING, true ),
			'movie_id' => (int) get_post_meta( $post->ID, Movie_Meta::REVIEW_META_MOVIE_ID, true ),
			'date'     => get_the_date( 'Y-m-d', $post ),
		);
	}
}
