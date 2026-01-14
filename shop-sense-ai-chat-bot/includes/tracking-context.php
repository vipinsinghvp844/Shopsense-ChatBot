<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function ssai_page_type() {
    if ( is_front_page() ) return 'home';
    if ( function_exists('is_product') && is_product() ) return 'product';
    if ( function_exists('is_shop') && ( is_shop() || is_product_category() ) ) return 'collection';
    if ( function_exists('is_cart') && is_cart() ) return 'cart';
    if ( function_exists('is_checkout') && is_checkout() ) return 'checkout';
    return 'other';
}

add_action( 'wp_footer', function () {

    $api_key = get_option( 'msc_store_api_key' );
    if ( empty( $api_key ) ) {
        return;
    }

    $user = wp_get_current_user();

    $context = [
        'site_url'  => site_url(),
        'page_type' => ssai_page_type(),
        'email'     => is_user_logged_in() ? $user->user_email : null,
        'api_key'   => $api_key,
    ];
    ?>
    <script>
        window.SSAI_CONTEXT = <?php echo wp_json_encode( $context ); ?>;
    </script>
    <?php
}, 5 );
