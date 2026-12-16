<?php
/**
 * Plugin Name: Ultimate REST API Manager
 * Description: A complete REST API management plugin built using OOP and WordPress standards.
 * Version: 1.0.0
 * Author: Simran Kaushal
 * Text Domain: ultimate-rest-api-manager
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package UltimateRESTAPIManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'URA_VERSION', '1.0.0' );
define( 'URA_PATH', plugin_dir_path( __FILE__ ) );
define( 'URA_URL', plugin_dir_url( __FILE__ ) );
define( 'URA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Load plugin main class.
 */
require_once URA_PATH . 'includes/class-ura-plugin.php';
require_once URA_PATH . 'includes/class-ura-api-auth.php';
/**
 * Begins execution of the plugin.
 *
 * @since 1.0.0
 * @return void
 */
function ura_run_plugin() {
	$plugin = new URA_Plugin();
	$plugin->run();
}
ura_run_plugin();
