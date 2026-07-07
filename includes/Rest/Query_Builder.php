<?php
/**
 * Translates validated REST request params into WP_Query args. Filters
 * resolve in SQL (tax_query/meta_query), never in PHP post-fetch.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Rest;

use MovieSyncHeadless\Meta\Movie_Meta;
use MovieSyncHeadless\PostTypes\Movie_CPT;
use MovieSyncHeadless\Taxonomies\Genre_Taxonomy;

defined( 'ABSPATH' ) || exit;

class Query_Builder {

	private const MAX_PER_PAGE = 50;

	public static function from_request( \WP_REST_Request $request ): array {
		$page     = max( 1, (int) $request->get_param( 'page' ) ?: 1 );
		$per_page = min( self::MAX_PER_PAGE, max( 1, (int) $request->get_param( 'per_page' ) ?: 10 ) );
		$genre    = (string) $request->get_param( 'genre' );
		$min_rating = $request->get_param( 'min_rating' );
		$orderby  = (string) $request->get_param( 'orderby' );

		$args = array(
			'post_type'              => Movie_CPT::POST_TYPE,
			'post_status'            => 'publish',
			'paged'                  => $page,
			'posts_per_page'         => $per_page,
			'no_found_rows'          => false,
			'update_post_term_cache' => true,
			'update_post_meta_cache' => true,
			'orderby'                => in_array( $orderby, array( 'date', 'title', 'rating' ), true ) ? $orderby : 'date',
			'order'                  => 'DESC',
		);

		if ( 'rating' === $args['orderby'] ) {
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = Movie_Meta::META_RATING; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		if ( '' !== $genre ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => Genre_Taxonomy::TAXONOMY,
					'field'    => 'slug',
					'terms'    => sanitize_key( $genre ),
				),
			);
		}

		if ( null !== $min_rating && '' !== $min_rating ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => Movie_Meta::META_RATING,
					'value'   => floatval( $min_rating ),
					'compare' => '>=',
					'type'    => 'NUMERIC',
				),
			);
		}

		return $args;
	}
}
