<?php
/**
 * Main plugin class.
 *
 * @package UltimateRESTAPIManager
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class URA_Plugin {
    public function run() {
        $this->load_dependencies();
        $this->register_hooks();
    }
    private function load_dependencies() {
        require_once URA_PATH . 'includes/class-ura-api-register.php';
    }
    private function register_hooks() {
        new URA_API_Register();
    }
}