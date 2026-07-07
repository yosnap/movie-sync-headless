<?php
/**
 * "Géneros" taxonomy, attached to msh_movie.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Taxonomies;

use MovieSyncHeadless\PostTypes\Movie_CPT;

defined( 'ABSPATH' ) || exit;

class Genre_Taxonomy {

	public const TAXONOMY = 'msh_genre';

	public function register(): void {
		register_taxonomy(
			self::TAXONOMY,
			Movie_CPT::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Géneros', 'movie-sync-headless' ),
					'singular_name' => __( 'Género', 'movie-sync-headless' ),
				),
				'hierarchical' => false,
				'public'       => true,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'movie-genre' ),
			)
		);
	}
}
