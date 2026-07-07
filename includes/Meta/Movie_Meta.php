<?php
/**
 * Single source of truth for movie/review meta keys and their
 * register_post_meta() registration. Consumed by PostTypes, Sync, Rest.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Meta;

defined( 'ABSPATH' ) || exit;

class Movie_Meta {

	public const META_EXTERNAL_ID = '_msh_external_id';
	public const META_SOURCE      = '_msh_source';
	public const META_DIRECTOR    = '_msh_director';
	public const META_CAST        = '_msh_cast';
	public const META_RATING      = '_msh_rating';
	public const META_RUNTIME     = '_msh_runtime';
	public const META_POSTER      = '_msh_poster_path';
	public const META_BACKDROP    = '_msh_backdrop_path';

	public const REVIEW_META_EXTERNAL_ID = '_msh_external_id';
	public const REVIEW_META_SOURCE      = '_msh_source';
	public const REVIEW_META_AUTHOR      = '_msh_author';
	public const REVIEW_META_RATING      = '_msh_rating';
	public const REVIEW_META_MOVIE_ID    = '_msh_movie_id';

	public function register(): void {
		$this->register_movie_meta();
		$this->register_review_meta();
	}

	private function register_movie_meta(): void {
		$deny_write = static fn() => false;

		register_post_meta(
			'msh_movie',
			self::META_EXTERNAL_ID,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_movie',
			self::META_SOURCE,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_key',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_movie',
			self::META_DIRECTOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_movie',
			self::META_CAST,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_movie',
			self::META_RATING,
			array(
				'type'              => 'number',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'floatval',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_movie',
			self::META_RUNTIME,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_movie',
			self::META_POSTER,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_movie',
			self::META_BACKDROP,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $deny_write,
			)
		);
	}

	private function register_review_meta(): void {
		$deny_write = static fn() => false;

		register_post_meta(
			'msh_review',
			self::REVIEW_META_EXTERNAL_ID,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_review',
			self::REVIEW_META_SOURCE,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_key',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_review',
			self::REVIEW_META_AUTHOR,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_review',
			self::REVIEW_META_RATING,
			array(
				'type'              => 'number',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'floatval',
				'auth_callback'     => $deny_write,
			)
		);

		register_post_meta(
			'msh_review',
			self::REVIEW_META_MOVIE_ID,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $deny_write,
			)
		);
	}
}
