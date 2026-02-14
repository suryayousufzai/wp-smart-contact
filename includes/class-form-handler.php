<?php
/**
 * Handles form submissions, validation, sanitization, and saving
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class WSC_Form_Handler {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_wsc_submit',        array( $this, 'handle_submission' ) );
        add_action( 'wp_ajax_nopriv_wsc_submit', array( $this, 'handle_submission' ) );
    }

    /**
     * Handle AJAX form submission
     */
    public function handle_submission() {
        // 1. Verify nonce for security
        if ( ! check_ajax_referer( 'wsc_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed. Please refresh the page.' ) );
        }

        // 2. Sanitize and validate inputs
        $name    = sanitize_text_field( $_POST['wsc_name'] ?? '' );
        $email   = sanitize_email( $_POST['wsc_email'] ?? '' );
        $subject = sanitize_text_field( $_POST['wsc_subject'] ?? '' );
        $message = sanitize_textarea_field( $_POST['wsc_message'] ?? '' );

        $errors = array();

        if ( empty( $name ) ) {
            $errors[] = 'Name is required.';
        }
        if ( empty( $email ) || ! is_email( $email ) ) {
            $errors[] = 'A valid email address is required.';
        }
        if ( empty( $subject ) ) {
            $errors[] = 'Subject is required.';
        }
        if ( empty( $message ) || strlen( $message ) < 10 ) {
            $errors[] = 'Message must be at least 10 characters.';
        }

        if ( ! empty( $errors ) ) {
            wp_send_json_error( array( 'message' => implode( ' ', $errors ) ) );
        }

        // 3. Save to custom post type
        $post_id = wp_insert_post( array(
            'post_title'  => sprintf( 'From %s — %s', $name, $subject ),
            'post_status' => 'publish',
            'post_type'   => 'wsc_submission',
        ) );

        if ( is_wp_error( $post_id ) ) {
            wp_send_json_error( array( 'message' => 'Could not save submission. Please try again.' ) );
        }

        // 4. Save meta fields
        update_post_meta( $post_id, '_wsc_name',    $name );
        update_post_meta( $post_id, '_wsc_email',   $email );
        update_post_meta( $post_id, '_wsc_subject', $subject );
        update_post_meta( $post_id, '_wsc_message', $message );
        update_post_meta( $post_id, '_wsc_ip',      $_SERVER['REMOTE_ADDR'] ?? '' );
        update_post_meta( $post_id, '_wsc_status',  'unread' );

        // 5. Send email notification
        $settings = get_option( 'wsc_settings', array() );

        if ( ! empty( $settings['enable_email'] ) ) {
            $this->send_notification( $post_id, $name, $email, $subject, $message, $settings );
        }

        // 6. Return success
        $success_msg = $settings['success_message'] ?? 'Thank you! Your message has been received.';
        wp_send_json_success( array( 'message' => $success_msg ) );
    }

    /**
     * Send admin email notification
     */
    private function send_notification( $post_id, $name, $email, $subject, $message, $settings ) {
        $to      = $settings['notification_email'] ?? get_option( 'admin_email' );
        $subject = sprintf( '[%s] New Contact: %s', get_bloginfo( 'name' ), $subject );

        $body  = "You have a new contact form submission.\n\n";
        $body .= "Name:    {$name}\n";
        $body .= "Email:   {$email}\n";
        $body .= "Subject: {$subject}\n\n";
        $body .= "Message:\n{$message}\n\n";
        $body .= "View in dashboard: " . admin_url( "admin.php?page=wsc-submissions&id={$post_id}" );

        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
            "Reply-To: {$name} <{$email}>",
        );

        wp_mail( $to, $subject, $body, $headers );
    }
}
