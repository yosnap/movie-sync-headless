<?php
/**
 * Plugin orchestrator singleton. Wires submodules on init.
 *
 * @package MovieSyncHeadless
 */

namespace MovieSyncHeadless;

use MovieSyncHeadless\Admin\Settings_Page;
use MovieSyncHeadless\Admin\Docs_Page;
use MovieSyncHeadless\PostTypes\Movie_CPT;
use MovieSyncHeadless\PostTypes\Review_CPT;
use MovieSyncHeadless\Taxonomies\Genre_Taxonomy;
use MovieSyncHeadless\Meta\Movie_Meta;
use MovieSyncHeadless\Sync\Ajax_Handler;
use MovieSyncHeadless\Sync\Cron_Scheduler;
use MovieSyncHeadless\Admin\Sync_Page;
use MovieSyncHeadless\Reviews\Reviews_Ajax_Handler;
use MovieSyncHeadless\Rest\Rest_Controller;

defined( 'ABSPATH' ) || exit;

class Plugin {

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {}

	public function init(): void {
		load_plugin_textdomain( MSH_TEXT_DOMAIN, false, dirname( plugin_basename( MSH_PLUGIN_FILE ) ) . '/languages' );

		add_action( 'init', array( $this, 'register_data_layer' ) );

		if ( class_exists( Settings_Page::class ) ) {
			( new Settings_Page() )->register();
		}

		if ( class_exists( Sync_Page::class ) ) {
			( new Sync_Page() )->register();
		}

		if ( class_exists( Docs_Page::class ) ) {
			( new Docs_Page() )->register();
		}

		if ( class_exists( Ajax_Handler::class ) ) {
			( new Ajax_Handler() )->register();
		}

		if ( class_exists( Reviews_Ajax_Handler::class ) ) {
			( new Reviews_Ajax_Handler() )->register();
		}

		if ( class_exists( Cron_Scheduler::class ) ) {
			( new Cron_Scheduler() )->register();
		}

		if ( class_exists( Rest_Controller::class ) ) {
			add_action( 'rest_api_init', array( new Rest_Controller(), 'register_routes' ) );
		}
	}

	public function register_data_layer(): void {
		if ( class_exists( Movie_Meta::class ) ) {
			( new Movie_Meta() )->register();
		}

		if ( class_exists( Movie_CPT::class ) ) {
			( new Movie_CPT() )->register();
		}

		if ( class_exists( Review_CPT::class ) ) {
			( new Review_CPT() )->register();
		}

		if ( class_exists( Genre_Taxonomy::class ) ) {
			( new Genre_Taxonomy() )->register();
		}
	}
}
