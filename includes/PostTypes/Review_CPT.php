<?php
/**
 * "Reseñas" CPT. Linked to a movie via post_parent (canonical) plus a
 * mirrored _msh_movie_id meta for cheap meta_query lookups (Phase 04/05).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\PostTypes;

defined( 'ABSPATH' ) || exit;

class Review_CPT {

	public const POST_TYPE = 'msh_review';

	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Reseñas', 'movie-sync-headless' ),
					'singular_name' => __( 'Reseña', 'movie-sync-headless' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'hierarchical' => false,
				'supports'     => array( 'title', 'editor' ),
			)
		);
	}
}
