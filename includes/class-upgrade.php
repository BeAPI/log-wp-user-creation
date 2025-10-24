<?php
/**
 * Upgrade class for Log WP User Creation plugin
 *
 * @package Log_WP_User_Creation
 * @since 1.0.0
 */

defined( 'ABSPATH' ) or exit;

class LWUC_Upgrade
{
    public function __construct() {
        add_action( 'admin_init', [ $this, 'check_version' ] );
    }

    public function check_version() {
        $version = get_option( 'lwuc_version' );
        
        if ( $version !== LWUC_VERSION ) {
            $this->upgrade();
            update_option( 'lwuc_version', LWUC_VERSION );
        }
    }

    public function upgrade() {
        $this->create_table();
    }

    private function create_table() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        
        $table_name = $wpdb->base_prefix . 'lwuc_log';
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            blog_id bigint(20) NOT NULL DEFAULT 1,
            user_id bigint(20) NOT NULL,
            user_login varchar(60) NOT NULL,
            user_email varchar(100) NOT NULL,
            user_roles text,
            created_by_user_id bigint(20) DEFAULT 0,
            ip_address varchar(45),
            user_agent text,
            request_uri text,
            referer text,
            source varchar(20) DEFAULT 'unknown',
            backtrace longtext,
            cookies text,
            is_ajax tinyint(1) DEFAULT 0,
            is_rest tinyint(1) DEFAULT 0,
            is_cli tinyint(1) DEFAULT 0,
            is_admin tinyint(1) DEFAULT 0,
            is_frontend tinyint(1) DEFAULT 0,
            date_added datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY blog_id (blog_id),
            KEY user_id (user_id),
            KEY created_by_user_id (created_by_user_id),
            KEY source (source),
            KEY date_added (date_added)
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}

