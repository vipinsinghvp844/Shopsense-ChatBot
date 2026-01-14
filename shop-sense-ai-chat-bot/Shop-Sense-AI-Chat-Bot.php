<?php
/**
 * Plugin Name: Shop Sense AI Chat Bot
 * Description: Securely connects WordPress with external SaaS dashboard and setup chat bot AI.
 * Version: 1.0.0
 * Author: Steves
 * License: GPL v2 or later
 * Text Domain: Shop-Sense-AI-Chat-Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ------------------------------------
   Constants
------------------------------------ */
define( 'MSC_VERSION', '1.0.0' );
define( 'MSC_DIR', plugin_dir_path( __FILE__ ) );
define( 'MSC_URL', plugin_dir_url( __FILE__ ) );

/* ------------------------------------
   Load translations
------------------------------------ */
add_action( 'plugins_loaded', function () {
    load_plugin_textdomain(
        'Shop-Sense-AI-Chat-Bot',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages'
    );
} );

add_action('wp_enqueue_scripts', function () {
    error_log('SSAI enqueue running');
    wp_enqueue_script(
        'ssai-tracker',
        plugin_dir_url(__FILE__) . 'assets/tracker.js',
        [],
        '1.0',
        false
    );
});


/* ------------------------------------
   Includes
------------------------------------ */

/**
 * Helpers & core logic
 * (Safe to load everywhere)
 */
require_once MSC_DIR . 'includes/helper.php';
// WooCommerce dependency check
require_once MSC_DIR . 'includes/activation-check.php';

require_once MSC_DIR . 'includes/api.php';

/**
 * Frontend-related (safe)
 */
    require_once MSC_DIR . 'includes/chatbot-embed.php';
    require_once MSC_DIR . 'includes/webhook-events.php';
    require_once MSC_DIR . 'includes/tracking-context.php';
    require_once MSC_DIR . 'includes/tracking-hooks.php';


/**
 * Admin-only logic
 */
if ( is_admin() ) {

    require_once MSC_DIR . 'includes/activation.php';
    require_once MSC_DIR . 'includes/admin-page.php';
    require_once MSC_DIR . 'includes/activation-redirect.php';
}

register_deactivation_hook(
    __FILE__,
    'msc_on_plugin_deactivate'
);

function msc_on_plugin_deactivate() {

    // Plugin options available rehti hain
    $store_id = get_option( 'msc_store_id' );
    $api_key  = get_option( 'msc_store_api_key' );

    if ( empty( $store_id ) || empty( $api_key ) ) {
        return;
    }

    $payload = [
        'event'     => 'app.uninstalled',
        'store_id' => $store_id,
    ];

    wp_remote_post(
        'https://homeomorphous-strangledly-sherman.ngrok-free.dev/webhooks/store-events',
        [
            'timeout'  => 5,
            'blocking' => false, 
            'headers'  => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ],
            'body' => wp_json_encode( $payload ),
        ]
    );
}

register_activation_hook(
    __FILE__,
    'msc_on_plugin_activate_event'
);

function msc_on_plugin_activate_event() {

    $store_id = get_option( 'msc_store_id' );
    $api_key  = get_option( 'msc_store_api_key' );

    // Agar store abhi create hi nahi hua
    if ( empty( $store_id ) || empty( $api_key ) ) {
        return;
    }

    $payload = [
        'event'     => 'app.installed',
        'store_id' => $store_id,
    ];

    wp_remote_post(
        'https://homeomorphous-strangledly-sherman.ngrok-free.dev/webhooks/store-events',
        [
            'timeout'  => 5,
            'blocking' => false,
            'headers'  => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ],
            'body' => wp_json_encode( $payload ),
        ]
    );
}


/* ------------------------------------
   Allow external SaaS redirect
------------------------------------ */
add_filter( 'allowed_redirect_hosts', function ( $hosts ) {
    $hosts[] = 'shop-sense-smart-chatbot-frontend.vercel.app';
    return $hosts;
} );
