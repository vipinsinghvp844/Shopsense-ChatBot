<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_post_msc_retry_store', function () {

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }

    // Simply redirect to SaaS app, backend will re-check store status
    wp_safe_redirect( 'https://shop-sense-smart-chatbot-frontend.vercel.app/login' );
    exit;
});
