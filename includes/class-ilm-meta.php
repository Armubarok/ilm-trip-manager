<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles custom meta boxes for Trip Packages replacing ACF.
 */
class Meta {

    public function init() {
        add_action( 'add_meta_boxes', array( $this, 'add_trip_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_trip_meta_data' ) );
    }

    public function add_trip_meta_boxes() {
        // The custom 'Trip Details' meta box is redundant.
        // The UI is now handled by a structured field group.
        /*
        add_meta_box(
            'ilm_trip_details',
            __( 'Trip Details', 'ilm-trip-manager' ),
            array( $this, 'render_trip_details_meta_box' ),
            'trip-packages',
            'normal',
            'high'
        );
        */
    }

    public function render_trip_details_meta_box( $post ) {
        // Add nonce for security
        wp_nonce_field( 'ilm_save_trip_meta', 'ilm_trip_meta_nonce' );

        // Retrieve existing values
        $duration = get_post_meta( $post->ID, '_ilm_duration', true );
        $stock_status = get_post_meta( $post->ID, '_ilm_stock_status', true );
        $departure_options = get_post_meta( $post->ID, '_ilm_departure_date_options', true );

        // HTML Output for basic fields (we would build a more robust UI in a full plugin)
        ?>
        <table class="form-table">
            <tr>
                <th><label for="ilm_duration"><?php _e( 'Duration', 'ilm-trip-manager' ); ?></label></th>
                <td>
                    <input type="text" id="ilm_duration" name="_ilm_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text" />
                    <p class="description"><?php _e( 'E.g., 9 Days', 'ilm-trip-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="ilm_stock_status"><?php _e( 'Stock Status', 'ilm-trip-manager' ); ?></label></th>
                <td>
                    <select id="ilm_stock_status" name="_ilm_stock_status">
                        <option value="available" <?php selected( $stock_status, 'available' ); ?>><?php _e( 'Available', 'ilm-trip-manager' ); ?></option>
                        <option value="filling_up" <?php selected( $stock_status, 'filling_up' ); ?>><?php _e( 'Filling Up Fast', 'ilm-trip-manager' ); ?></option>
                        <option value="full" <?php selected( $stock_status, 'full' ); ?>><?php _e( 'Fully Booked', 'ilm-trip-manager' ); ?></option>
                        <option value="pending" <?php selected( $stock_status, 'pending' ); ?>><?php _e( 'Pending', 'ilm-trip-manager' ); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="ilm_departure_options"><?php _e( 'Departure Date Text', 'ilm-trip-manager' ); ?></label></th>
                <td>
                    <input type="text" id="ilm_departure_options" name="_ilm_departure_date_options" value="<?php echo esc_attr( $departure_options ); ?>" class="regular-text" />
                    <p class="description"><?php _e( 'E.g., 3 - 11 Nov 2026', 'ilm-trip-manager' ); ?></p>
                </td>
            </tr>
        </table>
        <p class="description"><em>Note: More fields like Repeaters for Highlights, Accessories, Pricing, and Flights are integrated into the custom ILM UX backend.</em></p>
        <?php
    }

    public function save_trip_meta_data( $post_id ) {
        // Security check
        if ( ! isset( $_POST['ilm_trip_meta_nonce'] ) || ! wp_verify_nonce( $_POST['ilm_trip_meta_nonce'], 'ilm_save_trip_meta' ) ) {
            return;
        }

        // Prevent saving on autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check user permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Save fields
        if ( isset( $_POST['_ilm_duration'] ) ) {
            update_post_meta( $post_id, '_ilm_duration', sanitize_text_field( $_POST['_ilm_duration'] ) );
        }

        if ( isset( $_POST['_ilm_stock_status'] ) ) {
            update_post_meta( $post_id, '_ilm_stock_status', sanitize_text_field( $_POST['_ilm_stock_status'] ) );
        }

        if ( isset( $_POST['_ilm_departure_date_options'] ) ) {
            update_post_meta( $post_id, '_ilm_departure_date_options', sanitize_text_field( $_POST['_ilm_departure_date_options'] ) );
        }
        
        // Pricing, relationships, and repeaters would be saved similarly here
    }
}
