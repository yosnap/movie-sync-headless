<?php
/**
 * Optional poster sideloading to the Media Library. Off by default — the
 * plugin normally only stores the remote path (PRD §3 "ligereza").
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Sync;

defined( 'ABSPATH' ) || exit;

class Image_Sideloader {

	public function attach( int $post_id, string $image_url ): void {
		if ( '' === $image_url ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_sideload_image( $image_url, $post_id, null, 'id' );

		if ( is_wp_error( $attachment_id ) ) {
			Error_Log::log( sprintf( 'Sideload falló para post #%d: %s', $post_id, $attachment_id->get_error_message() ) );

			return;
		}

		set_post_thumbnail( $post_id, (int) $attachment_id );
	}
}
