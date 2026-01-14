<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* PAGE VIEW */
add_action( 'wp_footer', function () {
    ?>
    <script>
    if ( typeof ssaiTrack === "function" ) {
        ssaiTrack("page_view");
    }
    </script>
    <?php
}, 20 );

/* PRODUCT VIEW */
add_action( 'woocommerce_before_single_product', function () {
    global $product;
    if ( ! $product ) return;
    ?>
    <script>
    if ( typeof ssaiTrack === "function" ) {
        ssaiTrack("product_view", {
            product_id: "<?php echo esc_js( $product->get_id() ); ?>",
            price: "<?php echo esc_js( $product->get_price() ); ?>",
            category: "<?php echo esc_js( strip_tags( wc_get_product_category_list( $product->get_id() ) ) ); ?>"
        });
    }
    </script>
    <?php
}, 5 );

/* ADD TO CART */
add_action( 'woocommerce_add_to_cart', function ( $key, $pid ) {
    $product = wc_get_product( $pid );
    if ( ! $product ) return;
    ?>
    <script>
    if ( typeof ssaiTrack === "function" ) {
        ssaiTrack("add_to_cart", {
            product_id: "<?php echo esc_js( $pid ); ?>",
            price: "<?php echo esc_js( $product->get_price() ); ?>"
        });
    }
    </script>
    <?php
}, 10, 2 );
