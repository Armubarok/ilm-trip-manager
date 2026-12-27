<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles Payment submissions via AJAX.
 */
class Payment {

    public function init() {
        add_action( 'wp_ajax_ilm_submit_payment', array( $this, 'handle_submission' ) );
        add_action( 'wp_ajax_nopriv_ilm_submit_payment', array( $this, 'handle_submission' ) );
    }

    public function handle_submission() {
        // Verify Nonce
        if ( ! isset( $_POST['ilm_payment_nonce'] ) || ! wp_verify_nonce( $_POST['ilm_payment_nonce'], 'ilm_payment_submit' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed.', 'ilm-trip-manager' ) ) );
        }

        // Sanitize Input
        $payment_method = isset( $_POST['payment_method'] ) ? sanitize_text_field( $_POST['payment_method'] ) : '';

        if ( empty( $payment_method ) || ! in_array( $payment_method, array( 'online', 'office' ) ) ) {
            wp_send_json_error( array( 'message' => __( 'Please select a valid payment method.', 'ilm-trip-manager' ) ) );
        }

        $payment_status = ( 'online' === $payment_method ) ? 'pending' : 'pay_at_office';

        $data = array(
            'payment_method' => $payment_method,
            'payment_status' => $payment_status,
        );

        // Insert Entry
        $db = new Db();
        $entry_id = $db->insert_entry( $data );

        if ( ! $entry_id ) {
            wp_send_json_error( array( 'message' => __( 'Failed to save entry. Please try again.', 'ilm-trip-manager' ) ) );
        }

        // Send Email Notification
        $email = new Email();
        $email->send_payment_notification( $entry_id, $data );

        // Determine Redirect URL
        $redirect_url = '';

        if ( 'online' === $payment_method ) {
            $redirect_url = get_option( 'ilm_global_stripe_link', '' );
        } else {
            $redirect_url = get_option( 'ilm_office_location_url', '' );
        }

        if ( empty( $redirect_url ) ) {
            // If no URL is configured, simply return success with a generic message
            wp_send_json_success( array( 
                'redirect' => false,
                'message' => __( 'Submission received, but no redirect URL is configured. Please contact the administrator.', 'ilm-trip-manager' ) 
            ) );
        }

        // Return success with redirect URL
        wp_send_json_success( array( 
            'redirect' => esc_url_raw( $redirect_url ) 
        ) );
    }
}
