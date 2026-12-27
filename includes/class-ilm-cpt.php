<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles Custom Post Type Registrations.
 */
class Cpt {

    public function init() {
        add_action( 'init', array( $this, 'register_cpts' ) );
    }

    /**
     * Register Trip Packages, Destinations, and Hotels CPTs.
     * We use the exact same slugs as the existing site to seamlessly take ownership.
     */
    public function register_cpts() {
        
        // 1. Trip Packages
        $trip_labels = array(
            'name'               => _x( 'Trip Packages', 'post type general name', 'ilm-trip-manager' ),
            'singular_name'      => _x( 'Trip Package', 'post type singular name', 'ilm-trip-manager' ),
            'menu_name'          => _x( 'ILM Tours', 'admin menu', 'ilm-trip-manager' ),
            'name_admin_bar'     => _x( 'Trip Package', 'add new on admin bar', 'ilm-trip-manager' ),
            'add_new'            => _x( 'Add New', 'trip package', 'ilm-trip-manager' ),
            'add_new_item'       => __( 'Add New Trip Package', 'ilm-trip-manager' ),
            'new_item'           => __( 'New Trip Package', 'ilm-trip-manager' ),
            'edit_item'          => __( 'Edit Trip Package', 'ilm-trip-manager' ),
            'view_item'          => __( 'View Trip Package', 'ilm-trip-manager' ),
            'all_items'          => __( 'All Trips', 'ilm-trip-manager' ),
            'search_items'       => __( 'Search Trips', 'ilm-trip-manager' ),
            'parent_item_colon'  => __( 'Parent Trips:', 'ilm-trip-manager' ),
            'not_found'          => __( 'No trips found.', 'ilm-trip-manager' ),
            'not_found_in_trash' => __( 'No trips found in Trash.', 'ilm-trip-manager' )
        );

        $trip_args = array(
            'labels'             => $trip_labels,
            'description'        => __( 'Description.', 'ilm-trip-manager' ),
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'menu_icon'          => 'dashicons-airplane',
            'query_var'          => true,
            'rewrite'            => array( 'slug' => 'trip-packages' ),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 20,
            'supports'           => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments' ),
            'show_in_rest'       => true,
        );

        register_post_type( 'trip-packages', $trip_args );

        // 2. Destinations
        $dest_labels = array(
            'name'               => _x( 'Destinations', 'post type general name', 'ilm-trip-manager' ),
            'singular_name'      => _x( 'Destination', 'post type singular name', 'ilm-trip-manager' ),
            'menu_name'          => _x( 'Destinations', 'admin menu', 'ilm-trip-manager' ),
            'all_items'          => __( 'All Destinations', 'ilm-trip-manager' ),
            'add_new_item'       => __( 'Add New Destination', 'ilm-trip-manager' ),
        );

        $dest_args = array(
            'labels'             => $dest_labels,
            'public'             => true,
            'show_ui'            => true,
            'show_in_menu'       => 'edit.php?post_type=trip-packages', // Add under ILM Tours
            'rewrite'            => array( 'slug' => 'destination' ),
            'supports'           => array( 'title', 'editor', 'thumbnail' ),
            'show_in_rest'       => true,
        );

        register_post_type( 'destination', $dest_args );

        // 3. Hotels
        $hotel_labels = array(
            'name'               => _x( 'Hotels', 'post type general name', 'ilm-trip-manager' ),
            'singular_name'      => _x( 'Hotel', 'post type singular name', 'ilm-trip-manager' ),
            'menu_name'          => _x( 'Hotels', 'admin menu', 'ilm-trip-manager' ),
            'all_items'          => __( 'All Hotels', 'ilm-trip-manager' ),
            'add_new_item'       => __( 'Add New Hotel', 'ilm-trip-manager' ),
        );

        $hotel_args = array(
            'labels'             => $hotel_labels,
            'public'             => true,
            'show_ui'            => true,
            'show_in_menu'       => 'edit.php?post_type=trip-packages', // Add under ILM Tours
            'rewrite'            => array( 'slug' => 'hotel' ),
            'supports'           => array( 'title', 'editor', 'thumbnail' ),
            'show_in_rest'       => true,
        );

        register_post_type( 'hotel', $hotel_args );
    }
}
