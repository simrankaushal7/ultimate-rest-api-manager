<?php
/**
 * Posts REST API controller.
 *
 * @package UltimateRESTAPIManager
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class URA_API_Posts {
   public function __construct() {
        add_action(
            'rest_api_init',
            array( $this, 'register_routes' )
        );
    }
    /**
     * Register post routes.
     *
     * @return void
     */
    public function register_routes() {
        // Get all posts.
        register_rest_route(
            'ura/v1',
            '/posts',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_posts' ),
                'permission_callback' => '__return_true',
            )
        );
        // Get single post.
        register_rest_route(
            'ura/v1',
            '/posts/(?P<id>\d+)',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_single_post' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'id' => array(
                        'required'          => true,
                        'validate_callback' => 'rest_validate_request_arg',
                    ),
                ),
            )
        );
        // Create new post.
        register_rest_route(
            'ura/v1',
            '/posts',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_post' ),
                'permission_callback' => function () {
                    return current_user_can( 'edit_posts' );
                },
                'args'                => array(
                    'title' => array(
                        'required' => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'content' => array(
                        'sanitize_callback' => 'wp_kses_post',
                    ),
                ),
            )
        );

    }
    /**
     * Get all published posts.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_posts( $request ) {
        $query = new WP_Query(
            array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 10,
            )
        );
        $posts = array();
        foreach ( $query->posts as $post ) {
            $posts[] = array(
                'id'      => $post->ID,
                'title'   => get_the_title( $post ),
                'content' => apply_filters(
                    'the_content',
                    $post->post_content
                ),
                'date'    => $post->post_date,
            );
        }
        return new WP_REST_Response(
            array(
                'success' => true,
                'count'   => count( $posts ),
                'data'    => $posts,
            ),
            200
        );
    }
    /**
     * Get single post.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function get_single_post( $request ) {
        $post_id = absint( $request['id'] );
        $post = get_post( $post_id );
        if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
            return new WP_Error(
                'post_not_found',
                __( 'Post not found.', 'ultimate-rest-api-manager' ),
                array( 'status' => 404 )
            );
        }
        return new WP_REST_Response(
            array(
                'success' => true,
                'data'    => array(
                    'id'      => $post->ID,
                    'title'   => get_the_title( $post ),
                    'content' => $post->post_content,
                    'date'    => $post->post_date,
                ),
            ),
            200
        );
    }
    /**
     * Create new post.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function create_post( $request ) {
        $post_data = array(
            'post_title'   => sanitize_text_field(
                $request->get_param( 'title' )
            ),
            'post_content' => wp_kses_post(
                $request->get_param( 'content' )
            ),
            'post_status'  => 'draft',
            'post_type'    => 'post',
        );
        $post_id = wp_insert_post( $post_data, true );
        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }
        return new WP_REST_Response(
            array(
                'success' => true,
                'message' => 'Post created successfully.',
                'post_id' => $post_id,
            ),
            201
        );
    }
}