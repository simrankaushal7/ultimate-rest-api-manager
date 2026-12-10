<?php
/**
 * REST API registration class.
 *
 * @package UltimateRESTAPIManager
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Register custom REST API routes.
 */
class URA_API_Register {
    public function __construct() {
        add_action(
            'rest_api_init',
            array( $this, 'register_routes' )
        );
    }
    /**
     * Register REST API routes.
     *
     * @return void
     */
    public function register_routes() {
        register_rest_route(
            'ura/v1',
            '/hello',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'hello_response' ),
                'permission_callback' => '__return_true',
            )
        );
    }
    /**
     * API response callback.
     *
     * @param WP_REST_Request $request REST API request.
     * @return WP_REST_Response
     */
    public function hello_response( $request ) {
        $data = array(
            'success' => true,
            'message' => __( 'Welcome to Ultimate REST API Manager!', 'ultimate-rest-api-manager' ),
        );
        return new WP_REST_Response( $data, 200 );
    }
}