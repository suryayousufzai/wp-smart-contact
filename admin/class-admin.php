<?php
/**
 * Admin Dashboard — Submissions list + Settings page
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class WSC_Admin {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',            array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_init',            array( $this, 'register_settings' ) );
        add_action( 'admin_post_wsc_mark_read', array( $this, 'mark_as_read' ) );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'wsc-' ) === false ) return;

        wp_enqueue_style(
            'wsc-admin',
            WSC_PLUGIN_URL . 'assets/admin.css',
            array(),
            WSC_VERSION
        );
    }

    /**
     * Register admin menu
     */
    public function register_menu() {
        add_menu_page(
            'WP Smart Contact',
            'Smart Contact',
            'manage_options',
            'wsc-submissions',
            array( $this, 'render_submissions_page' ),
            'dashicons-email-alt',
            30
        );

        add_submenu_page(
            'wsc-submissions',
            'Submissions',
            'Submissions',
            'manage_options',
            'wsc-submissions',
            array( $this, 'render_submissions_page' )
        );

        add_submenu_page(
            'wsc-submissions',
            'Settings',
            'Settings',
            'manage_options',
            'wsc-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting( 'wsc_settings_group', 'wsc_settings', array(
            'sanitize_callback' => array( $this, 'sanitize_settings' ),
        ) );
    }

    public function sanitize_settings( $input ) {
        return array(
            'notification_email' => sanitize_email( $input['notification_email'] ?? '' ),
            'success_message'    => sanitize_text_field( $input['success_message'] ?? '' ),
            'enable_email'       => ! empty( $input['enable_email'] ) ? '1' : '0',
        );
    }

    /**
     * Submissions list page
     */
    public function render_submissions_page() {
        // Single submission view
        if ( isset( $_GET['id'] ) ) {
            $this->render_single_submission( intval( $_GET['id'] ) );
            return;
        }

        // Get all submissions
        $submissions = get_posts( array(
            'post_type'      => 'wsc_submission',
            'posts_per_page' => 50,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $unread_count = count( array_filter( $submissions, function( $p ) {
            return get_post_meta( $p->ID, '_wsc_status', true ) === 'unread';
        } ) );
        ?>
        <div class="wrap wsc-wrap">
            <h1 class="wsc-page-title">
                📬 Contact Submissions
                <?php if ( $unread_count > 0 ) : ?>
                    <span class="wsc-badge"><?php echo $unread_count; ?> new</span>
                <?php endif; ?>
            </h1>

            <?php if ( empty( $submissions ) ) : ?>
                <div class="wsc-empty">
                    <div class="wsc-empty-icon">📭</div>
                    <p>No submissions yet. Add <code>[smart_contact]</code> to any page to get started.</p>
                </div>
            <?php else : ?>
                <table class="wsc-table wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width:30px"></th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $submissions as $sub ) :
                            $name    = get_post_meta( $sub->ID, '_wsc_name',    true );
                            $email   = get_post_meta( $sub->ID, '_wsc_email',   true );
                            $subject = get_post_meta( $sub->ID, '_wsc_subject', true );
                            $status  = get_post_meta( $sub->ID, '_wsc_status',  true );
                            $is_new  = ( $status === 'unread' );
                        ?>
                        <tr class="<?php echo $is_new ? 'wsc-row-unread' : ''; ?>">
                            <td><?php echo $is_new ? '<span class="wsc-dot"></span>' : ''; ?></td>
                            <td><strong><?php echo esc_html( $name ); ?></strong></td>
                            <td><?php echo esc_html( $email ); ?></td>
                            <td><?php echo esc_html( $subject ); ?></td>
                            <td><?php echo get_the_date( 'M j, Y g:i a', $sub ); ?></td>
                            <td>
                                <a href="<?php echo admin_url( "admin.php?page=wsc-submissions&id={$sub->ID}" ); ?>"
                                   class="button button-small">View</a>
                                <a href="<?php echo get_delete_post_link( $sub->ID ); ?>"
                                   class="button button-small wsc-btn-delete"
                                   onclick="return confirm('Delete this submission?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="wsc-total">Total: <strong><?php echo count( $submissions ); ?></strong> submissions</p>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Single submission detail view
     */
    private function render_single_submission( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== 'wsc_submission' ) {
            echo '<div class="wrap"><p>Submission not found.</p></div>';
            return;
        }

        // Mark as read
        update_post_meta( $post_id, '_wsc_status', 'read' );

        $name    = get_post_meta( $post_id, '_wsc_name',    true );
        $email   = get_post_meta( $post_id, '_wsc_email',   true );
        $subject = get_post_meta( $post_id, '_wsc_subject', true );
        $message = get_post_meta( $post_id, '_wsc_message', true );
        $ip      = get_post_meta( $post_id, '_wsc_ip',      true );
        ?>
        <div class="wrap wsc-wrap">
            <h1 class="wsc-page-title">📨 Submission Detail</h1>
            <a href="<?php echo admin_url( 'admin.php?page=wsc-submissions' ); ?>"
               class="button" style="margin-bottom:20px;">← Back to all submissions</a>

            <div class="wsc-detail-card">
                <div class="wsc-detail-row">
                    <span class="wsc-detail-label">From</span>
                    <span class="wsc-detail-value"><strong><?php echo esc_html( $name ); ?></strong></span>
                </div>
                <div class="wsc-detail-row">
                    <span class="wsc-detail-label">Email</span>
                    <span class="wsc-detail-value">
                        <a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
                    </span>
                </div>
                <div class="wsc-detail-row">
                    <span class="wsc-detail-label">Subject</span>
                    <span class="wsc-detail-value"><?php echo esc_html( $subject ); ?></span>
                </div>
                <div class="wsc-detail-row">
                    <span class="wsc-detail-label">Date</span>
                    <span class="wsc-detail-value"><?php echo get_the_date( 'F j, Y \a\t g:i a', $post ); ?></span>
                </div>
                <div class="wsc-detail-row">
                    <span class="wsc-detail-label">IP Address</span>
                    <span class="wsc-detail-value"><?php echo esc_html( $ip ); ?></span>
                </div>
                <div class="wsc-detail-row wsc-detail-message">
                    <span class="wsc-detail-label">Message</span>
                    <div class="wsc-message-body"><?php echo nl2br( esc_html( $message ) ); ?></div>
                </div>
            </div>

            <div style="margin-top:20px;">
                <a href="mailto:<?php echo esc_attr( $email ); ?>?subject=Re: <?php echo esc_attr( $subject ); ?>"
                   class="button button-primary">✉ Reply via Email</a>
                <a href="<?php echo get_delete_post_link( $post_id ); ?>"
                   class="button wsc-btn-delete" style="margin-left:8px;"
                   onclick="return confirm('Delete this submission?')">🗑 Delete</a>
            </div>
        </div>
        <?php
    }

    /**
     * Settings page
     */
    public function render_settings_page() {
        $settings = get_option( 'wsc_settings', array() );
        ?>
        <div class="wrap wsc-wrap">
            <h1 class="wsc-page-title">⚙️ Plugin Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'wsc_settings_group' ); ?>
                <div class="wsc-settings-card">
                    <table class="form-table">
                        <tr>
                            <th><label for="notification_email">Notification Email</label></th>
                            <td>
                                <input type="email" name="wsc_settings[notification_email]"
                                       id="notification_email"
                                       value="<?php echo esc_attr( $settings['notification_email'] ?? get_option( 'admin_email' ) ); ?>"
                                       class="regular-text">
                                <p class="description">Where to send new submission notifications.</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="enable_email">Email Notifications</label></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="wsc_settings[enable_email]"
                                           id="enable_email" value="1"
                                           <?php checked( $settings['enable_email'] ?? '1', '1' ); ?>>
                                    Send email notification on new submission
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="success_message">Success Message</label></th>
                            <td>
                                <input type="text" name="wsc_settings[success_message]"
                                       id="success_message"
                                       value="<?php echo esc_attr( $settings['success_message'] ?? 'Thank you! Your message has been sent.' ); ?>"
                                       class="large-text">
                                <p class="description">Message shown to user after successful submission.</p>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button( 'Save Settings' ); ?>
                </div>

                <div class="wsc-shortcode-info">
                    <h3>📋 How to Use</h3>
                    <p>Add this shortcode to any page or post:</p>
                    <code>[smart_contact]</code>
                    <p style="margin-top:12px;">With custom title:</p>
                    <code>[smart_contact title="Contact Our Team"]</code>
                    <p style="margin-top:12px;">Without subject field:</p>
                    <code>[smart_contact show_subject="no"]</code>
                </div>
            </form>
        </div>
        <?php
    }

    public function mark_as_read() {
        check_admin_referer( 'wsc_mark_read' );
        $id = intval( $_GET['id'] ?? 0 );
        if ( $id ) update_post_meta( $id, '_wsc_status', 'read' );
        wp_redirect( admin_url( "admin.php?page=wsc-submissions&id={$id}" ) );
        exit;
    }
}
