<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles sending email notifications.
 */
class Email {

    /**
     * Sends a notification to the admin upon a new payment submission.
     *
     * @param int   $entry_id The ID of the payment entry.
     * @param array $data     The submitted data.
     */
    public function send_payment_notification( $entry_id, $data ) {
        $to = get_option( 'ilm_email_recipient', get_option( 'admin_email' ) );
        $subject = get_option( 'ilm_email_subject', __( 'New Payment Submission - ILM Tours', 'ilm-trip-manager' ) );
        $sender = get_option( 'ilm_email_sender', get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>' );

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $sender,
        );

        $created = current_time( 'mysql' );
        
        $method_label = 'online' === $data['payment_method'] ? __( 'Online Payment', 'ilm-trip-manager' ) : __( 'Payment at Office', 'ilm-trip-manager' );
        $status_label = 'pending' === $data['payment_status'] ? __( 'Pending', 'ilm-trip-manager' ) : __( 'Pay at Office', 'ilm-trip-manager' );

        ob_start();
        ?>
        <html>
        <body>
            <h2><?php _e( 'New Payment Submission', 'ilm-trip-manager' ); ?></h2>
            <p><strong><?php _e( 'Entry ID:', 'ilm-trip-manager' ); ?></strong> <?php echo esc_html( $entry_id ); ?></p>
            <p><strong><?php _e( 'Payment Method:', 'ilm-trip-manager' ); ?></strong> <?php echo esc_html( $method_label ); ?></p>
            <p><strong><?php _e( 'Payment Status:', 'ilm-trip-manager' ); ?></strong> <?php echo esc_html( $status_label ); ?></p>
            <p><strong><?php _e( 'Created:', 'ilm-trip-manager' ); ?></strong> <?php echo date_i18n( 'j M Y H:i', strtotime( $created ) ); ?></p>
        </body>
        </html>
        <?php
        $body = ob_get_clean();

        $result = wp_mail( $to, $subject, $body, $headers );
        
        if ( ! $result ) {
            error_log( sprintf( 
                'ILM Tours Payment Notification Failed. Entry ID: %s, Recipient: %s, Subject: %s', 
                $entry_id, 
                $to, 
                $subject 
            ) );
        }
    }
}
