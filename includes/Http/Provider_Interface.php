<?php
/**
 * Contract every movie data provider (TMDb today, IMDb tomorrow) must implement.
 * The rest of the plugin only ever talks to this interface — never a concrete
 * provider directly — so swapping the data source never touches the core.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Http;

defined( 'ABSPATH' ) || exit;

interface Provider_Interface {

	/**
	 * @param string $source 'popular'|'top_rated'.
	 * @return array|\WP_Error Raw provider response (results[], page, total_pages, total_results).
	 */
	public function get_movies_page( string $source, int $page );

	/**
	 * @param int|string $id Provider-native movie id.
	 * @return array|\WP_Error
	 */
	public function get_movie( $id );

	/**
	 * @param int|string $id Provider-native movie id.
	 * @return array|\WP_Error
	 */
	public function get_movie_credits( $id );

	/**
	 * @param int|string $id Provider-native movie id.
	 * @return array|\WP_Error
	 */
	public function get_movie_reviews( $id, int $page );

	/**
	 * @return array|\WP_Error Image base URLs and available sizes.
	 */
	public function get_image_config();

	/**
	 * @return array<int,string>|\WP_Error Map of genre id => name. List endpoints
	 *   (popular/top_rated) only return genre_ids, so callers resolve names via this map.
	 */
	public function get_genre_map();

	/**
	 * @return true|\WP_Error
	 */
	public function test_connection();

	public function get_source_name(): string;
}
