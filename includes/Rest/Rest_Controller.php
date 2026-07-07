<?php
/**
 * movies-api/v1 namespace: /all and /movie/{id}. Read-only, public
 * (permission_callback explicit per research-01 §2, never omitted).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Rest;

use MovieSyncHeadless\Meta\Movie_Meta;
use MovieSyncHeadless\PostTypes\Movie_CPT;

defined( 'ABSPATH' ) || exit;

class Rest_Controller {

	private const NAMESPACE = 'movies-api/v1';

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/all',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_all' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'       => array(
						'validate_callback' => static fn( $value ) => is_numeric( $value ) && $value >= 1,
						'sanitize_callback' => 'absint',
					),
					'per_page'   => array(
						'validate_callback' => static fn( $value ) => is_numeric( $value ) && $value >= 1 && $value <= 50,
						'sanitize_callback' => 'absint',
					),
					'genre'      => array(
						'validate_callback' => static fn( $value ) => is_string( $value ),
						'sanitize_callback' => 'sanitize_key',
					),
					'min_rating' => array(
						'validate_callback' => static fn( $value ) => is_numeric( $value ) && $value >= 0 && $value <= 10,
						'sanitize_callback' => 'floatval',
					),
					'orderby'    => array(
						'validate_callback' => static fn( $value ) => in_array( $value, array( 'date', 'title', 'rating' ), true ),
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/movie/(?P<id>[\w-]+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_movie' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'embed_reviews' => array(
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);
	}

	/**
	 * @return \WP_REST_Response|\WP_Error No return type hint: WP_REST_Server::dispatch()
	 *   has no catch around the callback, so a strict \WP_REST_Response hint would fatal
	 *   whenever this returns a bare WP_Error (see get_movie() 404 path).
	 */
	public function get_all( \WP_REST_Request $request ) {
		$args = Query_Builder::from_request( $request );
		$cache_key = Rest_Cache::key( '/all', $request->get_params() );
		$cached    = Rest_Cache::get( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$query       = new \WP_Query( $args );
		$transformer = new Movie_Transformer();

		$body = array(
			'data'     => array_map( array( $transformer, 'to_array' ), $query->posts ),
			'page'     => (int) $args['paged'],
			'per_page' => (int) $args['posts_per_page'],
			'total'    => (int) $query->found_posts,
		);

		Rest_Cache::set( $cache_key, $body );

		return rest_ensure_response( $body );
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_movie( \WP_REST_Request $request ) {
		$id            = (string) $request->get_param( 'id' );
		$embed_reviews = (bool) $request->get_param( 'embed_reviews' );

		$cache_key = Rest_Cache::key( '/movie/' . $id, array( 'embed_reviews' => $embed_reviews ) );
		$cached    = Rest_Cache::get( $cache_key );

		if ( false !== $cached ) {
			return rest_ensure_response( $cached );
		}

		$post = is_numeric( $id ) ? get_post( (int) $id ) : null;

		if ( ! $post || Movie_CPT::POST_TYPE !== $post->post_type ) {
			$post = $this->find_by_external_id( $id );
		}

		if ( ! $post ) {
			return rest_ensure_response(
				new \WP_Error( 'msh_not_found', __( 'Película no encontrada.', 'movie-sync-headless' ), array( 'status' => 404 ) )
			);
		}

		$body = ( new Movie_Transformer() )->to_array( $post, $embed_reviews );
		Rest_Cache::set( $cache_key, $body );

		return rest_ensure_response( $body );
	}

	private function find_by_external_id( string $external_id ): ?\WP_Post {
		$query = new \WP_Query(
			array(
				'post_type'      => Movie_CPT::POST_TYPE,
				'posts_per_page' => 1,
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => Movie_Meta::META_EXTERNAL_ID,
						'value' => $external_id,
					),
				),
			)
		);

		return $query->posts[0] ?? null;
	}
}
