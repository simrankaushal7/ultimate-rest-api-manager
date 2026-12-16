<?php
/**
 * Navigation Menus REST API controller.
 *
 * @package UltimateRESTAPIManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles REST API endpoints for WordPress navigation menus.
 *
 * @since 1.0.0
 */
class URA_API_Menus {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register navigation menu REST API routes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_routes() {
		// Get all registered menu locations.
		register_rest_route(
			'ura/v1',
			'/menus',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_all_menus' ),
				'permission_callback' => '__return_true',
			)
		);

		// Get nested menu items by location slug.
		register_rest_route(
			'ura/v1',
			'/menu/(?P<location>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_menu_by_location' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'location' => array(
						'required'          => true,
						'type'              => 'string',
						'description'       => __( 'Registered theme menu location slug (e.g., primary, footer).', 'ultimate-rest-api-manager' ),
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
	}

	/**
	 * Get all registered menu locations, their assigned menu info, and nested items.
	 *
	 * @since 1.0.0
	 * @return WP_REST_Response
	 */
	public function get_all_menus() {
		$registered_menus = get_registered_nav_menus();
		$menu_locations   = get_nav_menu_locations();
		$data             = array();

		foreach ( $registered_menus as $location_slug => $description ) {
			$assigned_menu = null;
			if ( isset( $menu_locations[ $location_slug ] ) && $menu_locations[ $location_slug ] > 0 ) {
				$menu_id    = absint( $menu_locations[ $location_slug ] );
				$menu_obj   = wp_get_nav_menu_object( $menu_id );
				$menu_items = wp_get_nav_menu_items( $menu_id );

				if ( $menu_obj ) {
					$assigned_menu = array(
						'id'    => absint( $menu_obj->term_id ),
						'name'  => sanitize_text_field( $menu_obj->name ),
						'slug'  => sanitize_key( $menu_obj->slug ),
						'count' => absint( $menu_obj->count ),
						'items' => is_array( $menu_items ) ? $this->build_menu_tree( $menu_items ) : array(),
					);
				}
			}

			$data[] = array(
				'location'      => sanitize_key( $location_slug ),
				'description'   => sanitize_text_field( $description ),
				'assigned_menu' => $assigned_menu,
			);
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'count'   => count( $data ),
				'data'    => $data,
			),
			200
		);
	}

	/**
	 * Get nested navigation menu items by registered menu location.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_menu_by_location( $request ) {
		$location  = $request->get_param( 'location' );
		$locations = get_nav_menu_locations();

		if ( empty( $locations ) || empty( $locations[ $location ] ) ) {
			return new WP_Error(
				'menu_location_not_found',
				__( 'Menu location not found or no menu assigned to this location.', 'ultimate-rest-api-manager' ),
				array( 'status' => 404 )
			);
		}

		$menu_id    = absint( $locations[ $location ] );
		$menu_obj   = wp_get_nav_menu_object( $menu_id );
		$menu_items = wp_get_nav_menu_items( $menu_id );

		if ( ! $menu_obj || false === $menu_items ) {
			return new WP_Error(
				'menu_not_found',
				__( 'Assigned menu could not be loaded.', 'ultimate-rest-api-manager' ),
				array( 'status' => 404 )
			);
		}

		$nested_items = $this->build_menu_tree( $menu_items );

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'id'       => absint( $menu_obj->term_id ),
					'name'     => sanitize_text_field( $menu_obj->name ),
					'slug'     => sanitize_key( $menu_obj->slug ),
					'location' => $location,
					'items'    => $nested_items,
				),
			),
			200
		);
	}

	/**
	 * Convert flat wp_get_nav_menu_items() array into a nested parent-child tree.
	 *
	 * @since 1.0.0
	 * @param array $items     Flat array of WP_Post menu item objects.
	 * @param int   $parent_id Parent menu item ID (0 for top-level items).
	 * @return array
	 */
	private function build_menu_tree( $items, $parent_id = 0 ) {
		$branch = array();

		foreach ( $items as $item ) {
			if ( absint( $item->menu_item_parent ) === absint( $parent_id ) ) {
				$children = $this->build_menu_tree( $items, $item->ID );

				$branch[] = array(
					'id'        => absint( $item->ID ),
					'title'     => sanitize_text_field( $item->title ),
					'url'       => esc_url_raw( $item->url ),
					'target'    => sanitize_text_field( $item->target ),
					'classes'   => array_values( array_filter( array_map( 'sanitize_html_class', (array) $item->classes ) ) ),
					'object_id' => absint( $item->object_id ),
					'object'    => sanitize_key( $item->object ),
					'children'  => $children,
				);
			}
		}

		return $branch;
	}
}
