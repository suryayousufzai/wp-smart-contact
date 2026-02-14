<?php
/**
 * Plugin Name: WP Smart Contact
 * Plugin URI:  https://github.com/suryayousufzai/wp-smart-contact
 * Description: A professional contact form plugin with custom post type storage, admin dashboard, and email notifications. Use shortcode [smart_contact] on any page.
 * Version:     1.0.0
 * Author:      Surya Yousufzai
 * Author URI:  https://github.com/suryayousufzai
 * License:     GPL v2 or later
 * Text Domain: wp-smart-contact
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'WSC_VERSION',     '1.0.0' );
define( 'WSC_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'WSC_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'WSC_PLUGIN_FILE', __FILE__ );

// Load includes
require_once WSC_PLUGIN_DIR . 'includes/class-post-type.php';
require_once WSC_PLUGIN_DIR . 'includes/class-form-handler.php';
require_once WSC_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once WSC_PLUGIN_DIR . 'admin/class-admin.php';

/**
 * Main Plugin Class
 */
class WP_Smart_Contact {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'plugins_loaded', array( $this, 'init' ) );
        register_activation_hook( WSC_PLUGIN_FILE,   array( $this, 'activate' ) );
        register_deactivation_hook( WSC_PLUGIN_FILE, array( $this, 'deactivate' ) );
    }

    public function init() {
        WSC_Post_Type::get_instance();
        WSC_Form_Handler::get_instance();
        WSC_Shortcode::get_instance();
        WSC_Admin::get_instance();
    }

    public function activate() {
        // Set default options on activation
        if ( ! get_option( 'wsc_settings' ) ) {
            update_option( 'wsc_settings', array(
                'notification_email' => get_option( 'admin_email' ),
                'success_message'    => 'Thank you! Your message has been sent successfully.',
                'enable_email'       => '1',
            ) );
        }
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Boot the plugin
WP_Smart_Contact::get_instance();
