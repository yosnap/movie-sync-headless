<?php
/**
 * Settings API page: credentials, source mode, sync toggles. Persists to
 * a single msh_settings option array with autoload=no (validated decision).
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless\Admin;

use MovieSyncHeadless\Http\Provider_Factory;

defined( 'ABSPATH' ) || exit;

class Settings_Page {

	private const PAGE_SLUG  = 'msh-settings';
	private const AJAX_ACTION = 'msh_verify_connection';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_verify_connection' ) );
	}

	public function add_menu(): void {
		add_menu_page(
			__( 'Movie Sync Headless', 'movie-sync-headless' ),
			__( 'Movie Sync', 'movie-sync-headless' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-video-alt2'
		);
	}

	public function register_setting(): void {
		register_setting(
			'msh_settings_group',
			Settings::OPTION_KEY,
			array(
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);

		// Persist with autoload=no (validated decision). update_option() only
		// fires update_option_{option} on an existing option — the very first
		// save goes through add_option() internally instead, which fires
		// add_option_{option}, so both hooks are needed to cover both cases.
		$force_no_autoload = static function () {
			global $wpdb;
			$wpdb->update( $wpdb->options, array( 'autoload' => 'no' ), array( 'option_name' => Settings::OPTION_KEY ) );
		};

		add_action( 'add_option_' . Settings::OPTION_KEY, $force_no_autoload, 10, 0 );
		add_action( 'update_option_' . Settings::OPTION_KEY, $force_no_autoload, 10, 0 );
	}

	public function sanitize( array $input ): array {
		$existing = get_option( Settings::OPTION_KEY, array() );

		$clean = array(
			'source_mode'        => in_array( $input['source_mode'] ?? '', array( 'popular', 'top_rated', 'search_ids' ), true ) ? $input['source_mode'] : 'popular',
			'search_ids'         => isset( $input['search_ids'] ) ? sanitize_text_field( wp_unslash( $input['search_ids'] ) ) : '',
			'language'           => isset( $input['language'] ) ? sanitize_text_field( wp_unslash( $input['language'] ) ) : 'es-ES',
			'region'             => isset( $input['region'] ) ? sanitize_text_field( wp_unslash( $input['region'] ) ) : '',
			'sideload_images'    => ! empty( $input['sideload_images'] ),
			'include_credits'    => ! empty( $input['include_credits'] ),
			'purge_on_uninstall' => ! empty( $input['purge_on_uninstall'] ),
			'cron_frequency'     => in_array( $input['cron_frequency'] ?? '', array( 'off', 'daily', 'weekly' ), true ) ? $input['cron_frequency'] : 'off',
			'token_encrypted'    => $existing['token_encrypted'] ?? '',
		);

		// Never wipe the stored token when the (always-blank) password field is left empty.
		if ( ! empty( $input['token'] ) ) {
			$clean['token_encrypted'] = Settings::encrypt( sanitize_text_field( wp_unslash( $input['token'] ) ) );
		}

		return $clean;
	}

	public function enqueue_assets( string $hook ): void {
		if ( "toplevel_page_" . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'msh-admin-settings',
			MSH_PLUGIN_URL . 'assets/js/admin-settings.js',
			array(),
			MSH_VERSION,
			true
		);

		wp_localize_script(
			'msh-admin-settings',
			'mshSettings',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::AJAX_ACTION ),
				'action'  => self::AJAX_ACTION,
			)
		);
	}

	public function ajax_verify_connection(): void {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'No autorizado.', 'movie-sync-headless' ) ), 403 );
		}

		$provider     = Provider_Factory::make();
		$typed_token  = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';

		// Test the value currently in the field, not the saved one — the user
		// may not have clicked "Guardar cambios" yet, which would always 401.
		if ( '' !== $typed_token && $provider instanceof \MovieSyncHeadless\Http\TMDb_Provider ) {
			$provider->set_token_override( $typed_token );
		}

		$result = $provider->test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Conexión verificada correctamente.', 'movie-sync-headless' ) ) );
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Movie Sync Headless — Ajustes', 'movie-sync-headless' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'msh_settings_group' ); ?>
				<table class="form-table">
					<tr>
						<th><label for="msh_token"><?php esc_html_e( 'Token TMDb (Bearer)', 'movie-sync-headless' ); ?></label></th>
						<td>
							<input type="password" id="msh_token" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[token]" class="regular-text" autocomplete="off" placeholder="<?php esc_attr_e( 'Dejar en blanco para mantener el token actual', 'movie-sync-headless' ); ?>" />
							<button type="button" class="button" id="msh-verify-connection"><?php esc_html_e( 'Verificar conexión', 'movie-sync-headless' ); ?></button>
							<span id="msh-verify-result"></span>
							<?php $this->render_token_status(); ?>
						</td>
					</tr>
					<tr>
						<th><label for="msh_source_mode"><?php esc_html_e( 'Origen del catálogo', 'movie-sync-headless' ); ?></label></th>
						<td>
							<select id="msh_source_mode" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[source_mode]">
								<option value="popular" <?php selected( Settings::get_source_mode(), 'popular' ); ?>><?php esc_html_e( 'Populares', 'movie-sync-headless' ); ?></option>
								<option value="top_rated" <?php selected( Settings::get_source_mode(), 'top_rated' ); ?>><?php esc_html_e( 'Mejor valoradas', 'movie-sync-headless' ); ?></option>
								<option value="search_ids" <?php selected( Settings::get_source_mode(), 'search_ids' ); ?>><?php esc_html_e( 'IDs específicos de TMDb', 'movie-sync-headless' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Los tres modos están disponibles al sincronizar; este es solo el modo por defecto.', 'movie-sync-headless' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="msh_search_ids"><?php esc_html_e( 'IDs de TMDb (modo "IDs específicos")', 'movie-sync-headless' ); ?></label></th>
						<td><input type="text" id="msh_search_ids" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[search_ids]" class="regular-text" value="<?php echo esc_attr( implode( ', ', Settings::get_search_ids() ) ); ?>" placeholder="550, 27205, 155" /></td>
					</tr>
					<tr>
						<th><label for="msh_language"><?php esc_html_e( 'Idioma', 'movie-sync-headless' ); ?></label></th>
						<td><input type="text" id="msh_language" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[language]" value="<?php echo esc_attr( Settings::get_language() ); ?>" class="small-text" /></td>
					</tr>
					<tr>
						<th><label for="msh_region"><?php esc_html_e( 'Región', 'movie-sync-headless' ); ?></label></th>
						<td><input type="text" id="msh_region" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[region]" value="<?php echo esc_attr( Settings::get_region() ); ?>" class="small-text" /></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Descargar imágenes (sideloading)', 'movie-sync-headless' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[sideload_images]" <?php checked( Settings::sideload_enabled() ); ?> /> <?php esc_html_e( 'Descargar pósters a la Media Library en vez de solo guardar la URL remota', 'movie-sync-headless' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Director/Reparto en sync masivo', 'movie-sync-headless' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[include_credits]" <?php checked( Settings::include_credits_in_batch() ); ?> /> <?php esc_html_e( 'Pedir director/reparto durante el lote (duplica requests contra el rate limit de TMDb)', 'movie-sync-headless' ); ?></label></td>
					</tr>
					<tr>
						<th><label for="msh_cron_frequency"><?php esc_html_e( 'Frecuencia de sincronización automática', 'movie-sync-headless' ); ?></label></th>
						<td>
							<select id="msh_cron_frequency" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[cron_frequency]">
								<option value="off" <?php selected( Settings::get_cron_frequency(), 'off' ); ?>><?php esc_html_e( 'Desactivada', 'movie-sync-headless' ); ?></option>
								<option value="daily" <?php selected( Settings::get_cron_frequency(), 'daily' ); ?>><?php esc_html_e( 'Diaria', 'movie-sync-headless' ); ?></option>
								<option value="weekly" <?php selected( Settings::get_cron_frequency(), 'weekly' ); ?>><?php esc_html_e( 'Semanal', 'movie-sync-headless' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Purgar datos al desinstalar', 'movie-sync-headless' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[purge_on_uninstall]" <?php checked( Settings::purge_on_uninstall() ); ?> /> <?php esc_html_e( 'Borrar películas y reseñas al desinstalar (por defecto se conservan)', 'movie-sync-headless' ); ?></label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Masked confirmation of what's actually persisted+decryptable, right
	 * under the (always-blank) token field — so a save/decrypt failure is
	 * visible without needing "Verificar conexión" or DB access.
	 */
	private function render_token_status(): void {
		$status = Settings::get_token_status();

		if ( $status['decrypt_failed'] ) {
			printf(
				'<p class="description" style="color:#d63638;">%s</p>',
				esc_html__( '⚠ Hay un valor guardado pero no se pudo desencriptar (posible cambio de claves de WordPress) — reintroducí el token.', 'movie-sync-headless' )
			);

			return;
		}

		if ( ! $status['saved'] ) {
			printf( '<p class="description">%s</p>', esc_html__( 'Sin token guardado todavía.', 'movie-sync-headless' ) );

			return;
		}

		printf(
			/* translators: %s: masked token preview, e.g. "eyJhbG…8o (239 caracteres)". */
			'<p class="description">' . esc_html__( 'Token guardado: %s', 'movie-sync-headless' ) . '</p>',
			esc_html( $status['preview'] )
		);
	}
}
