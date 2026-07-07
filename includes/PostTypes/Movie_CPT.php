<?php
/**
 * "Películas" CPT. Registered on init only — deactivating the plugin
 * un-registers it without touching the DB.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\PostTypes;

defined( 'ABSPATH' ) || exit;

class Movie_CPT {

	public const POST_TYPE = 'msh_movie';

	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Películas', 'movie-sync-headless' ),
					'singular_name' => __( 'Película', 'movie-sync-headless' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'movies' ),
				'supports'     => array( 'title', 'editor', 'thumbnail' ),
				'taxonomies'   => array( 'msh_genre' ),
				'menu_icon'    => 'dashicons-video-alt2',
			)
		);
	}
}
