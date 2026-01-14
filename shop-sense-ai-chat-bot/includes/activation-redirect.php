<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_init', function () {
    if ( ! get_transient( 'msc_do_redirect' ) ) {
        return;
    }
    delete_transient( 'msc_do_redirect' );
    wp_safe_redirect('https://shop-sense-smart-chatbot-frontend.vercel.app/login');
    exit;
});
