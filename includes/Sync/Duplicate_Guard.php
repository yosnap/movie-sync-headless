<?php
/**
 * Dedup lookup by external_id + source. external_id is stored as a string
 * meta on both msh_movie and msh_review (movies use numeric-looking TMDb
 * ids, reviews use TMDb's alphanumeric hash) — a single string comparison
 * avoids the int/string split the original design risked (Phase 04 note).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Sync;

use MovieSyncHeadless\Meta\Movie_Meta;

defined( 'ABSPATH' ) || exit;

class Duplicate_Guard {

	public static function find( string $post_type, string $external_id, string $source ): ?int {
		$meta_key    = 'msh_review' === $post_type ? Movie_Meta::REVIEW_META_EXTERNAL_ID : Movie_Meta::META_EXTERNAL_ID;
		$source_key  = 'msh_review' === $post_type ? Movie_Meta::REVIEW_META_SOURCE : Movie_Meta::META_SOURCE;

		$query = new \WP_Query(
			array(
				'post_type'              => $post_type,
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'fields'                 => 'ids',
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array(
						'key'   => $meta_key,
						'value' => $external_id,
					),
					array(
						'key'   => $source_key,
						'value' => $source,
					),
				),
			)
		);

		return $query->posts ? (int) $query->posts[0] : null;
	}
}
