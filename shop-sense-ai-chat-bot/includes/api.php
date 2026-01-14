<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Internal debug logger
 * - Logs only when WP_DEBUG = true
 * - No sensitive data
 */
function msc_log( $message ) {
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( '[MSC Plugin] ' . $message );
    }
}

/* ======================================================
   REGISTER USER
   - Always try
   - Status code decides flow
====================================================== */
function msc_register_user( $email, $password, $full_name, $company_name ) {

    $response = wp_remote_post(
        'https://homeomorphous-strangledly-sherman.ngrok-free.dev/auth/register',
        [
            'timeout' => 20,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode( [
                'email'        => $email,
                'password'     => $password,
                'full_name'    => $full_name,
                'company_name' => $company_name,
            ] ),
        ]
    );

    if ( is_wp_error( $response ) ) {
        return new WP_Error(
            'signup_failed',
            $response->get_error_message()
        );
    }

    $status = wp_remote_retrieve_response_code( $response );
    $body   = json_decode( wp_remote_retrieve_body( $response ), true );

    return [
        'status' => (int) $status,
        'body'   => $body,
    ];
}

/* ======================================================
   LOGIN USER
   - Used ONLY for new user
   - Returns token (NOT STORED)
====================================================== */
function msc_login_user( $email, $password ) {

    $response = wp_remote_post(
        'https://homeomorphous-strangledly-sherman.ngrok-free.dev/auth/login',
        [
            'timeout' => 20,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode( [
                'email'    => $email,
                'password' => $password,
            ] ),
        ]
    );

    if ( is_wp_error( $response ) ) {
        return new WP_Error(
            'login_failed',
            $response->get_error_message()
        );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( empty( $body['access_token'] ) ) {
        return new WP_Error(
            'login_failed',
            'Access token not received'
        );
    }

    return [
        'access_token' => sanitize_text_field( $body['access_token'] ),
        'token_type'   => $body['token_type'] ?? 'bearer',
    ];
}

/**
 * REGISTER STORE WITH BACKEND
 * - Uses WooCommerce keys
 * - Token comes from login API
 */

function msc_register_store_with_backend_direct( $token ) {

    if ( ! class_exists( 'WooCommerce' ) ) {
        return new WP_Error( 'wc_missing', 'WooCommerce is not active' );
    }

    if ( empty( $token ) ) {
        return new WP_Error( 'store_failed', 'Missing token' );
    }

    $keys = msc_generate_wc_keys();
    if ( is_wp_error( $keys ) ) {
        return $keys;
    }

    $payload = [
        'platform'         => 'woocommerce',
        'store_url'        => home_url(),
        'store_name'       => get_bloginfo( 'name' ),
        'consumer_key'     => $keys['consumer_key'],
        'consumer_secret' => $keys['consumer_secret'],
    ];

    // msc_log( 'STORE API payload prepared' );

    $response = wp_remote_post(
        'https://homeomorphous-strangledly-sherman.ngrok-free.dev/stores',
        [
            'timeout' => 25,
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $token,
            ],
            'body' => wp_json_encode( $payload ),
        ]
    );

    if ( is_wp_error( $response ) ) {
        msc_log( 'STORE API WP_ERROR: ' . $response->get_error_message() );
        return new WP_Error( 'store_failed', $response->get_error_message() );
    }

    $code = wp_remote_retrieve_response_code( $response );
    $raw  = wp_remote_retrieve_body( $response );
    $body = json_decode( $raw, true );

    // 🔍 LOG RESPONSE (DEBUG ONLY)
    // msc_log( 'STORE API response code: ' . $code );
    // msc_log( 'STORE API raw response: ' . $raw );

    // ---- SUCCESS ----
    if ( in_array( $code, [ 200, 201 ], true ) ) {

        if ( empty( $body['id'] ) || empty( $body['store_api_key'] ) ) {
            // msc_log( 'STORE API missing fields: ' . print_r( $body, true ) );
            return new WP_Error(
                'store_failed',
                'Store API key or store ID missing in response'
            );
        }

        // ✅ SAVE FOR WEBHOOK SYSTEM
        update_option(
            'msc_store_id',
            sanitize_text_field( $body['id'] )
        );

        update_option(
            'msc_store_api_key',
            sanitize_text_field( $body['store_api_key'] )
        );

        msc_log(
            'Store registered successfully. Store ID: ' . $body['id']
        );

        return true;
    }

    // ---- ALREADY EXISTS ----
    if ( (int) $code === 409 ) {
        msc_log( 'Store already exists on backend (409)' );
        return true;
    }

    msc_log( 'STORE API failed response: ' . $raw );

    return new WP_Error(
        'store_failed',
        'Store API failed: ' . $raw
    );
}


/**
 * Generate WooCommerce API Keys (ONE TIME)
 */
function msc_generate_wc_keys() {

   if ( ! class_exists( 'WooCommerce' ) ) {
    return new WP_Error( 'wc_missing', 'WooCommerce not active' );
}


    // Already generated → reuse
    $existing = get_option( 'msc_wc_keys' );
    if ( is_array( $existing ) ) {
        return $existing;
    }

    global $wpdb;

    $description = 'Shop Sense AI Integration';
    $permissions = 'read_write';
    $user_id     = get_current_user_id();

    $consumer_key    = 'ck_' . wc_rand_hash();
    $consumer_secret = 'cs_' . wc_rand_hash();

    $wpdb->insert(
        $wpdb->prefix . 'woocommerce_api_keys',
        [
            'user_id'         => $user_id,
            'description'     => $description,
            'permissions'     => $permissions,
            'consumer_key'    => wc_api_hash( $consumer_key ),
            'consumer_secret' => $consumer_secret,
            'truncated_key'   => substr( $consumer_key, -7 ),
        ]
    );

    $keys = [
        'consumer_key'    => $consumer_key,
        'consumer_secret' => $consumer_secret,
    ];

    // ✅ ONLY store-related DB usage
    update_option( 'msc_wc_keys', $keys );

    return $keys;
}