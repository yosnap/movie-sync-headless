<?php
/**
 * AJAX batch endpoint driving the "Sincronizar Ahora" progress bar. One
 * request = one page (~20 movies), matching TMDb's fixed pagination and
 * avoiding 504s on shared hosting.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Sync;

use MovieSyncHeadless\Admin\Settings;

defined( 'ABSPATH' ) || exit;

class Ajax_Handler {

	public const ACTION = 'msh_sync_batch';
	public const NONCE  = 'msh_sync';

	public function register(): void {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
	}

	public function handle(): void {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'movie-sync-headless' ) ), 403 );
		}

		$page   = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
		$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : Settings::get_source_mode();

		if ( 1 === $page && ! Sync_Manager::acquire_lock() ) {
			wp_send_json_error( array( 'message' => __( 'Ya hay una sincronización en curso.', 'movie-sync-headless' ) ) );
		}

		Sync_Manager::touch_lock();

		$result = ( new Sync_Manager() )->process_page( $source, max( 1, $page ) );

		if ( ! empty( $result['complete'] ) ) {
			Sync_Manager::release_lock();
		}

		wp_send_json_success( $result );
	}
}
