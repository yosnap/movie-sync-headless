<?php
/**
 * "Sincronizar Ahora" admin screen: progress bar UI + mandatory error
 * ring-buffer display (validated decision — a failed batch must be
 * diagnosable in-admin, not only via server error_log).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Admin;

use MovieSyncHeadless\Sync\Ajax_Handler;
use MovieSyncHeadless\Sync\Error_Log;
use MovieSyncHeadless\Reviews\Reviews_Ajax_Handler;

defined( 'ABSPATH' ) || exit;

class Sync_Page {

	private const PAGE_SLUG = 'msh-sync';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function add_menu(): void {
		add_submenu_page(
			'msh-settings',
			__( 'Sincronizar', 'movie-sync-headless' ),
			__( 'Sincronizar', 'movie-sync-headless' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function enqueue_assets( string $hook ): void {
		if ( false === strpos( $hook, self::PAGE_SLUG ) ) {
			return;
		}

		wp_enqueue_style( 'msh-admin', MSH_PLUGIN_URL . 'assets/css/admin.css', array(), MSH_VERSION );

		wp_enqueue_script(
			'msh-admin-sync',
			MSH_PLUGIN_URL . 'assets/js/admin-sync.js',
			array(),
			MSH_VERSION,
			true
		);

		$data = array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( Ajax_Handler::NONCE ),
			'syncAction'   => Ajax_Handler::ACTION,
			'cancelAction' => Ajax_Handler::CANCEL_ACTION,
			'sourceMode'   => Settings::get_source_mode(),
		);

		// Reviews sync ships in Phase 04; guard so Phase 03 stays self-contained.
		if ( class_exists( Reviews_Ajax_Handler::class ) ) {
			$data['reviewsNonce']  = wp_create_nonce( Reviews_Ajax_Handler::NONCE );
			$data['reviewsAction'] = Reviews_Ajax_Handler::ACTION;
		}

		wp_localize_script( 'msh-admin-sync', 'mshSync', $data );
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Movie Sync Headless — Sincronizar', 'movie-sync-headless' ); ?></h1>

			<p>
				<button type="button" class="button button-primary" id="msh-sync-now"><?php esc_html_e( 'Sincronizar Ahora', 'movie-sync-headless' ); ?></button>
				<button type="button" class="button" id="msh-sync-reviews"><?php esc_html_e( 'Sincronizar Reseñas', 'movie-sync-headless' ); ?></button>
				<button type="button" class="button" id="msh-sync-cancel" disabled><?php esc_html_e( 'Cancelar', 'movie-sync-headless' ); ?></button>
			</p>

			<div id="msh-progress-wrap" class="msh-progress-wrap" hidden>
				<div id="msh-progress-bar" class="msh-progress-bar"></div>
			</div>
			<p id="msh-progress-status"></p>

			<h2><?php esc_html_e( 'Errores recientes', 'movie-sync-headless' ); ?></h2>
			<ul id="msh-error-list">
				<?php foreach ( Error_Log::get_recent() as $entry ) : ?>
					<li><code><?php echo esc_html( $entry['time'] ); ?></code> — <?php echo esc_html( $entry['message'] ); ?></li>
				<?php endforeach; ?>
				<?php if ( ! Error_Log::get_recent() ) : ?>
					<li><?php esc_html_e( 'Sin errores recientes.', 'movie-sync-headless' ); ?></li>
				<?php endif; ?>
			</ul>
		</div>
		<?php
	}
}
