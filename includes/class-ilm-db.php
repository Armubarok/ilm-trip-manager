<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles database operations and versioned schema migrations.
 */
class Db {

    /**
     * Option name for storing database schema version.
     */
    const DB_VERSION_OPTION = 'ilm_db_version';

    /**
     * Target database schema version.
     */
    const TARGET_DB_VERSION = 2;

    /**
     * Migration lock option name.
     */
    const MIGRATION_LOCK_OPTION = 'ilm_db_migration_lock';

    /**
     * Table name for payment entries.
     *
     * @var string
     */
    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'ilm_payment_entries';
    }

    /**
     * Initialize DB hooks.
     */
    public function init() {
        // Upgrade check triggered on admin_init for already-active installations when updated
        add_action( 'admin_init', array( $this, 'maybe_upgrade_db' ) );
    }

    /**
     * Create or upgrade custom tables.
     * Called during plugin activation or direct schema setup.
     */
    public function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Target (v2) simplified schema
        $sql = "CREATE TABLE {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            payment_method varchar(50) NOT NULL,
            payment_status varchar(50) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY payment_status (payment_status)
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );

        // If newly created or table structure has no legacy columns, set version = 2
        $table_columns = $wpdb->get_col( "DESCRIBE {$this->table_name}", 0 );
        if ( is_array( $table_columns ) && ! empty( $table_columns ) ) {
            $legacy_columns = array( 'trip_id', 'customer_name', 'customer_email', 'customer_phone', 'stripe_reference', 'notes' );
            $has_legacy = false;
            foreach ( $legacy_columns as $col ) {
                if ( in_array( $col, $table_columns, true ) ) {
                    $has_legacy = true;
                    break;
                }
            }
            if ( ! $has_legacy ) {
                update_option( self::DB_VERSION_OPTION, self::TARGET_DB_VERSION );
            } else {
                $this->maybe_upgrade_db();
            }
        }
    }

    /**
     * Lightweight upgrade trigger for already-active plugin updates.
     */
    public function maybe_upgrade_db() {
        // Lightweight check: if already at target version, return immediately
        $current_version = (int) get_option( self::DB_VERSION_OPTION, 0 );

        if ( $current_version >= self::TARGET_DB_VERSION ) {
            return;
        }

        // Concurrency lock check
        $lock_time = get_option( self::MIGRATION_LOCK_OPTION, false );
        if ( false !== $lock_time ) {
            if ( ( time() - (int) $lock_time ) < 60 ) {
                return;
            }
        }

        $this->run_v2_migration();
    }

    /**
     * Executes the v2 schema migration safely.
     */
    private function run_v2_migration() {
        global $wpdb;

        // Acquire lock (expires in 60s)
        update_option( self::MIGRATION_LOCK_OPTION, time() );

        $legacy_columns = array(
            'trip_id',
            'customer_name',
            'customer_email',
            'customer_phone',
            'stripe_reference',
            'notes'
        );

        $table_columns = $wpdb->get_col( "DESCRIBE {$this->table_name}", 0 );

        if ( ! is_array( $table_columns ) || empty( $table_columns ) ) {
            delete_option( self::MIGRATION_LOCK_OPTION );
            return;
        }

        $existing_legacy_columns = array();
        foreach ( $legacy_columns as $col ) {
            if ( in_array( $col, $table_columns, true ) ) {
                $existing_legacy_columns[] = $col;
            }
        }

        // If no legacy columns exist in table, schema is already final schema
        if ( empty( $existing_legacy_columns ) ) {
            $this->verify_and_finalize_version();
            delete_option( self::MIGRATION_LOCK_OPTION );
            return;
        }

        // Check historical data in ALL existing legacy columns BEFORE any ALTER TABLE
        $blocked_columns = array();
        foreach ( $existing_legacy_columns as $col ) {
            if ( 'trip_id' === $col ) {
                $query = $wpdb->prepare( "SELECT COUNT(*) FROM {$this->table_name} WHERE {$col} != 0 AND {$col} IS NOT NULL" );
            } else {
                $query = $wpdb->prepare( "SELECT COUNT(*) FROM {$this->table_name} WHERE {$col} != '' AND {$col} IS NOT NULL" );
            }

            $non_empty_count = (int) $wpdb->get_var( $query );
            if ( $non_empty_count > 0 ) {
                $blocked_columns[ $col ] = $non_empty_count;
            }
        }

        // HARD STOP if any legacy column contains historical data
        if ( ! empty( $blocked_columns ) ) {
            $details = array();
            foreach ( $blocked_columns as $col => $cnt ) {
                $details[] = "{$col}: {$cnt} rows";
            }
            $error_message = "ILM Trip Manager database migration blocked.\n\nLegacy data was found in:\n" . implode( "\n", $details ) . "\n\nNo legacy columns were dropped. Database version remains unchanged.";
            error_log( $error_message );

            delete_option( self::MIGRATION_LOCK_OPTION );
            return;
        }

        // Safe to drop existing legacy columns one by one
        foreach ( $existing_legacy_columns as $col ) {
            $current_cols = $wpdb->get_col( "DESCRIBE {$this->table_name}", 0 );
            if ( ! in_array( $col, $current_cols, true ) ) {
                continue;
            }

            $sql = "ALTER TABLE {$this->table_name} DROP COLUMN `" . esc_sql( $col ) . "`";
            $result = $wpdb->query( $sql );

            if ( false === $result ) {
                error_log( "ILM Trip Manager migration failed dropping column {$col}: " . $wpdb->last_error );
                delete_option( self::MIGRATION_LOCK_OPTION );
                return;
            }
        }

        // Final Schema Verification
        $this->verify_and_finalize_version();
        delete_option( self::MIGRATION_LOCK_OPTION );
    }

    /**
     * Verifies final schema structure and updates db version option if valid.
     */
    private function verify_and_finalize_version() {
        global $wpdb;

        $columns = $wpdb->get_col( "DESCRIBE {$this->table_name}", 0 );

        if ( ! is_array( $columns ) || empty( $columns ) ) {
            return;
        }

        $required_columns = array( 'id', 'payment_method', 'payment_status', 'created_at', 'updated_at' );
        $legacy_columns   = array( 'trip_id', 'customer_name', 'customer_email', 'customer_phone', 'stripe_reference', 'notes' );

        foreach ( $required_columns as $req ) {
            if ( ! in_array( $req, $columns, true ) ) {
                error_log( "ILM Trip Manager final schema verification failed: missing required column {$req}." );
                return;
            }
        }

        foreach ( $legacy_columns as $leg ) {
            if ( in_array( $leg, $columns, true ) ) {
                error_log( "ILM Trip Manager final schema verification failed: legacy column {$leg} still present." );
                return;
            }
        }

        update_option( self::DB_VERSION_OPTION, self::TARGET_DB_VERSION );
    }

    /**
     * Insert a new payment entry.
     *
     * @param array $data Data to insert.
     * @return int|false Insert ID on success, false on error.
     */
    public function insert_entry( $data ) {
        global $wpdb;

        $defaults = array(
            'created_at' => current_time( 'mysql' ),
            'updated_at' => current_time( 'mysql' ),
        );
        $data = wp_parse_args( $data, $defaults );

        $valid_keys = array( 'payment_method', 'payment_status', 'created_at', 'updated_at' );
        $filtered_data = array_intersect_key( $data, array_flip( $valid_keys ) );

        $inserted = $wpdb->insert(
            $this->table_name,
            $filtered_data
        );

        if ( $inserted ) {
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Update an existing payment entry.
     *
     * @param int   $id   Entry ID.
     * @param array $data Data to update.
     * @return int|false Number of rows affected, false on error.
     */
    public function update_entry( $id, $data ) {
        global $wpdb;
        
        $data['updated_at'] = current_time( 'mysql' );

        $valid_keys = array( 'payment_method', 'payment_status', 'created_at', 'updated_at' );
        $filtered_data = array_intersect_key( $data, array_flip( $valid_keys ) );

        return $wpdb->update(
            $this->table_name,
            $filtered_data,
            array( 'id' => $id )
        );
    }

    /**
     * Get a single entry by ID.
     */
    public function get_entry( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table_name} WHERE id = %d", $id ) );
    }

    /**
     * Get a paginated and filtered list of entries.
     */
    public function get_entries( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'search'         => '',
            'payment_method' => '',
            'payment_status' => '',
            'date_from'      => '',
            'date_to'        => '',
            'paged'          => 1,
            'per_page'       => 20,
            'orderby'        => 'created_at',
            'order'          => 'DESC'
        );

        $args = wp_parse_args( $args, $defaults );

        $where = "WHERE 1=1";
        $query_args = array();

        if ( ! empty( $args['search'] ) && is_numeric( $args['search'] ) ) {
            $where .= " AND id = %d";
            $query_args[] = intval( $args['search'] );
        }

        if ( ! empty( $args['payment_method'] ) ) {
            $where .= " AND payment_method = %s";
            $query_args[] = sanitize_text_field( $args['payment_method'] );
        }

        if ( ! empty( $args['payment_status'] ) ) {
            $where .= " AND payment_status = %s";
            $query_args[] = sanitize_text_field( $args['payment_status'] );
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where .= " AND created_at >= %s";
            $query_args[] = sanitize_text_field( $args['date_from'] ) . ' 00:00:00';
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where .= " AND created_at <= %s";
            $query_args[] = sanitize_text_field( $args['date_to'] ) . ' 23:59:59';
        }

        // Pagination
        $offset = ( $args['paged'] - 1 ) * $args['per_page'];
        $limit = $args['per_page'];

        // Order
        $allowed_orderby = array( 'id', 'payment_method', 'payment_status', 'created_at' );
        $orderby = in_array( $args['orderby'], $allowed_orderby ) ? $args['orderby'] : 'created_at';
        $order = ( strtoupper( $args['order'] ) === 'ASC' ) ? 'ASC' : 'DESC';

        $sql = "SELECT id, payment_method, payment_status, created_at FROM {$this->table_name} {$where} ORDER BY {$orderby} {$order} LIMIT %d, %d";
        
        $query_args[] = $offset;
        $query_args[] = $limit;

        return $wpdb->get_results( $wpdb->prepare( $sql, $query_args ) );
    }

    /**
     * Get the total count of entries for pagination.
     */
    public function get_entry_count( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'search'         => '',
            'payment_method' => '',
            'payment_status' => '',
            'date_from'      => '',
            'date_to'        => '',
        );

        $args = wp_parse_args( $args, $defaults );

        $where = "WHERE 1=1";
        $query_args = array();

        if ( ! empty( $args['search'] ) && is_numeric( $args['search'] ) ) {
            $where .= " AND id = %d";
            $query_args[] = intval( $args['search'] );
        }

        if ( ! empty( $args['payment_method'] ) ) {
            $where .= " AND payment_method = %s";
            $query_args[] = sanitize_text_field( $args['payment_method'] );
        }

        if ( ! empty( $args['payment_status'] ) ) {
            $where .= " AND payment_status = %s";
            $query_args[] = sanitize_text_field( $args['payment_status'] );
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where .= " AND created_at >= %s";
            $query_args[] = sanitize_text_field( $args['date_from'] ) . ' 00:00:00';
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where .= " AND created_at <= %s";
            $query_args[] = sanitize_text_field( $args['date_to'] ) . ' 23:59:59';
        }

        $sql = "SELECT COUNT(id) FROM {$this->table_name} {$where}";
        
        if ( ! empty( $query_args ) ) {
            return $wpdb->get_var( $wpdb->prepare( $sql, $query_args ) );
        } else {
            return $wpdb->get_var( $sql );
        }
    }
}

