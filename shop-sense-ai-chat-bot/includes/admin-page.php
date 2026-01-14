<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', function () {
    add_menu_page(
        'Shop Sense AI Chat Bot',
        'Shop Sense AI Chat Bot',
        'manage_options',
        'msc-dashboard',
        'msc_admin_dashboard',
        'dashicons-admin-site-alt3',
        26
    );
});

function msc_admin_dashboard() {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( isset( $_POST['msc_save_chatbot'] ) && check_admin_referer( 'msc_save_chatbot_action' ) ) {

        $allowed_tags = [
            'script' => [
                'src'     => true,
                'async'   => true,
                'defer'   => true,
                'data-id' => true,
                'type'    => true,
            ],
        ];

        $script = wp_kses(
            wp_unslash( $_POST['msc_chatbot_script'] ?? '' ),
            $allowed_tags
        );

        if ( $script ) {
            update_option( 'msc_chatbot_script', $script );
            echo '<div class="updated notice"><p>Chatbot script saved successfully.</p></div>';
        }
    }

    $chatbot_script = get_option( 'msc_chatbot_script', '' );

    echo '
    <div class="wrap">
        <h1>Shop Sense AI Chat Bot</h1>

        <p>
            <a href="https://shop-sense-smart-chatbot-frontend.vercel.app/login"
               class="button button-primary button-large" target="_blank">
               Open Dashboard
            </a>

            <a href="' . esc_url( admin_url( 'admin-post.php?action=msc_retry_store' ) ) . '"
               class="button">
               Retry Store Setup
            </a>
        </p>

        <hr>

        <h2>Chatbot Script</h2>
        <p>Paste the chatbot script exactly as provided:</p>

        <code>
        &lt;script src="https://your-app.com/script.js" data-id="XXXX" async defer&gt;&lt;/script&gt;
        </code>

        <form method="post">
            ' . wp_nonce_field( 'msc_save_chatbot_action', '_wpnonce', true, false ) . '
            <textarea name="msc_chatbot_script" rows="6"
              style="width:100%;font-family:monospace;"
              placeholder="Paste chatbot script here...">'
              . esc_textarea( $chatbot_script ) .
            '</textarea>
            <p>
                <button type="submit" name="msc_save_chatbot"
                  class="button button-primary">
                  Save Script
                </button>
            </p>
        </form>
    </div>';
}
