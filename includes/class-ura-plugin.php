<?php
/**
 * Main plugin class.
 *
 * @package UltimateRESTAPIManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core plugin orchestrator class.
 *
 * @since 1.0.0
 */
class URA_Plugin {

	/**
	 * Execute the plugin initialization.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function run() {
		$this->load_dependencies();
		$this->register_hooks();
	}

	/**
	 * Load required plugin dependencies.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function load_dependencies() {
		require_once URA_PATH . 'includes/class-ura-api-register.php';
		require_once URA_PATH . 'includes/class-ura-api-auth.php';
		require_once URA_PATH . 'includes/class-ura-api-posts.php';
		require_once URA_PATH . 'includes/class-ura-api-menus.php';
		require_once URA_PATH . 'includes/class-ura-api-pages.php';
	}

	/**
	 * Register plugin hooks and initialize classes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function register_hooks() {
		new URA_API_Register();
		new URA_API_AUTH();
		new URA_API_Posts();
		new URA_API_Menus();
		new URA_API_Pages();
	}
}
