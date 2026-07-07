<?php
/**
 * Plugin Name:       Movie Sync Headless
 * Plugin URI:        https://sn4p.dev
 * Description:       Data fetcher/provider headless: sincroniza un catálogo de películas desde TMDb (u otro proveedor agnóstico) hacia CPTs propios y lo expone vía una REST API limpia (movies-api/v1).
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            sn4p.dev
 * Author URI:        https://sn4p.dev
 * License:           Free para uso no comercial
 * Text Domain:       movie-sync-headless
 * Domain Path:       /languages
 *
 * @package MovieSyncHeadless
 */

defined( 'ABSPATH' ) || exit;

define( 'MSH_VERSION', '0.1.0' );
define( 'MSH_PLUGIN_FILE', __FILE__ );
define( 'MSH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MSH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MSH_TEXT_DOMAIN', 'movie-sync-headless' );

require_once MSH_PLUGIN_DIR . 'includes/Autoloader.php';

MovieSyncHeadless\Autoloader::register();

register_activation_hook( __FILE__, array( 'MovieSyncHeadless\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MovieSyncHeadless\\Activator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		MovieSyncHeadless\Plugin::instance()->init();
	}
);
