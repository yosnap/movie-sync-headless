<?php
/**
 * AJAX batch endpoint driving the "Sincronizar Reseñas" progress bar.
 * One request = all review pages for one movie (Review_Sync design).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Reviews;

use MovieSyncHeadless\Sync\Sync_Manager;

defined( 'ABSPATH' ) || exit;

class Reviews_Ajax_Handler {

	public const ACTION = 'msh_sync_reviews';
	public const NONCE  = 'msh_sync_reviews';

	public function register(): void {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
	}

	public function handle(): void {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'movie-sync-headless' ) ), 403 );
		}

		$movie_index = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;

		if ( 1 === $movie_index && ! Sync_Manager::acquire_lock() ) {
			wp_send_json_error( array( 'message' => __( 'Ya hay una sincronización en curso.', 'movie-sync-headless' ) ) );
		}

		Sync_Manager::touch_lock();

		$result = ( new Review_Sync() )->process_movie_at_index( max( 1, $movie_index ) );

		if ( ! empty( $result['complete'] ) ) {
			Sync_Manager::release_lock();
		}

		wp_send_json_success( $result );
	}
}
