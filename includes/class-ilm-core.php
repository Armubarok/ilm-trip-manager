<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 */
class Core {

    /**
     * Define the core functionality of the plugin.
     */
    public function __construct() {
    }

    /**
     * Initialize all of the hooks and functionalities.
     */
    public function init() {
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     */
    private function load_dependencies() {
        // Core dependencies are autoloaded via spl_autoload_register in the main plugin file.
        // We can initialize specific modules here.

        // Setup DB Upgrade Trigger
        if ( class_exists( 'IlmTours\\TripManager\\Db' ) ) {
            $db = new Db();
            $db->init();
        }

        // Setup CPTs
        if ( class_exists( 'IlmTours\\TripManager\\Cpt' ) ) {
            $cpt = new Cpt();
            $cpt->init();
        }

        // Setup ACF Compatibility Layer
        if ( class_exists( 'IlmTours\\TripManager\\Acf_Compat' ) ) {
            $acf_compat = new Acf_Compat();
            $acf_compat->init();
        }

        // Setup Meta Boxes
        if ( class_exists( 'IlmTours\\TripManager\\Meta' ) ) {
            $meta = new Meta();
            $meta->init();
        }

        // Setup Migration Tools
        if ( class_exists( 'IlmTours\\TripManager\\Migration' ) ) {
            $migration = new Migration();
            $migration->init();
        }
    }

    /**
     * Define the locale for this plugin for internationalization.
     */
    private function set_locale() {
        load_plugin_textdomain(
            'ilm-trip-manager',
            false,
            dirname( dirname( plugin_basename( ILM_TRIP_MANAGER_FILE ) ) ) . '/languages/'
        );
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     */
    private function define_admin_hooks() {
        if ( is_admin() && class_exists( 'IlmTours\\TripManager\\Admin' ) ) {
            $plugin_admin = new Admin();
            add_action( 'admin_menu', array( $plugin_admin, 'add_plugin_admin_menu' ) );
            add_action( 'admin_init', array( $plugin_admin, 'register_settings' ) );
        }

        if ( is_admin() && class_exists( 'IlmTours\\TripManager\\Gallery_Admin' ) ) {
            $gallery_admin = new Gallery_Admin();
            $gallery_admin->init();
        }
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     */
    private function define_public_hooks() {
        if ( class_exists( 'IlmTours\\TripManager\\Shortcodes' ) ) {
            $shortcodes = new Shortcodes();
            $shortcodes->init();
        }

        if ( class_exists( 'IlmTours\\TripManager\\Payment' ) ) {
            $payment = new Payment();
            $payment->init();
        }

        if ( class_exists( 'IlmTours\\TripManager\\Gallery' ) ) {
            $gallery = new Gallery();
            $gallery->init();
        }
    }
}
