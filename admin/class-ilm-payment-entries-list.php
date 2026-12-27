<?php
namespace IlmTours\TripManager;

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Payment_Entries_List extends \WP_List_Table {

    public function __construct() {
        parent::__construct( array(
            'singular' => __( 'Payment Entry', 'ilm-trip-manager' ),
            'plural'   => __( 'Payment Entries', 'ilm-trip-manager' ),
            'ajax'     => false
        ) );
    }

    public function no_items() {
        if ( isset( $_REQUEST['s'] ) || isset( $_REQUEST['payment_method'] ) || isset( $_REQUEST['payment_status'] ) ) {
            _e( 'No payment entries match your filters.', 'ilm-trip-manager' );
        } else {
            _e( 'No payment entries found.', 'ilm-trip-manager' );
        }
    }

    public function get_columns() {
        return array(
            'id'             => __( 'ID', 'ilm-trip-manager' ),
            'payment_method' => __( 'Payment Method', 'ilm-trip-manager' ),
            'payment_status' => __( 'Payment Status', 'ilm-trip-manager' ),
            'created_at'     => __( 'Created', 'ilm-trip-manager' ),
            'actions'        => __( 'Actions', 'ilm-trip-manager' ),
        );
    }

    protected function get_sortable_columns() {
        return array(
            'id'             => array( 'id', false ),
            'payment_method' => array( 'payment_method', false ),
            'payment_status' => array( 'payment_status', false ),
            'created_at'     => array( 'created_at', true ) // True means already sorted
        );
    }

    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'id':
                return esc_html( $item->id );
            case 'payment_method':
                return 'online' === $item->payment_method ? __( 'Online Payment', 'ilm-trip-manager' ) : __( 'Payment at Our Office', 'ilm-trip-manager' );
            case 'payment_status':
                return 'pending' === $item->payment_status ? __( 'Pending', 'ilm-trip-manager' ) : __( 'Pay at Office', 'ilm-trip-manager' );
            case 'created_at':
                return date_i18n( 'j M Y H:i', strtotime( $item->created_at ) );
            case 'actions':
                $view_url = add_query_arg( array(
                    'page'   => 'ilm-trip-payment-entries',
                    'action' => 'view',
                    'id'     => $item->id
                ), admin_url( 'edit.php?post_type=trip-packages' ) );
                return sprintf( '<a href="%s">%s</a>', esc_url( $view_url ), __( 'View', 'ilm-trip-manager' ) );
            default:
                return '';
        }
    }

    protected function extra_tablenav( $which ) {
        if ( 'top' === $which ) {
            $current_method = isset( $_REQUEST['payment_method'] ) ? sanitize_text_field( $_REQUEST['payment_method'] ) : '';
            $current_status = isset( $_REQUEST['payment_status'] ) ? sanitize_text_field( $_REQUEST['payment_status'] ) : '';
            ?>
            <div class="alignleft actions">
                <select name="payment_method">
                    <option value=""><?php _e( 'All Methods', 'ilm-trip-manager' ); ?></option>
                    <option value="online" <?php selected( $current_method, 'online' ); ?>><?php _e( 'Online Payment', 'ilm-trip-manager' ); ?></option>
                    <option value="office" <?php selected( $current_method, 'office' ); ?>><?php _e( 'Payment at Our Office', 'ilm-trip-manager' ); ?></option>
                </select>

                <select name="payment_status">
                    <option value=""><?php _e( 'All Statuses', 'ilm-trip-manager' ); ?></option>
                    <option value="pending" <?php selected( $current_status, 'pending' ); ?>><?php _e( 'Pending', 'ilm-trip-manager' ); ?></option>
                    <option value="pay_at_office" <?php selected( $current_status, 'pay_at_office' ); ?>><?php _e( 'Pay at Office', 'ilm-trip-manager' ); ?></option>
                </select>
                
                <input type="date" name="date_from" value="<?php echo isset( $_REQUEST['date_from'] ) ? esc_attr( $_REQUEST['date_from'] ) : ''; ?>" placeholder="Date From">
                <input type="date" name="date_to" value="<?php echo isset( $_REQUEST['date_to'] ) ? esc_attr( $_REQUEST['date_to'] ) : ''; ?>" placeholder="Date To">

                <?php submit_button( __( 'Filter', 'ilm-trip-manager' ), '', 'filter_action', false, array( 'id' => 'post-query-submit' ) ); ?>
            </div>
            <?php
        }
    }

    public function prepare_items() {
        $columns  = $this->get_columns();
        $hidden   = array();
        $sortable = $this->get_sortable_columns();

        $this->_column_headers = array( $columns, $hidden, $sortable );

        $per_page     = 20;
        $current_page = $this->get_pagenum();

        $args = array(
            'paged'          => $current_page,
            'per_page'       => $per_page,
            'search'         => isset( $_REQUEST['s'] ) ? sanitize_text_field( $_REQUEST['s'] ) : '',
            'payment_method' => isset( $_REQUEST['payment_method'] ) ? sanitize_text_field( $_REQUEST['payment_method'] ) : '',
            'payment_status' => isset( $_REQUEST['payment_status'] ) ? sanitize_text_field( $_REQUEST['payment_status'] ) : '',
            'date_from'      => isset( $_REQUEST['date_from'] ) ? sanitize_text_field( $_REQUEST['date_from'] ) : '',
            'date_to'        => isset( $_REQUEST['date_to'] ) ? sanitize_text_field( $_REQUEST['date_to'] ) : '',
            'orderby'        => isset( $_REQUEST['orderby'] ) ? sanitize_text_field( $_REQUEST['orderby'] ) : 'created_at',
            'order'          => isset( $_REQUEST['order'] ) ? sanitize_text_field( $_REQUEST['order'] ) : 'desc'
        );

        $db = new Db();
        $this->items = $db->get_entries( $args );
        $total_items = $db->get_entry_count( $args );

        $this->set_pagination_args( array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil( $total_items / $per_page )
        ) );
    }
}
