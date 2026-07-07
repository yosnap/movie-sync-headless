<?php
/**
 * Uninstall cleanup. uninstall.php has no interactive UI, so "ask the
 * user at uninstall time" (validated decision) is implemented as a toggle
 * saved ahead of time in Settings ("Purgar datos al desinstalar") that
 * this script reads.
 *
 * @package MovieSyncHeadless
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/Autoloader.php';
MovieSyncHeadless\Autoloader::register();

use MovieSyncHeadless\Admin\Settings;
use MovieSyncHeadless\PostTypes\Movie_CPT;
use MovieSyncHeadless\PostTypes\Review_CPT;
use MovieSyncHeadless\Sync\Cron_Scheduler;
use MovieSyncHeadless\Sync\Error_Log;

$purge_posts = Settings::purge_on_uninstall();

// Always clean plugin-owned options/transients/cron regardless of the purge toggle.
delete_option( Settings::OPTION_KEY );
delete_option( 'msh_rest_cache_generation' );
delete_transient( 'msh_tmdb_image_config' );
delete_transient( 'msh_tmdb_genre_map' );
Error_Log::clear();
Cron_Scheduler::unschedule();

if ( $purge_posts ) {
	foreach ( array( Movie_CPT::POST_TYPE, Review_CPT::POST_TYPE ) as $post_type ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ( $posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}
	}
}
