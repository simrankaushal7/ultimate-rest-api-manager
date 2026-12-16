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
 * Handles REST API endpoints for user authentication and registration.
 *
 * @since 1.0.0
 */
class URA_API_AUTH {

	/**
	 * Maximum allowed failed login attempts before lockout.
	 *
	 * @var int
	 */
	const MAX_LOGIN_ATTEMPTS = 5;

	/**
	 * Lockout duration in seconds (15 minutes).
	 *
	 * @var int
	 */
	const LOCKOUT_DURATION = 900;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register authentication REST API routes with standard schema args.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_routes() {
		// Register endpoint.
		register_rest_route(
			'ura/v1',
			'/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_user' ),
				'permission_callback' => '__return_true',
				'args'                => $this->get_register_args(),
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
				'args'                => $this->get_login_args(),
			)
		);
		// Forgot password endpoint.
		register_rest_route(
			'ura/v1',
			'/forgot-password',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'forgot_password' ),
				'permission_callback' => '__return_true',
				'args'                => => $this->get_forgot_args(),
			)
		);
		}

	/**
	 * Define schema arguments for /register route.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	private function get_register_args() {
		return array(
			'username'   => array(
				'required'          => true,
				'type'              => 'string',
				'description'       => __( 'Unique username for the account.', 'ultimate-rest-api-manager' ),
				'sanitize_callback' => function ( $value ) {
					return sanitize_user( $value, true );
				},
				'validate_callback' => function ( $value ) {
					return ! empty( $value ) && validate_username( $value );
				},
			),
			'email'      => array(
				'required'          => true,
				'type'              => 'string',
				'format'            => 'email',
				'description'       => __( 'Valid email address.', 'ultimate-rest-api-manager' ),
				'sanitize_callback' => 'sanitize_email',
				'validate_callback' => 'is_email',
			),
			'password'   => array(
				'required'          => true,
				'type'              => 'string',
				'description'       => __( 'Strong password (min 8 chars, upper, lower, number, special).', 'ultimate-rest-api-manager' ),
				'validate_callback' => array( $this, 'validate_strong_password' ),
			),
			'first_name' => array(
				'required'          => false,
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'last_name'  => array(
				'required'          => false,
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);
	}

	/**
	 * Define schema arguments for /login route.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	private function get_login_args() {
		return array(
			'username' => array(
				'required'          => true,
				'type'              => 'string',
				'description'       => __( 'Username or email address.', 'ultimate-rest-api-manager' ),
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => function ( $value ) {
					return ! empty( trim( $value ) );
				},
			),
			'password' => array(
				'required'          => true,
				'type'              => 'string',
				'description'       => __( 'User account password.', 'ultimate-rest-api-manager' ),
				'validate_callback' => function ( $value ) {
					return is_string( $value ) && ! empty( $value );
				},
			),
		);
	}
    /**
	 * Define schema arguments for /forgot-password route.
	 *
	 * @since 1.0.0
	 * @return array
	 */
    private function get_forgot_args() {
		return array(
			'email' => array(
						'required'          => true,
						'type'              => 'string',
						'format'            => 'email',
						'description'       => __( 'Registered email address.', 'ultimate-rest-api-manager' ),
						'sanitize_callback' => 'sanitize_email',
						'validate_callback' => 'is_email',
					),
		);
	}

	/**
	 * Validate password complexity rules.
	 *
	 * @since 1.0.0
	 * @param mixed $password Password input.
	 * @return bool|WP_Error
	 */
	public function validate_strong_password( $password ) {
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

		return true;
	}

	/**
	 * Register a new WordPress user.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_user( $request ) {
		// Rate limit check for registration spam protection.
		$rate_limit = $this->check_rate_limit( 'register', 3, HOUR_IN_SECONDS );
		if ( is_wp_error( $rate_limit ) ) {
			return $rate_limit;
		}

		$username   = $request->get_param( 'username' );
		$email      = $request->get_param( 'email' );
		$password   = $request->get_param( 'password' );
		$first_name = $request->get_param( 'first_name' );
		$last_name  = $request->get_param( 'last_name' );

		if ( username_exists( $username ) ) {
			return new WP_Error(
				'username_exists',
				__( 'Username already exists.', 'ultimate-rest-api-manager' ),
				array( 'status' => 409 )
			);
		}

		if ( email_exists( $email ) ) {
			return new WP_Error(
				'email_exists',
				__( 'Email already exists.', 'ultimate-rest-api-manager' ),
				array( 'status' => 409 )
			);
		}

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

		// Record successful registration attempt against IP limit.
		$this->increment_rate_limit( 'register', HOUR_IN_SECONDS );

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
	 * Authenticate user and generate API token with brute-force protection.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function login_user( $request ) {
		// Check if IP is temporarily locked out due to too many failed attempts.
		$rate_limit = $this->check_rate_limit( 'login', self::MAX_LOGIN_ATTEMPTS, self::LOCKOUT_DURATION );
		if ( is_wp_error( $rate_limit ) ) {
			return $rate_limit;
		}

		$username = $request->get_param( 'username' );
		$password = $request->get_param( 'password' );

		$user = wp_authenticate( $username, $password );

		if ( is_wp_error( $user ) ) {
			// Increment failed login counter for this IP.
			$attempts  = $this->increment_rate_limit( 'login', self::LOCKOUT_DURATION );
			$remaining = max( 0, self::MAX_LOGIN_ATTEMPTS - $attempts );

			return new WP_Error(
				'invalid_credentials',
				sprintf(
					/* translators: %d: remaining login attempts */
					__( 'Invalid username/email or password. %d attempts remaining.', 'ultimate-rest-api-manager' ),
					$remaining
				),
				array( 'status' => 401 )
			);
		}

		// Clear failed login attempts on successful login.
		$this->reset_rate_limit( 'login' );

		// Generate a cryptographically secure token.
		$token = bin2hex( random_bytes( 32 ) );

		update_user_meta( $user->ID, '_ura_api_token', hash( 'sha256', $token ) );
		update_user_meta( $user->ID, '_ura_token_expires', time() + ( DAY_IN_SECONDS * 7 ) );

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


	/**
	 * Handle forgot password request and generate password reset key.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function forgot_password( $request ) {
		$email = $request->get_param( 'email' );
		$user  = get_user_by( 'email', $email );

		// Security: Return generic 200 message even if email does not exist (prevents email enumeration).
		if ( ! $user ) {
			return new WP_REST_Response(
				array(
					'success' => true,
					'message' => __( 'If an account with that email exists, a password reset key has been sent.', 'ultimate-rest-api-manager' ),
				),
				200
			);
		}

		// Generate WordPress core password reset key.
		$reset_key = get_password_reset_key( $user );

		if ( is_wp_error( $reset_key ) ) {
			return new WP_Error(
				'reset_key_failed',
				__( 'Unable to generate password reset key. Please try again later.', 'ultimate-rest-api-manager' ),
				array( 'status' => 500 )
			);
		}

		// Prepare email with reset key and username.
		$subject = sprintf(
			/* translators: %s: Site name */
			__( '[%s] Password Reset Request', 'ultimate-rest-api-manager' ),
			wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES )
		);

		$message  = sprintf(
			/* translators: %s: User display name */
			__( 'Hi %s,', 'ultimate-rest-api-manager' ),
			$user->display_name
		) . "\r\n\r\n";
		$message .= __( 'We received a request to reset your password. Use the details below to reset your password:', 'ultimate-rest-api-manager' ) . "\r\n\r\n";
		$message .= sprintf( 'Username: %s', $user->user_login ) . "\r\n";
		$message .= sprintf( 'Reset Key: %s', $reset_key ) . "\r\n\r\n";
		$message .= __( 'If you did not request this, please ignore this email.', 'ultimate-rest-api-manager' ) . "\r\n";

		wp_mail( $user->user_email, $subject, $message );

		$response_data = array(
			'success' => true,
			'message' => __( 'If an account with that email exists, a password reset key has been sent.', 'ultimate-rest-api-manager' ),
		);

		return new WP_REST_Response( $response_data, 200 );
	}

	/**
	 * Check if current client IP has exceeded the rate limit for an action.
	 *
	 * @since 1.0.0
	 * @param string $action   Action identifier (e.g., 'login', 'register').
	 * @param int    $max_hits Maximum allowed attempts.
	 * @param int    $window   Time window in seconds.
	 * @return true|WP_Error
	 */
	private function check_rate_limit( $action, $max_hits, $window ) {
		$transient_key = $this->get_rate_limit_key( $action );
		$attempts      = absint( get_transient( $transient_key ) );

		if ( $attempts >= $max_hits ) {
			return new WP_Error(
				'too_many_requests',
				sprintf(
					/* translators: %d: lockout duration in minutes */
					__( 'Too many attempts. Please try again after %d minutes.', 'ultimate-rest-api-manager' ),
					ceil( $window / 60 )
				),
				array( 'status' => 429 )
			);
		}

		return true;
	}

	/**
	 * Increment the attempt counter for current client IP.
	 *
	 * @since 1.0.0
	 * @param string $action Action identifier.
	 * @param int    $window Time window in seconds.
	 * @return int Updated attempt count.
	 */
	private function increment_rate_limit( $action, $window ) {
		$transient_key = $this->get_rate_limit_key( $action );
		$attempts      = absint( get_transient( $transient_key ) ) + 1;

		set_transient( $transient_key, $attempts, $window );

		return $attempts;
	}

	/**
	 * Reset the attempt counter for current client IP.
	 *
	 * @since 1.0.0
	 * @param string $action Action identifier.
	 * @return void
	 */
	private function reset_rate_limit( $action ) {
		delete_transient( $this->get_rate_limit_key( $action ) );
	}

	/**
	 * Generate a unique, privacy-safe transient key based on action and client IP.
	 *
	 * @since 1.0.0
	 * @param string $action Action identifier.
	 * @return string
	 */
	private function get_rate_limit_key( $action ) {
		$ip = '0.0.0.0';

		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$raw_ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
			if ( filter_var( $raw_ip, FILTER_VALIDATE_IP ) ) {
				$ip = $raw_ip;
			}
		}

		return 'ura_rl_' . sanitize_key( $action ) . '_' . md5( $ip );
	}
}