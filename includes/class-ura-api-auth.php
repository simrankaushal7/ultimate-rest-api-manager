
<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class URA_API_AUTH {

    public function __construct() {
        add_action(
            'rest_api_init',
            array( $this, 'register_route' )
        );
    }

    public function register_route() {

        register_rest_route(
            'ura/v1',
            '/register',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'create_user' ),
                'permission_callback' => '__return_true',
            )
        );
    }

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
                'Username, email and password are required.',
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
                'Invalid username.',
                array( 'status' => 400 )
            );
        }

        if ( username_exists( $username ) ) {
            return new WP_Error(
                'username_exists',
                'Username already exists.',
                array( 'status' => 409 )
            );
        }

        // Validate email.
        if ( ! is_email( $email ) ) {
            return new WP_Error(
                'invalid_email',
                'Invalid email address.',
                array( 'status' => 400 )
            );
        }

        if ( email_exists( $email ) ) {
            return new WP_Error(
                'email_exists',
                'Email already exists.',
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
                'Password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number and one special character.',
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
                'message' => 'User registered successfully.',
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

}
