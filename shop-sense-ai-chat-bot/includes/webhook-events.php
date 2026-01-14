<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/* ======================================================
   COMMON WEBHOOK SENDER
====================================================== */
function msc_send_webhook_event( $event, $entity_id ) {

    $store_id = get_option( 'msc_store_id' );
    $api_key  = get_option( 'msc_store_api_key' );

    if ( empty( $store_id ) || empty( $api_key ) ) {
        msc_log( "SKIP {$event} – missing store_id / api_key" );
        return;
    }

    $payload = [
        'event'     => $event,
        'entity_id' => (int) $entity_id, // order_id OR user_id
        'store_id'  => $store_id,
    ];

    // msc_log( 'PAYLOAD : ' . wp_json_encode( $payload ) );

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

/* ======================================================
   PRODUCT EVENTS
====================================================== */

// Product create / update
add_action( 'save_post_product', function ( $post_id, $post ) {

    if ( wp_is_post_revision( $post_id ) ) return;
    if ( $post->post_status !== 'publish' ) return;

    // msc_log( "HOOK product.updated | product_id={$post_id}" );
    msc_send_webhook_event( 'product.updated', $post_id );

}, 10, 2 );

// Product delete
add_action( 'before_delete_post', function ( $post_id ) {

    if ( get_post_type( $post_id ) !== 'product' ) return;

    // msc_log( "HOOK product.deleted | product_id={$post_id}" );
    msc_send_webhook_event( 'product.deleted', $post_id );
});

/* ======================================================
   CUSTOMER EVENTS
====================================================== */

/**
 * Customer created manually (Admin → Users)
 */
add_action( 'user_register', function ( $user_id ) {

    $user = get_userdata( $user_id );
    if ( ! $user ) return;

    if ( ! in_array( 'customer', (array) $user->roles, true ) ) {
        return;
    }

    // msc_log( "HOOK customer.created | user_id={$user_id}" );
    msc_send_webhook_event( 'customer.created', $user_id );

});

/**
 * Customer updated
 */
add_action( 'profile_update', function ( $user_id, $old_user_data ) {

    $user = get_userdata( $user_id );
    if ( ! $user ) return;

    if ( ! in_array( 'customer', (array) $user->roles, true ) ) {
        return;
    }

    // msc_log( "HOOK customer.updated | user_id={$user_id}" );
    msc_send_webhook_event( 'customer.updated', $user_id );

}, 10, 2 );

/**
 * Customer deleted
 */
add_action( 'delete_user', function ( $user_id ) {

    $user = get_userdata( $user_id );
    if ( ! $user ) return;

    if ( ! in_array( 'customer', (array) $user->roles, true ) ) {
        return;
    }

    // msc_log( "HOOK customer.deleted | user_id={$user_id}" );
    msc_send_webhook_event( 'customer.deleted', $user_id );
});

/* ======================================================
   ORDER EVENTS (MAIN PART)
====================================================== */

/**
 * ✅ ORDER CREATED
 * Fires ONCE when payment succeeds
 */
// add_action( 'woocommerce_payment_complete', function ( $order_id ) {

//     if ( ! $order_id ) return;

//     msc_log( "HOOK order.created (payment_complete) | order_id={$order_id}" );
//     msc_send_webhook_event( 'order.created', $order_id );

// });

/**
 * ✅ ORDER UPDATED
 * Fires ONLY when status changes
 */
add_action(
    'woocommerce_order_status_changed',
    function ( $order_id, $old_status, $new_status ) {

        if ( $old_status === $new_status ) {
            return;
        }

        // msc_log(
        //     "HOOK order.updated | order_id={$order_id} | {$old_status} → {$new_status}"
        // );

        msc_send_webhook_event( 'order.updated', $order_id );
    },
    10,
    3
);

add_action( 'woocommerce_trash_order', function ( $order_id ) {

    // msc_log( "HOOK woocommerce_trash_order | order_id={$order_id}" );

    msc_send_webhook_event( 'order.deleted', $order_id );

});
