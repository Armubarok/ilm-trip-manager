<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles Admin Menus and Settings.
 */
class Admin {

    public function add_plugin_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=trip-packages',
            __( 'Payment Entries', 'ilm-trip-manager' ),
            __( 'Payment Entries', 'ilm-trip-manager' ),
            'manage_options',
            'ilm-trip-payment-entries',
            array( $this, 'display_payment_entries_page' )
        );

        add_submenu_page(
            'edit.php?post_type=trip-packages',
            __( 'ILM Tours Settings', 'ilm-trip-manager' ),
            __( 'Settings', 'ilm-trip-manager' ),
            'manage_options',
            'ilm-trip-settings',
            array( $this, 'display_settings_page' )
        );
    }

    public function register_settings() {
        // Registration Settings
        register_setting( 'ilm_settings_group', 'ilm_registration_pdf_id' );
        
        // Payment Settings
        register_setting( 'ilm_settings_group', 'ilm_global_stripe_link' );
        register_setting( 'ilm_settings_group', 'ilm_office_location_url' );

        // Email Settings
        register_setting( 'ilm_settings_group', 'ilm_email_recipient' );
        register_setting( 'ilm_settings_group', 'ilm_email_subject' );
        
        add_settings_section( 'ilm_registration_section', __( 'Registration Settings', 'ilm-trip-manager' ), null, 'ilm-trip-settings' );
        add_settings_field( 'ilm_registration_pdf_id', __( 'Global Registration Form', 'ilm-trip-manager' ), array( $this, 'render_media_field' ), 'ilm-trip-settings', 'ilm_registration_section', array( 'name' => 'ilm_registration_pdf_id' ) );

        add_settings_section( 'ilm_payment_section', __( 'Payment Settings', 'ilm-trip-manager' ), null, 'ilm-trip-settings' );
        add_settings_field( 'ilm_global_stripe_link', __( 'Global Stripe Link', 'ilm-trip-manager' ), array( $this, 'render_text_field' ), 'ilm-trip-settings', 'ilm_payment_section', array( 'name' => 'ilm_global_stripe_link', 'desc' => 'URL to redirect users for Online Payment.' ) );
        add_settings_field( 'ilm_office_location_url', __( 'Office Location URL', 'ilm-trip-manager' ), array( $this, 'render_text_field' ), 'ilm-trip-settings', 'ilm_payment_section', array( 'name' => 'ilm_office_location_url', 'desc' => 'URL to redirect users for Office Payment.' ) );

        add_settings_section( 'ilm_email_section', __( 'Email Settings', 'ilm-trip-manager' ), null, 'ilm-trip-settings' );
        add_settings_field( 'ilm_email_recipient', __( 'Admin Recipient', 'ilm-trip-manager' ), array( $this, 'render_text_field' ), 'ilm-trip-settings', 'ilm_email_section', array( 'name' => 'ilm_email_recipient', 'desc' => 'Email to receive payment notifications.' ) );
        add_settings_field( 'ilm_email_subject', __( 'Email Subject', 'ilm-trip-manager' ), array( $this, 'render_text_field' ), 'ilm-trip-settings', 'ilm_email_section', array( 'name' => 'ilm_email_subject', 'default' => 'New Payment Submission - ILM Tours' ) );
         // Shortcode Guide
        add_settings_section( 'ilm_shortcodes_section', __( 'Shortcode Guide', 'ilm-trip-manager' ), array( $this, 'render_shortcodes_guide' ), 'ilm-trip-settings' );
    }
    public function render_shortcodes_guide() {
        ?>
        <div style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04); max-width: 800px; margin-top: 15px;">
            <p><?php _e( '<strong>Developer Note:</strong> <br>You can use the following shortcode on an Elementor page or post:', 'ilm-trip-manager' ); ?></p>
            <ul style="list-style-type: disc; padding-left: 20px;">
                <li><code>[ilm_homepage_gallery]</code> - Displays a photo gallery with a horizontal scrolling design (usually placed on the homepage).</li>
                <li><code>[ilm_registration_form]</code> - Displaying the registration form download button.</li>
                <li><code>[ilm_payment_form]</code> - Displaying the confirmation form and payment system.</li>
            </ul>
        </div>
        <?php
    }

    public function render_text_field( $args ) {
        $name = $args['name'];
        $default = isset( $args['default'] ) ? $args['default'] : '';
        $value = get_option( $name, $default );
        echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text">';
        if ( isset( $args['desc'] ) ) {
            echo '<p class="description">' . esc_html( $args['desc'] ) . '</p>';
        }
    }

    public function render_media_field( $args ) {
        $name = $args['name'];
        $pdf_id = get_option( $name );
        $file_url = '';
        $file_name = '';
        
        if ( $pdf_id ) {
            $file_url = wp_get_attachment_url( $pdf_id );
            $file_name = basename( $file_url );
        }
        ?>
        <div class="ilm-media-uploader">
            <input type="hidden" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $pdf_id ); ?>">
            
            <p class="description ilm-media-preview" style="margin-bottom: 10px;">
                <?php if ( $file_url ) : ?>
                    <a href="<?php echo esc_url( $file_url ); ?>" target="_blank" id="<?php echo esc_attr( $name ); ?>-link"><?php echo esc_html( $file_name ); ?></a>
                <?php else : ?>
                    <span id="<?php echo esc_attr( $name ); ?>-text"><?php _e( 'No document selected.', 'ilm-trip-manager' ); ?></span>
                <?php endif; ?>
            </p>

            <button type="button" class="button button-secondary ilm-upload-button" data-input="<?php echo esc_attr( $name ); ?>"><?php _e( 'Select PDF Document', 'ilm-trip-manager' ); ?></button>
            <button type="button" class="button button-link-delete ilm-remove-button" data-input="<?php echo esc_attr( $name ); ?>" style="<?php echo empty($pdf_id) ? 'display:none;' : ''; ?>"><?php _e( 'Remove Document', 'ilm-trip-manager' ); ?></button>
        </div>

        <script>
            jQuery(document).ready(function($){
                var mediaUploader;
                $('.ilm-upload-button').click(function(e) {
                    e.preventDefault();
                    var button = $(this);
                    var inputId = button.data('input');
                    
                    if (mediaUploader) {
                        mediaUploader.open();
                        return;
                    }
                    mediaUploader = wp.media.frames.file_frame = wp.media({
                        title: '<?php esc_js( _e( 'Choose Document', 'ilm-trip-manager' ) ); ?>',
                        button: { text: '<?php esc_js( _e( 'Select', 'ilm-trip-manager' ) ); ?>' },
                        multiple: false
                    });
                    mediaUploader.on('select', function() {
                        var attachment = mediaUploader.state().get('selection').first().toJSON();
                        $('#' + inputId).val(attachment.id);

                        var $link = $('<a>', {
                            href: attachment.url,
                            target: '_blank',
                            id: inputId + '-link',
                            rel: 'noopener noreferrer'
                        }).text(attachment.filename);

                        button.siblings('.ilm-media-preview').empty().append($link);
                        button.siblings('.ilm-remove-button').show();
                    });
                    mediaUploader.open();
                });
                
                $('.ilm-remove-button').click(function(e) {
                    e.preventDefault();
                    var button = $(this);
                    var inputId = button.data('input');
                    $('#' + inputId).val('');

                    var $span = $('<span>', {
                        id: inputId + '-text'
                    }).text('<?php echo esc_js( __( 'No document selected.', 'ilm-trip-manager' ) ); ?>');

                    button.siblings('.ilm-media-preview').empty().append($span);
                    button.hide();
                });
            });
        </script>
        <?php
    }

    public function display_settings_page() {
        wp_enqueue_media();
        ?>
        <div class="wrap">
            <h1><?php _e( 'ILM Tours Settings', 'ilm-trip-manager' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'ilm_settings_group' );
                do_settings_sections( 'ilm-trip-settings' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function display_payment_entries_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to access this page.', 'ilm-trip-manager' ) );
        }

        $action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : '';

        if ( 'view' === $action ) {
            $id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
            $db = new Db();
            $entry = $db->get_entry( $id );

            if ( ! $entry ) {
                echo '<div class="wrap"><h1>' . __( 'Entry not found.', 'ilm-trip-manager' ) . '</h1></div>';
                return;
            }

            $method_label = 'online' === $entry->payment_method ? __( 'Online Payment', 'ilm-trip-manager' ) : __( 'Payment at Our Office', 'ilm-trip-manager' );
            $status_label = 'pending' === $entry->payment_status ? __( 'Pending', 'ilm-trip-manager' ) : __( 'Pay at Office', 'ilm-trip-manager' );
            $created_label = date_i18n( 'j M Y H:i', strtotime( $entry->created_at ) );

            ?>
            <div class="wrap">
                <h1 class="wp-heading-inline"><?php printf( __( 'Payment Entry #%d', 'ilm-trip-manager' ), $entry->id ); ?></h1>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=trip-packages&page=ilm-trip-payment-entries' ) ); ?>" class="page-title-action"><?php _e( 'Back to List', 'ilm-trip-manager' ); ?></a>
                
                <table class="form-table" style="max-width: 600px; background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); margin-top: 20px;">
                    <tr>
                        <th scope="row" style="padding-top: 0;"><strong><?php _e( 'Payment Method', 'ilm-trip-manager' ); ?></strong></th>
                        <td style="padding-top: 0;"><?php echo esc_html( $method_label ); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><strong><?php _e( 'Payment Status', 'ilm-trip-manager' ); ?></strong></th>
                        <td><?php echo esc_html( $status_label ); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><strong><?php _e( 'Created', 'ilm-trip-manager' ); ?></strong></th>
                        <td><?php echo esc_html( $created_label ); ?></td>
                    </tr>
                </table>
            </div>
            <?php
        } else {
            if ( ! class_exists( 'IlmTours\TripManager\Payment_Entries_List' ) ) {
                require_once ILM_TRIP_MANAGER_PATH . 'admin/class-ilm-payment-entries-list.php';
            }
            $list_table = new Payment_Entries_List();
            $list_table->prepare_items();
            ?>
            <div class="wrap">
                <h1 class="wp-heading-inline"><?php _e( 'Payment Entries', 'ilm-trip-manager' ); ?></h1>
                <hr class="wp-header-end">
                <form method="get">
                    <input type="hidden" name="post_type" value="trip-packages" />
                    <input type="hidden" name="page" value="ilm-trip-payment-entries" />
                    <?php 
                    $list_table->search_box( __( 'Search by ID', 'ilm-trip-manager' ), 'search_id' );
                    $list_table->display(); 
                    ?>
                </form>
            </div>
            <?php
        }
    }
}
