
<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function msc_send_credentials_email( $email, $password ) {
    if ( ! is_email( $email ) || empty( $password ) ) return false;

    $login_url = 'https://shop-sense-smart-chatbot-frontend.vercel.app/login';
    $subject = 'Your Shop Sense AI Account';
    $message = "Login details:\nEmail: $email\nPassword: $password\n\nLogin: $login_url";
    return wp_mail( $email, $subject, $message );
}
