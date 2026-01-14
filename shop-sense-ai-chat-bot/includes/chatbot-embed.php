<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Output chatbot script on frontend
 * - Script admin se aata hai
 * - Purely presentational
 */
add_action( 'wp_footer', 'msc_output_chatbot_script' );

function msc_output_chatbot_script() {

    // Never run in admin
    if ( is_admin() ) {
        return;
    }

    $script = get_option( 'msc_chatbot_script' );

    if ( empty( $script ) ) {
        return;
    }

    $allowed_tags = [
        'script' => [
            'src'     => true,
            'async'   => true,
            'defer'   => true,
            'data-id' => true,
            'type'    => true,
        ],
    ];

    $safe_script = wp_kses( $script, $allowed_tags );

    if ( empty( $safe_script ) ) {
        return;
    }

    // ❌ NO newline characters
    echo '<!-- Shop Sense AI Chatbot -->';
    echo $safe_script;
    echo '<!-- /Shop Sense AI Chatbot -->';
}
