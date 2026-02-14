<?php
/**
 * Register Custom Post Type for Contact Submissions
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class WSC_Post_Type {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
    }

    /**
     * Register 'wsc_submission' custom post type
     */
    public function register_post_type() {
        $labels = array(
            'name'               => 'Contact Submissions',
            'singular_name'      => 'Submission',
            'menu_name'          => 'Contact Forms',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Submission',
            'edit_item'          => 'Edit Submission',
            'new_item'           => 'New Submission',
            'view_item'          => 'View Submission',
            'search_items'       => 'Search Submissions',
            'not_found'          => 'No submissions found',
            'not_found_in_trash' => 'No submissions found in Trash',
        );

        $args = array(
            'labels'              => $labels,
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => false, // We use a custom admin menu
            'capability_type'     => 'post',
            'hierarchical'        => false,
            'supports'            => array( 'title' ),
            'has_archive'         => false,
            'rewrite'             => false,
        );

        register_post_type( 'wsc_submission', $args );
    }
}
