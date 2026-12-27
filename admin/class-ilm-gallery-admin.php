<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the Gallery Admin Page.
 */
class Gallery_Admin {

    public function init() {
        add_action( 'admin_menu', array( $this, 'add_plugin_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'admin_init', array( $this, 'handle_save' ) );
        add_action( 'admin_init', array( $this, 'handle_migration' ) );
    }

    public function add_plugin_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=trip-packages',
            __( 'Gallery', 'ilm-trip-manager' ),
            __( 'Gallery', 'ilm-trip-manager' ),
            'manage_options',
            'ilm-trip-gallery',
            array( $this, 'display_gallery_page' )
        );
    }

    public function enqueue_scripts( $hook ) {
        // Only load on our specific admin page
        if ( $hook !== 'trip-packages_page_ilm-trip-gallery' ) {
            return;
        }
        
        wp_enqueue_media();
        wp_enqueue_script( 'jquery-ui-sortable' );
        
        // Inline styles for the gallery grid
        $css = "
            .ilm-gallery-grid { display: flex; flex-wrap: wrap; gap: 20px; margin-top: 20px; }
            .ilm-gallery-item { width: 150px; background: #fff; border: 1px solid #ccc; border-radius: 4px; padding: 10px; text-align: center; cursor: move; position: relative; }
            .ilm-gallery-item img { max-width: 100%; height: auto; border-radius: 4px; display: block; margin: 0 auto 10px auto; pointer-events: none; }
            .ilm-gallery-item .remove-image { color: #d63638; cursor: pointer; text-decoration: none; font-size: 13px; }
            .ilm-gallery-item .remove-image:hover { color: #d22b2b; text-decoration: underline; }
            .ilm-gallery-item .attachment-id { font-size: 11px; color: #666; margin-bottom: 5px; }
            .ilm-gallery-item-placeholder { border: 2px dashed #ccc; background: #f9f9f9; width: 150px; height: 180px; border-radius: 4px; }
            .ilm-migration-box { background: #fff; padding: 20px; border: 1px solid #c3c4c7; border-left: 4px solid #7A1C2E; margin-bottom: 20px; }
        ";
        wp_add_inline_style( 'wp-admin', $css );
    }

    public function handle_save() {
        if ( isset( $_POST['ilm_gallery_nonce'] ) && wp_verify_nonce( $_POST['ilm_gallery_nonce'], 'ilm_save_gallery' ) ) {
            if ( ! current_user_can( 'manage_options' ) ) {
                return;
            }
            
            $image_ids = isset( $_POST['ilm_gallery_images'] ) ? array_map( 'intval', $_POST['ilm_gallery_images'] ) : array();
            update_option( 'ilm_homepage_gallery_images', $image_ids );
            
            add_settings_error( 'ilm_gallery_messages', 'ilm_gallery_updated', __( 'Gallery saved successfully.', 'ilm-trip-manager' ), 'updated' );
        }
    }

    public function handle_migration() {
        if ( isset( $_POST['ilm_migration_nonce'] ) && wp_verify_nonce( $_POST['ilm_migration_nonce'], 'ilm_run_migration' ) ) {
            if ( ! current_user_can( 'manage_options' ) ) {
                return;
            }
            
            // Allow the target page ID to be configurable via filter, default to 3476 for staging
            $target_page_id = apply_filters( 'ilm_gallery_migration_target_page_id', 3476 );
            
            $elementor_data = get_post_meta( $target_page_id, '_elementor_data', true );
            if ( empty( $elementor_data ) ) {
                add_settings_error( 'ilm_gallery_messages', 'ilm_migration_error', sprintf( __( 'No Elementor data found for page ID %d.', 'ilm-trip-manager' ), $target_page_id ), 'error' );
                return;
            }

            $data = json_decode( $elementor_data, true );
            if ( ! is_array( $data ) ) {
                add_settings_error( 'ilm_gallery_messages', 'ilm_migration_error', __( 'Invalid Elementor data format.', 'ilm-trip-manager' ), 'error' );
                return;
            }

            $attachment_ids = array();
            
            // Recursive function to find the gallery widget
            $find_gallery = function( $elements ) use ( &$find_gallery, &$attachment_ids ) {
                foreach ( $elements as $element ) {
                    // Check if it's the gallery widget (widgetType = gallery)
                    if ( isset( $element['elType'] ) && $element['elType'] === 'widget' && isset( $element['widgetType'] ) && $element['widgetType'] === 'gallery' ) {
                        // In Elementor, the gallery items are usually in settings -> gallery
                        if ( isset( $element['settings']['gallery'] ) && is_array( $element['settings']['gallery'] ) ) {
                            foreach ( $element['settings']['gallery'] as $item ) {
                                if ( isset( $item['id'] ) ) {
                                    $attachment_ids[] = intval( $item['id'] );
                                }
                            }
                        }
                    }

                    // Recursively check children
                    if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
                        $find_gallery( $element['elements'] );
                    }
                }
            };

            $find_gallery( $data );

            if ( empty( $attachment_ids ) ) {
                add_settings_error( 'ilm_gallery_messages', 'ilm_migration_empty', __( 'No gallery images found in the target Elementor page.', 'ilm-trip-manager' ), 'error' );
                return;
            }

            // Get existing gallery images
            $existing_ids = get_option( 'ilm_homepage_gallery_images', array() );
            if ( ! is_array( $existing_ids ) ) {
                $existing_ids = array();
            }
            
            $imported_count = 0;
            foreach ( $attachment_ids as $id ) {
                if ( ! in_array( $id, $existing_ids ) ) {
                    $existing_ids[] = $id;
                    $imported_count++;
                }
            }

            if ( $imported_count > 0 ) {
                update_option( 'ilm_homepage_gallery_images', $existing_ids );
                add_settings_error( 'ilm_gallery_messages', 'ilm_migration_success', sprintf( __( 'Migration successful! %d images imported.', 'ilm-trip-manager' ), $imported_count ), 'updated' );
            } else {
                add_settings_error( 'ilm_gallery_messages', 'ilm_migration_info', __( 'Migration executed. No new images were imported (they may already exist).', 'ilm-trip-manager' ), 'updated' );
            }
        }
    }

    public function display_gallery_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have sufficient permissions to access this page.', 'ilm-trip-manager' ) );
        }

        $image_ids = get_option( 'ilm_homepage_gallery_images', array() );
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e( 'Homepage Gallery Management', 'ilm-trip-manager' ); ?></h1>
            <hr class="wp-header-end">

            <?php settings_errors( 'ilm_gallery_messages' ); ?>

            <div class="ilm-migration-box">
                <h3><?php _e( 'Import Existing Elementor Gallery', 'ilm-trip-manager' ); ?></h3>
                <p><?php _e( 'This will extract attachment IDs from the existing Elementor Gallery on the staging homepage (Page ID 3476) and import them into this system.', 'ilm-trip-manager' ); ?></p>
                <form method="post" style="display:inline-block;">
                    <?php wp_nonce_field( 'ilm_run_migration', 'ilm_migration_nonce' ); ?>
                    <button type="submit" class="button button-secondary" onclick="return confirm('<?php esc_js( _e( 'Are you sure you want to run the migration? Existing images in the gallery will not be duplicated.', 'ilm-trip-manager' ) ); ?>');">
                        <?php _e( 'Import Existing Gallery', 'ilm-trip-manager' ); ?>
                    </button>
                </form>
            </div>

            <form method="post" id="ilm-gallery-form">
                <?php wp_nonce_field( 'ilm_save_gallery', 'ilm_gallery_nonce' ); ?>
                
                <p>
                    <button type="button" class="button button-primary" id="ilm-add-gallery-images"><?php _e( 'Add Images', 'ilm-trip-manager' ); ?></button>
                    <button type="submit" class="button button-secondary"><?php _e( 'Save Gallery', 'ilm-trip-manager' ); ?></button>
                </p>
                
                <div class="ilm-gallery-grid" id="ilm-gallery-grid">
                    <?php 
                    if ( ! empty( $image_ids ) ) {
                        foreach ( $image_ids as $id ) {
                            $image_url = wp_get_attachment_image_url( $id, 'thumbnail' );
                            $filename = basename( get_attached_file( $id ) );
                            if ( $image_url ) {
                                ?>
                                <div class="ilm-gallery-item">
                                    <input type="hidden" name="ilm_gallery_images[]" value="<?php echo esc_attr( $id ); ?>">
                                    <img src="<?php echo esc_url( $image_url ); ?>" alt="">
                                    <div class="attachment-id">ID: <?php echo esc_html( $id ); ?></div>
                                    <div class="attachment-id" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo esc_attr( $filename ); ?>"><?php echo esc_html( $filename ); ?></div>
                                    <a href="#" class="remove-image"><?php _e( 'Remove', 'ilm-trip-manager' ); ?></a>
                                </div>
                                <?php
                            }
                        }
                    } else {
                        echo '<p id="ilm-empty-msg">' . __( 'No images in gallery.', 'ilm-trip-manager' ) . '</p>';
                    }
                    ?>
                </div>
            </form>
        </div>

        <script>
        jQuery(document).ready(function($) {
            var mediaUploader;

            // Make grid sortable
            $('#ilm-gallery-grid').sortable({
                items: '.ilm-gallery-item',
                cursor: 'move',
                placeholder: 'ilm-gallery-item-placeholder',
                forcePlaceholderSize: true
            });

            // Open media uploader
            $('#ilm-add-gallery-images').on('click', function(e) {
                e.preventDefault();

                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }

                mediaUploader = wp.media.frames.file_frame = wp.media({
                    title: '<?php esc_js( _e( 'Choose Images', 'ilm-trip-manager' ) ); ?>',
                    button: { text: '<?php esc_js( _e( 'Add to Gallery', 'ilm-trip-manager' ) ); ?>' },
                    multiple: true
                });

                mediaUploader.on('select', function() {
                    var selection = mediaUploader.state().get('selection');
                    $('#ilm-empty-msg').remove();
                    
                    selection.map(function(attachment) {
                        attachment = attachment.toJSON();
                        
                        // Check if image already exists in grid to avoid duplicates
                        if ($('input[name="ilm_gallery_images[]"][value="' + attachment.id + '"]').length === 0) {
                            var imgUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
                            
                            var html = '<div class="ilm-gallery-item">';
                            html += '<input type="hidden" name="ilm_gallery_images[]" value="' + attachment.id + '">';
                            html += '<img src="' + imgUrl + '" alt="">';
                            html += '<div class="attachment-id">ID: ' + attachment.id + '</div>';
                            html += '<div class="attachment-id" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="' + attachment.filename + '">' + attachment.filename + '</div>';
                            html += '<a href="#" class="remove-image"><?php esc_js( _e( 'Remove', 'ilm-trip-manager' ) ); ?></a>';
                            html += '</div>';
                            
                            $('#ilm-gallery-grid').append(html);
                        }
                    });
                });

                mediaUploader.open();
            });

            // Remove image
            $(document).on('click', '.remove-image', function(e) {
                e.preventDefault();
                $(this).closest('.ilm-gallery-item').remove();
                if ($('#ilm-gallery-grid .ilm-gallery-item').length === 0) {
                    $('#ilm-gallery-grid').html('<p id="ilm-empty-msg"><?php esc_js( _e( 'No images in gallery.', 'ilm-trip-manager' ) ); ?></p>');
                }
            });
        });
        </script>
        <?php
    }
}
