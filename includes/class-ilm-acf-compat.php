<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Provides a compatibility layer so existing Elementor templates
 * (which rely on ACF field keys) can read our custom plugin data seamlessly.
 */
class Acf_Compat {

    /**
     * Map old ACF keys to new internal meta keys.
     * Only fields managed by the plugin are mapped.
     */
    private $field_map = array(
        'destination'            => '_ilm_destination',
        'destination_list'       => '_ilm_destination_list',
        'duration'               => '_ilm_duration',
        'stock_status'           => '_ilm_stock_status',
        'download_brochure'      => '_ilm_download_brochure',
        'trip_hightlight'        => '_ilm_trip_highlight',
        'accessories_provided'   => '_ilm_accessories_provided',
        'header_image'           => '_ilm_header_image',
        'hotel_selection'        => '_ilm_hotel_selection',
        'airline_name'           => '_ilm_airline_name',
        'departure_date_options' => '_ilm_departure_date_options',
        'pricing'                => '_ilm_pricing',
        'departure_date'         => '_ilm_departure_date',
        'return_date'            => '_ilm_return_date',
    );

    public function init() {
        // Intercept standard get_post_meta calls
        add_filter( 'get_post_metadata', array( $this, 'intercept_acf_meta' ), 10, 4 );
        
        // Also support ACF's get_field() if the ACF function is directly called
        // by filtering ACF's value load format.
        add_filter( 'acf/load_value', array( $this, 'intercept_acf_load_value' ), 10, 3 );
    }

    /**
     * Intercept standard get_post_meta calls.
     */
    public function intercept_acf_meta( $null, $object_id, $meta_key, $single ) {
        // Skip ACF internal reference keys (which start with '_')
        if ( isset( $meta_key[0] ) && '_' === $meta_key[0] ) {
            return $null; // Proceed normally
        }

        if ( array_key_exists( $meta_key, $this->field_map ) ) {
            $new_key = $this->field_map[ $meta_key ];
            $custom_value = get_post_meta( $object_id, $new_key, $single );
            
            // If the plugin has data for this key, return it.
            // This effectively masks the old ACF data and overrides it with the plugin's data.
            if ( ! empty( $custom_value ) ) {
                // Formatting may be required for specific complex fields (e.g. repeaters)
                // to match exactly what Elementor expects.
                return $this->format_value_for_acf( $custom_value, $meta_key, $single );
            }
        }
        
        return $null; // Proceed normally if we have no mapping or no data
    }

    /**
     * Intercept ACF's get_field() if ACF is still active.
     */
    public function intercept_acf_load_value( $value, $post_id, $field ) {
        $meta_key = $field['name'];

        if ( array_key_exists( $meta_key, $this->field_map ) ) {
            // Check if our custom table/meta has the value
            $new_key = $this->field_map[ $meta_key ];
            $custom_value = get_post_meta( $post_id, $new_key, true );
            
            if ( ! empty( $custom_value ) ) {
                return $this->format_value_for_acf( $custom_value, $meta_key, true );
            }
        }
        
        return $value;
    }

    /**
     * Formats the raw plugin data into the structure Elementor/ACF expects.
     */
    private function format_value_for_acf( $value, $original_key, $single ) {
        // Complex repeaters like trip_hightlight need specific array structures.
        // E.g., array( array( 'facilities' => 'Economy Class Airfare' ) )
        
        // Ensure returning array if single is false and it's not already an array
        if ( ! $single && ! is_array( $value ) ) {
            return array( $value );
        }
        
        return $value;
    }
}
