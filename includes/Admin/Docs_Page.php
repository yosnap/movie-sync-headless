<?php
/**
 * Admin submenu embedding the static Swagger UI docs (docs/index.html),
 * built against openapi.yaml. Swagger UI loads from a CDN — dev-facing
 * only, not a runtime dependency of the plugin itself.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Admin;

defined( 'ABSPATH' ) || exit;

class Docs_Page {

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
	}

	public function add_menu(): void {
		add_submenu_page(
			'msh-settings',
			__( 'API Docs', 'movie-sync-headless' ),
			__( 'API Docs', 'movie-sync-headless' ),
			'manage_options',
			'msh-api-docs',
			array( $this, 'render_page' )
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Movie Sync Headless — Documentación API (OpenAPI)', 'movie-sync-headless' ); ?></h1>
			<iframe src="<?php echo esc_url( MSH_PLUGIN_URL . 'docs/index.html' ); ?>" style="width:100%;height:80vh;border:1px solid #ccd0d4;"></iframe>
		</div>
		<?php
	}
}
