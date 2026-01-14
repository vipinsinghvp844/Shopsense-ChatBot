<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_notices', function () {

    if ( isset( $_GET['activate'] ) ) return;
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( class_exists( 'WooCommerce' ) ) return;

    echo '<div class="notice notice-warning"><p><strong>Shop Sense AI:</strong> WooCommerce is required to complete store setup.</p></div>';
});