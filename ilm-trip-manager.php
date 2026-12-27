<?php
/**
 * Plugin Name: ILM Tours Trip Management
 * Plugin URI: https://ilmtours.sg
 * Description: Centralized management for Trips, Destinations, Hotels, Registrations, and Payments for ILM Tours.
 * Version: 1.0.0
 * Author: ILM Tours
 * Text Domain: ilm-trip-manager
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define Plugin Constants
define( 'ILM_TRIP_MANAGER_VERSION', '1.0.0' );
define( 'ILM_TRIP_MANAGER_FILE', __FILE__ );
define( 'ILM_TRIP_MANAGER_PATH', plugin_dir_path( ILM_TRIP_MANAGER_FILE ) );
define( 'ILM_TRIP_MANAGER_URL', plugin_dir_url( ILM_TRIP_MANAGER_FILE ) );

/**
 * Autoloader for plugin classes.
 */
spl_autoload_register( function( $class ) {
    // Only load classes in our namespace
    if ( strpos( $class, 'IlmTours\\TripManager\\' ) !== 0 ) {
        return;
    }

    // Remove namespace prefix
    $class_name = str_replace( 'IlmTours\\TripManager\\', '', $class );
    
    // Convert to lowercase and replace underscores with dashes
    $class_name = strtolower( str_replace( '_', '-', $class_name ) );
    
    // Build path based on class prefix
    $path = ILM_TRIP_MANAGER_PATH;
    if ( strpos( $class_name, 'admin' ) !== false ) {
        $path .= 'admin/class-ilm-' . $class_name . '.php';
    } elseif ( strpos( $class_name, 'frontend' ) !== false || strpos( $class_name, 'shortcode' ) !== false ) {
        $path .= 'frontend/class-ilm-' . $class_name . '.php';
    } else {
        $path .= 'includes/class-ilm-' . $class_name . '.php';
    }

    if ( file_exists( $path ) ) {
        require_once $path;
    }
} );

/**
 * Initialize the plugin.
 */
function ilm_trip_manager_init() {
    // Initialize Core (hooks, integrations, setup)
    if ( class_exists( 'IlmTours\\TripManager\\Core' ) ) {
        $core = new IlmTours\TripManager\Core();
        $core->init();
    }
}
add_action( 'plugins_loaded', 'ilm_trip_manager_init' );

/**
 * Activation Hook
 */
register_activation_hook( __FILE__, function() {
    // Require DB class directly for activation since autoloader might not be ready
    require_once ILM_TRIP_MANAGER_PATH . 'includes/class-ilm-db.php';
    $db = new IlmTours\TripManager\Db();
    $db->create_tables();
    
    flush_rewrite_rules();
});

/**
 * Deactivation Hook
 */
register_deactivation_hook( __FILE__, function() {
    flush_rewrite_rules();
});
