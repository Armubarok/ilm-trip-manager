<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the migration of data from ACF to native plugin structures.
 */
class Migration {

    public function init() {
        add_action( 'admin_menu', array( $this, 'add_migration_menu' ) );
        add_action( 'wp_ajax_ilm_run_migration', array( $this, 'run_migration' ) );
    }

    public function add_migration_menu() {
        add_submenu_page(
            'edit.php?post_type=trip-packages',
            __( 'Migration Tools', 'ilm-trip-manager' ),
            __( 'Migration', 'ilm-trip-manager' ),
            'manage_options',
            'ilm-trip-migration',
            array( $this, 'render_migration_page' )
        );
    }

    public function render_migration_page() {
        ?>
        <div class="wrap">
            <h1><?php _e( 'ACF to ILM Plugin Migration', 'ilm-trip-manager' ); ?></h1>
            <p><?php _e( 'This tool securely copies data from the old ACF fields into the new ILM Trip Manager structure.', 'ilm-trip-manager' ); ?></p>
            <p><strong><?php _e( 'Safety Guarantee:', 'ilm-trip-manager' ); ?></strong> <?php _e( 'This process is non-destructive. It will NOT delete your existing ACF data. It is safe to run multiple times.', 'ilm-trip-manager' ); ?></p>
            
            <p style="margin-top: 15px;">
                <label style="color: #d63638; font-weight: bold;">
                    <input type="checkbox" id="ilm-force-migration" name="force_migration" value="1">
                    <?php _e( 'Force overwrite of existing ILM data (Danger)', 'ilm-trip-manager' ); ?>
                </label>
            </p>
            <p class="description"><?php _e( 'Warning: Enabling this will overwrite existing _ilm_* data with values from legacy ACF fields.', 'ilm-trip-manager' ); ?></p>

            <button id="ilm-run-migration" class="button button-primary button-hero" style="margin-top: 10px;"><?php _e( 'Run Data Migration', 'ilm-trip-manager' ); ?></button>
            
            <div id="ilm-migration-log" style="margin-top: 20px; background: #fff; padding: 15px; border: 1px solid #ccc; max-height: 400px; overflow-y: auto; display: none;">
                <ul style="margin: 0;"></ul>
            </div>
        </div>

        <script>
            document.getElementById('ilm-run-migration').addEventListener('click', function() {
                var btn = this;
                var logContainer = document.getElementById('ilm-migration-log');
                var logList = logContainer.querySelector('ul');
                var forceCheckbox = document.getElementById('ilm-force-migration');
                var forceVal = (forceCheckbox && forceCheckbox.checked) ? '1' : '0';
                
                var confirmMsg = 'Are you sure you want to start the migration? This will process all Trip Packages in the background.';
                if ( forceVal === '1' ) {
                    confirmMsg = 'WARNING: Force Migration is enabled. Existing ILM data will be overwritten with legacy ACF values. Are you sure you want to proceed?';
                }

                if ( ! confirm( confirmMsg ) ) {
                    return;
                }

                btn.disabled = true;
                btn.innerText = 'Migrating... Please do not close this page.';
                logContainer.style.display = 'block';
                logList.innerHTML = ''; // Safely clear container

                function appendLogItem( text, color, isBold ) {
                    var li = document.createElement('li');
                    if ( color ) {
                        li.style.color = color;
                    }
                    if ( isBold ) {
                        var strong = document.createElement('strong');
                        strong.textContent = text;
                        li.appendChild( strong );
                    } else {
                        li.textContent = text;
                    }
                    logList.appendChild( li );
                }

                appendLogItem( 'Starting migration scan...', null, false );

                fetch( ajaxurl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=ilm_run_migration&nonce=<?php echo wp_create_nonce("ilm_migration"); ?>&force_migration=' + encodeURIComponent( forceVal )
                })
                .then(response => response.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerText = 'Run Data Migration';
                    
                    if ( data.success ) {
                        if ( Array.isArray( data.data.logs ) ) {
                            data.data.logs.forEach(function(msg) {
                                var isSkip = msg.indexOf('Skipping') !== -1;
                                var isError = msg.indexOf('Failed') !== -1 || msg.indexOf('errors') !== -1;
                                var color = isSkip ? '#666' : ( isError ? 'red' : 'green' );
                                appendLogItem( msg, color, false );
                            });
                        }
                        appendLogItem( 'Migration Completed Successfully!', null, true );
                    } else {
                        var errorMsg = ( typeof data.data === 'string' ) ? data.data : 'Migration failed.';
                        appendLogItem( 'Error: ' + errorMsg, 'red', false );
                    }
                })
                .catch(err => {
                    btn.disabled = false;
                    btn.innerText = 'Run Data Migration';
                    appendLogItem( 'Network error occurred. Check console.', 'red', false );
                });
            });
        </script>
        <?php
    }

    public function run_migration() {
        if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'ilm_migration' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }

        $force_migration = ! empty( $_POST['force_migration'] ) && ( '1' === $_POST['force_migration'] || 'true' === $_POST['force_migration'] );

        $args = array(
            'post_type'      => 'trip-packages',
            'posts_per_page' => -1,
            'post_status'    => 'any',
        );

        $trips = get_posts( $args );
        $logs = array();

        if ( empty( $trips ) ) {
            $logs[] = 'No trips found to migrate.';
            wp_send_json_success( array( 'logs' => $logs ) );
        }

        // Map ACF keys to ILM keys
        $simple_fields = array(
            'destination'            => '_ilm_destination',
            'duration'               => '_ilm_duration',
            'stock_status'           => '_ilm_stock_status',
            'airline_name'           => '_ilm_airline_name',
            'departure_date_options' => '_ilm_departure_date_options',
        );

        $complex_fields = array(
            'destination_list'       => '_ilm_destination_list',
            'hotel_selection'        => '_ilm_hotel_selection',
            'download_brochure'      => '_ilm_download_brochure',
            'header_image'           => '_ilm_header_image',
            'trip_hightlight'        => '_ilm_trip_highlight',
            'accessories_provided'   => '_ilm_accessories_provided',
            'pricing'                => '_ilm_pricing',
            'departure_date'         => '_ilm_departure_date',
            'return_date'            => '_ilm_return_date',
        );

        foreach ( $trips as $trip ) {
            $already_migrated = get_post_meta( $trip->ID, '_ilm_migrated', true );

            if ( $already_migrated && ! $force_migration ) {
                $logs[] = "Skipping Trip ID: {$trip->ID} ({$trip->post_title}) — already migrated.";
                continue;
            }

            $logs[] = "Processing Trip ID: {$trip->ID} ({$trip->post_title})";
            $migration_failed = false;

            // Handle Simple Fields (direct copy)
            foreach ( $simple_fields as $acf_key => $ilm_key ) {
                $val = get_post_meta( $trip->ID, $acf_key, true );
                if ( $val !== '' ) {
                    $result = update_post_meta( $trip->ID, $ilm_key, $val );
                    if ( false === $result ) {
                        // update_post_meta returns false if unchanged or failed. Check if value matches.
                        $current_val = get_post_meta( $trip->ID, $ilm_key, true );
                        if ( $current_val !== $val ) {
                            $migration_failed = true;
                            $logs[] = "Failed to update field {$ilm_key} for Trip ID: {$trip->ID}";
                        }
                    }
                }
            }

            // Handle Complex Fields (Arrays/Repeaters/Objects)
            foreach ( $complex_fields as $acf_key => $ilm_key ) {
                $val = null;
                if ( function_exists( 'get_field' ) ) {
                    $val = get_field( $acf_key, $trip->ID, false );
                    if ( empty($val) ) {
                        $val = get_post_meta( $trip->ID, $acf_key, true );
                    }
                } else {
                    $val = get_post_meta( $trip->ID, $acf_key, true );
                }

                if ( ! empty( $val ) ) {
                    $result = update_post_meta( $trip->ID, $ilm_key, $val );
                    if ( false === $result ) {
                        $current_val = get_post_meta( $trip->ID, $ilm_key, true );
                        if ( $current_val !== $val ) {
                            $migration_failed = true;
                            $logs[] = "Failed to update field {$ilm_key} for Trip ID: {$trip->ID}";
                        }
                    }
                }
            }

            // Mark as migrated only if write operations succeeded
            if ( ! $migration_failed ) {
                update_post_meta( $trip->ID, '_ilm_migrated', current_time( 'mysql' ) );
            } else {
                $logs[] = "Migration for Trip ID: {$trip->ID} had write errors. _ilm_migrated flag not set.";
            }
        }

        $logs[] = 'Migration scan complete.';
        wp_send_json_success( array( 'logs' => $logs ) );
    }
}
