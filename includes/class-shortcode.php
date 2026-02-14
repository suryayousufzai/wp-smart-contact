<?php
/**
 * Registers and renders the [smart_contact] shortcode
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class WSC_Shortcode {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_shortcode( 'smart_contact', array( $this, 'render_form' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Enqueue front-end CSS and JS
     */
    public function enqueue_assets() {
        wp_enqueue_style(
            'wsc-frontend',
            WSC_PLUGIN_URL . 'assets/frontend.css',
            array(),
            WSC_VERSION
        );
        wp_enqueue_script(
            'wsc-frontend',
            WSC_PLUGIN_URL . 'assets/frontend.js',
            array( 'jquery' ),
            WSC_VERSION,
            true
        );

        // Pass AJAX URL and nonce to JavaScript
        wp_localize_script( 'wsc-frontend', 'wscData', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'wsc_nonce' ),
        ) );
    }

    /**
     * Render the contact form HTML
     */
    public function render_form( $atts ) {
        $atts = shortcode_atts( array(
            'title'       => 'Send Us a Message',
            'show_subject' => 'yes',
        ), $atts, 'smart_contact' );

        ob_start();
        ?>
        <div class="wsc-form-wrap">
            <?php if ( $atts['title'] ) : ?>
                <h3 class="wsc-form-title"><?php echo esc_html( $atts['title'] ); ?></h3>
            <?php endif; ?>

            <div class="wsc-message wsc-success" style="display:none;"></div>
            <div class="wsc-message wsc-error"   style="display:none;"></div>

            <form class="wsc-form" id="wsc-contact-form" novalidate>
                <?php wp_nonce_field( 'wsc_nonce', 'wsc_nonce_field' ); ?>

                <div class="wsc-field-group">
                    <label for="wsc_name">Full Name <span class="wsc-required">*</span></label>
                    <input type="text" id="wsc_name" name="wsc_name" placeholder="Your full name" required>
                </div>

                <div class="wsc-field-group">
                    <label for="wsc_email">Email Address <span class="wsc-required">*</span></label>
                    <input type="email" id="wsc_email" name="wsc_email" placeholder="your@email.com" required>
                </div>

                <?php if ( 'yes' === $atts['show_subject'] ) : ?>
                <div class="wsc-field-group">
                    <label for="wsc_subject">Subject <span class="wsc-required">*</span></label>
                    <input type="text" id="wsc_subject" name="wsc_subject" placeholder="How can we help?" required>
                </div>
                <?php endif; ?>

                <div class="wsc-field-group">
                    <label for="wsc_message">Message <span class="wsc-required">*</span></label>
                    <textarea id="wsc_message" name="wsc_message" rows="6" placeholder="Write your message here..." required></textarea>
                </div>

                <button type="submit" class="wsc-submit-btn">
                    <span class="wsc-btn-text">Send Message</span>
                    <span class="wsc-btn-loading" style="display:none;">Sending...</span>
                </button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}
