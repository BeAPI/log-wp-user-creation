<?php
/**
 * Query class for Log WP User Creation plugin
 *
 * @package Log_WP_User_Creation
 * @since 1.0.0
 */

defined( 'ABSPATH' ) or exit;

class LWUC_Query
{
    public $table_name;
    public $blog_id;

    public function __construct() {
        global $wpdb;
        
        $this->table_name = $wpdb->base_prefix . 'lwuc_log';
        $this->blog_id = $this->get_current_blog_id();
    }

    public function get_results( $data = [] ) {
        global $wpdb;

        $page = isset( $data['page'] ) ? (int) $data['page'] : 1;
        $per_page = isset( $data['per_page'] ) ? (int) $data['per_page'] : 20;
        $search = isset( $data['search'] ) ? sanitize_text_field( $data['search'] ) : '';
        $source = isset( $data['source'] ) ? sanitize_text_field( $data['source'] ) : '';
        $date_from = isset( $data['date_from'] ) ? sanitize_text_field( $data['date_from'] ) : '';
        $date_to = isset( $data['date_to'] ) ? sanitize_text_field( $data['date_to'] ) : '';

        $offset = ( $page - 1 ) * $per_page;

        $where_conditions = [ "blog_id = {$this->blog_id}" ];

        if ( ! empty( $search ) ) {
            $where_conditions[] = $wpdb->prepare(
                "(user_login LIKE %s OR user_email LIKE %s OR ip_address LIKE %s)",
                '%' . $search . '%',
                '%' . $search . '%',
                '%' . $search . '%'
            );
        }

        if ( ! empty( $source ) ) {
            $where_conditions[] = $wpdb->prepare( "source = %s", $source );
        }

        if ( ! empty( $date_from ) ) {
            $where_conditions[] = $wpdb->prepare( "date_added >= %s", $date_from . ' 00:00:00' );
        }

        if ( ! empty( $date_to ) ) {
            $where_conditions[] = $wpdb->prepare( "date_added <= %s", $date_to . ' 23:59:59' );
        }

        $where_clause = 'WHERE ' . implode( ' AND ', $where_conditions );

        $sql = "SELECT * FROM {$this->table_name} {$where_clause} ORDER BY date_added DESC LIMIT %d OFFSET %d";
        
        $results = $wpdb->get_results( $wpdb->prepare( $sql, $per_page, $offset ) );

        // Process results to add human readable data
        foreach ( $results as $result ) {
            $result->time_since = LWUC()->time_since( $result->date_added );
            $result->created_by_user = $this->get_user_display_name( $result->created_by_user_id );
            $result->backtrace_array = json_decode( $result->backtrace, true );
        }

        return $results;
    }

    public function get_network_results( $data = [] ) {
        global $wpdb;

        $page = isset( $data['page'] ) ? (int) $data['page'] : 1;
        $per_page = isset( $data['per_page'] ) ? (int) $data['per_page'] : 20;
        $search = isset( $data['search'] ) ? sanitize_text_field( $data['search'] ) : '';
        $source = isset( $data['source'] ) ? sanitize_text_field( $data['source'] ) : '';
        $blog_id = isset( $data['blog_id'] ) ? (int) $data['blog_id'] : 0;
        $date_from = isset( $data['date_from'] ) ? sanitize_text_field( $data['date_from'] ) : '';
        $date_to = isset( $data['date_to'] ) ? sanitize_text_field( $data['date_to'] ) : '';

        $offset = ( $page - 1 ) * $per_page;

        $where_conditions = [];

        if ( $blog_id > 0 ) {
            $where_conditions[] = $wpdb->prepare( "blog_id = %d", $blog_id );
        }

        if ( ! empty( $search ) ) {
            $where_conditions[] = $wpdb->prepare(
                "(user_login LIKE %s OR user_email LIKE %s OR ip_address LIKE %s)",
                '%' . $search . '%',
                '%' . $search . '%',
                '%' . $search . '%'
            );
        }

        if ( ! empty( $source ) ) {
            $where_conditions[] = $wpdb->prepare( "source = %s", $source );
        }

        if ( ! empty( $date_from ) ) {
            $where_conditions[] = $wpdb->prepare( "date_added >= %s", $date_from . ' 00:00:00' );
        }

        if ( ! empty( $date_to ) ) {
            $where_conditions[] = $wpdb->prepare( "date_added <= %s", $date_to . ' 23:59:59' );
        }

        $where_clause = ! empty( $where_conditions ) ? 'WHERE ' . implode( ' AND ', $where_conditions ) : '';

        $sql = "SELECT * FROM {$this->table_name} {$where_clause} ORDER BY date_added DESC LIMIT %d OFFSET %d";
        
        $results = $wpdb->get_results( $wpdb->prepare( $sql, $per_page, $offset ) );

        // Process results to add human readable data
        foreach ( $results as $result ) {
            $result->time_since = LWUC()->time_since( $result->date_added );
            $result->created_by_user = $this->get_user_display_name( $result->created_by_user_id );
            $result->blog_name = $this->get_blog_name( $result->blog_id );
            $result->backtrace_array = json_decode( $result->backtrace, true );
        }

        return $results;
    }

    public function paginate() {
        global $wpdb;

        $total = $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name} WHERE blog_id = {$this->blog_id}" );
        
        return [
            'total' => (int) $total,
            'per_page' => 20,
            'current_page' => 1
        ];
    }

    public function truncate_table() {
        global $wpdb;
        
        $wpdb->query( "DELETE FROM {$this->table_name} WHERE blog_id = {$this->blog_id}" );
    }

    public function truncate_network_table( $blog_id = 0 ) {
        global $wpdb;
        
        if ( $blog_id > 0 ) {
            $wpdb->query( $wpdb->prepare( "DELETE FROM {$this->table_name} WHERE blog_id = %d", $blog_id ) );
        } else {
            $wpdb->query( "DELETE FROM {$this->table_name}" );
        }
    }

    public function get_sources() {
        global $wpdb;
        
        $sources = $wpdb->get_col( 
            "SELECT DISTINCT source FROM {$this->table_name} WHERE blog_id = {$this->blog_id} ORDER BY source" 
        );
        
        return $sources;
    }

    public function get_network_sources() {
        global $wpdb;
        
        $sources = $wpdb->get_col( 
            "SELECT DISTINCT source FROM {$this->table_name} ORDER BY source" 
        );
        
        return $sources;
    }

    public function get_network_blogs() {
        if ( ! is_multisite() ) {
            return [];
        }

        $blogs = get_sites( [
            'number' => 1000,
            'fields' => 'ids'
        ] );

        $blog_list = [];
        foreach ( $blogs as $blog_id ) {
            $blog_list[] = [
                'id' => $blog_id,
                'name' => get_blog_option( $blog_id, 'blogname' ),
                'url' => get_blog_option( $blog_id, 'home' )
            ];
        }

        return $blog_list;
    }

    private function get_user_display_name( $user_id ) {
        if ( ! $user_id ) {
            return 'System';
        }

        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return 'Unknown User';
        }

        return $user->display_name ?: $user->user_login;
    }

    private function get_blog_name( $blog_id ) {
        if ( ! is_multisite() ) {
            return get_bloginfo( 'name' );
        }

        return get_blog_option( $blog_id, 'blogname' ) ?: 'Unknown Blog';
    }

    private function get_current_blog_id() {
        if ( function_exists('is_multisite') && is_multisite() ) {
            return get_current_blog_id();
        }
        
        return 1;
    }
}

