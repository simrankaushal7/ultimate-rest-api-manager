<?php
/**
 * Authentication REST API controller.
 *
 * @package UltimateRESTAPIManager
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * REST API endpoints for user authentication and registration.
 *
 * @since 1.0.0
 */
class URA_API_AUTH {
	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action('rest_api_init',array( $this, 'register_route' ));
	}
	/**
	 * Register authentication REST API routes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_route() {
		// Register endpoint.
		register_rest_route(
			'ura/v1',
			'/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_user' ),
				'permission_callback' => '__return_true',
			)
		);
		// Login endpoint.
		register_rest_route(
			'ura/v1',
			'/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'login_user' ),
				'permission_callback' => '__return_true',
			)
		);
	}
	/**
	 * Register a new WordPress user.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_user( $request ) {
		// Get user data.
		$username   = $request->get_param( 'username' );
		$email      = $request->get_param( 'email' );
		$password   = $request->get_param( 'password' );
		$first_name = $request->get_param( 'first_name' );
		$last_name  = $request->get_param( 'last_name' );
		// Required fields validation.
		if (
			empty( $username ) ||
			empty( $email ) ||
			empty( $password )
		) {
			return new WP_Error(
				'required_fields',
				__( 'Username, email and password are required.', 'ultimate-rest-api-manager' ),
				array( 'status' => 400 )
			);
		}

		// Sanitize data.
		$username   = sanitize_user( $username, true );
		$email      = sanitize_email( $email );
		$first_name = sanitize_text_field( $first_name );
		$last_name  = sanitize_text_field( $last_name );

		// Validate username.
		if ( ! validate_username( $username ) ) {
			return new WP_Error(
				'invalid_username',
				__( 'Invalid username.', 'ultimate-rest-api-manager' ),
				array( 'status' => 400 )
			);
		}

		if ( username_exists( $username ) ) {
			return new WP_Error(
				'username_exists',
				__( 'Username already exists.', 'ultimate-rest-api-manager' ),
				array( 'status' => 409 )
			);
		}

		// Validate email.
		if ( ! is_email( $email ) ) {
			return new WP_Error(
				'invalid_email',
				__( 'Invalid email address.', 'ultimate-rest-api-manager' ),
				array( 'status' => 400 )
			);
		}

		if ( email_exists( $email ) ) {
			return new WP_Error(
				'email_exists',
				__( 'Email already exists.', 'ultimate-rest-api-manager' ),
				array( 'status' => 409 )
			);
		}

		// Validate password strength.
		if (
			! is_string( $password ) ||
			strlen( $password ) < 8 ||
			! preg_match( '/[A-Z]/', $password ) ||
			! preg_match( '/[a-z]/', $password ) ||
			! preg_match( '/[0-9]/', $password ) ||
			! preg_match( '/[^A-Za-z0-9]/', $password )
		) {
			return new WP_Error(
				'weak_password',
				__( 'Password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number and one special character.', 'ultimate-rest-api-manager' ),
				array( 'status' => 400 )
			);
		}

		// Create WordPress user.
		$user_id = wp_insert_user(
			array(
				'user_login' => $username,
				'user_email' => $email,
				'user_pass'  => $password,
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'role'       => 'subscriber',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			return new WP_Error(
				'registration_failed',
				$user_id->get_error_message(),
				array( 'status' => 400 )
			);
		}

		// Return success response.
		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'User registered successfully.', 'ultimate-rest-api-manager' ),
				'data'    => array(
					'user_id'    => $user_id,
					'username'   => $username,
					'email'      => $email,
					'first_name' => $first_name,
					'last_name'  => $last_name,
					'role'       => 'subscriber',
				),
			),
			201
		);
	}

	/**
	 * Authenticate user and generate API token.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function login_user( $request ) {
		// Username and Password.
		$username = $request->get_param( 'username' );
		$password = $request->get_param( 'password' );

		// Required fields validation.
		if ( empty( $username ) || empty( $password ) ) {
			return new WP_Error(
				'missing_credentials',
				__( 'Username (or email) and password are required.', 'ultimate-rest-api-manager' ),
				array( 'status' => 400 )
			);
		}
		$username = sanitize_text_field( $username );
		$user = wp_authenticate( $username, $password );

		if ( is_wp_error( $user ) ) {
			return new WP_Error(
				'invalid_credentials',
				__( 'Invalid username/email or password.', 'ultimate-rest-api-manager' ),
				array( 'status' => 401 )
			);
		}
		// Token Generate and Update.
		$token = bin2hex( random_bytes( 32 ) );
		update_user_meta( $user->ID, '_ura_api_token', hash( 'sha256', $token ) );
		update_user_meta( $user->ID, '_ura_token_expires', time() + ( DAY_IN_SECONDS * 7 ) ); // 7 days validity.

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Login successful.', 'ultimate-rest-api-manager' ),
				'data'    => array(
					'token'      => $token,
					'expires_in' => DAY_IN_SECONDS * 7,
					'user'       => array(
						'id'           => $user->ID,
						'username'     => $user->user_login,
						'email'        => $user->user_email,
						'display_name' => $user->display_name,
						'roles'        => $user->roles,
					),
				),
			),
			200
		);
	}
}