<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

register_activation_hook(
    dirname( __DIR__ ) . '/Shop-Sense-AI-Chat-Bot.php',
    'msc_on_plugin_activate'
);

function msc_on_plugin_activate() {

    if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $user = wp_get_current_user();
    $email    = sanitize_email( $user->user_email );
    $name     = sanitize_text_field( $user->display_name );
    $company  = sanitize_text_field( get_bloginfo( 'name' ) );
    $password = wp_generate_password( 12, true, true );

    $signup = msc_register_user( $email, $password, $name, $company );
    if ( is_wp_error( $signup ) ) return;

    if ( (int) $signup['status'] === 409 ) {
        set_transient( 'msc_do_redirect', 1, 60 );
        return;
    }

    $login = msc_login_user( $email, $password );
    if ( is_wp_error( $login ) || empty( $login['access_token'] ) ) return;

    $store = msc_register_store_with_backend_direct( $login['access_token'] );
    if ( is_wp_error( $store ) ) {
        if ( $store->get_error_code() === 'wc_missing' ) {
            error_log('[MSC] Redirect skipped: WooCommerce missing');
            return;
        }
        error_log('[MSC] Store create failed: ' . $store->get_error_message());
        return;
    }

    if ( function_exists( 'msc_send_credentials_email' ) ) {
        msc_send_credentials_email( $email, $password );
    }

    set_transient( 'msc_do_redirect', 1, 60 );
}