<?php
/**
 * Pages REST API controller.
 *
 * @package UltimateRESTAPIManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles REST API endpoints for WordPress pages.
 *
 * @since 1.0.0
 */
class URA_API_Pages {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register pages REST API routes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_routes() {
		// Get single page by ID.
		register_rest_route(
			'ura/v1',
			'/pages/(?P<id>[\d]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_page_by_id' ),
				'permission_callback' => array( $this, 'check_page_read_permission' ),
				'args'                => array(
					'id' => array(
						'required'          => true,
						'type'              => 'integer',
						'description'       => __( 'Unique WordPress page ID.', 'ultimate-rest-api-manager' ),
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $value ) {
							return absint( $value ) > 0;
						},
					),
				),
			)
		);
	}

	/**
	 * Check whether the current client/user can read the requested page.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return bool|WP_Error
	 */
	public function check_page_read_permission( $request ) {
		$page_id = absint( $request->get_param( 'id' ) );
		$post    = get_post( $page_id );

		if ( ! $post || 'page' !== $post->post_type ) {
			return new WP_Error(
				'page_not_found',
				__( 'Page not found.', 'ultimate-rest-api-manager' ),
				array( 'status' => 404 )
			);
		}

		if ( 'publish' === $post->post_status ) {
			return true;
		}

		if ( current_user_can( 'read_post', $post->ID ) ) {
			return true;
		}

		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to view this page.', 'ultimate-rest-api-manager' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Retrieve formatted page data by ID.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_page_by_id( $request ) {
		$page_id = absint( $request->get_param( 'id' ) );
		$post    = get_post( $page_id );

		if ( ! $post || 'page' !== $post->post_type ) {
			return new WP_Error(
				'page_not_found',
				__( 'Page not found.', 'ultimate-rest-api-manager' ),
				array( 'status' => 404 )
			);
		}

		$author_name = get_the_author_meta( 'display_name', $post->post_author );
		$featured_id = get_post_thumbnail_id( $post->ID );
		$featured    = null;

		if ( $featured_id ) {
			$img_url = wp_get_attachment_image_url( $featured_id, 'full' );
			if ( $img_url ) {
				$featured = array(
					'id'  => absint( $featured_id ),
					'url' => esc_url_raw( $img_url ),
					'alt' => sanitize_text_field( get_post_meta( $featured_id, '_wp_attachment_image_alt', true ) ),
				);
			}
		}

		$data = array(
			'id'               => absint( $post->ID ),
			'slug'             => sanitize_title( $post->post_name ),
			'status'           => sanitize_key( $post->post_status ),
			'link'             => esc_url_raw( get_permalink( $post->ID ) ),
			'title'            => get_the_title( $post->ID ),
			'content'          => apply_filters( 'the_content', $post->post_content ),
			'excerpt'          => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'date_gmt'         => mysql_to_rfc3339( $post->post_date_gmt ),
			'modified_gmt'     => mysql_to_rfc3339( $post->post_modified_gmt ),
			'parent_id'        => absint( $post->post_parent ),
			'menu_order'       => absint( $post->menu_order ),
			'template'         => sanitize_text_field( get_page_template_slug( $post->ID ) ),
			'featured_media'   => $featured,
			'author'           => array(
				'id'   => absint( $post->post_author ),
				'name' => sanitize_text_field( $author_name ),
			),
		);

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $data,
			),
			200
		);
	}
}
