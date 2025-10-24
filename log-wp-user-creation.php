<?php
/*
Plugin Name: Log WP User Creation
Plugin URI: https://github.com/BeAPI/log-wp-user-creation
Description: Log all WordPress user creation with origin tracking (IP, backtrace, source detection)
Version: 1.0.0
Author: Be API
Author URI: https://beapi.fr
Network: true
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Text Domain: log-wp-user-creation
Domain Path: /languages
Requires at least: 5.5
Requires PHP: 7.0
*/

defined( 'ABSPATH' ) or exit;

// Define configuration constants
if (!defined('LWUC_LOG_IP')) {
    define('LWUC_LOG_IP', true); // Set to false to disable IP logging
}

// Plugin activation and deactivation hooks
register_activation_hook(__FILE__, 'lwuc_activate');
register_deactivation_hook(__FILE__, 'lwuc_deactivate');

/**
 * Plugin activation hook
 */
function lwuc_activate() {
    // Schedule the daily cleanup event if not already scheduled
    if (!wp_next_scheduled('lwuc_daily_cleanup')) {
        wp_schedule_event(time(), 'daily', 'lwuc_daily_cleanup');
    }
}

/**
 * Plugin deactivation hook
 */
function lwuc_deactivate() {
    // Clear the scheduled event
    $timestamp = wp_next_scheduled('lwuc_daily_cleanup');
    if ($timestamp) {
        wp_unschedule_event($timestamp, 'lwuc_daily_cleanup');
    }
}

class Log_WP_User_Creation
{
    public $query;
    public $user_creation_data;
    public static $instance;

    function __construct() {
        // Setup variables
        define( 'LWUC_VERSION', '1.0.0' );
        define( 'LWUC_DIR', dirname( __FILE__ ) );
        define( 'LWUC_URL', plugins_url( '', __FILE__ ) );
        define( 'LWUC_BASENAME', plugin_basename( __FILE__ ) );

        add_action( 'init', [ $this, 'init' ] );
        add_action( 'admin_menu', [ $this, 'admin_menu' ] );
        add_action( 'network_admin_menu', [ $this, 'network_admin_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'admin_scripts' ] );
        add_action( 'lwuc_daily_cleanup', [ $this, 'cleanup' ] );
        add_action( 'wp_ajax_lwuc_query', [ $this, 'lwuc_query' ] );
        add_action( 'wp_ajax_lwuc_network_query', [ $this, 'lwuc_network_query' ] );
        add_action( 'wp_ajax_lwuc_clear', [ $this, 'lwuc_clear' ] );
        add_action( 'wp_ajax_lwuc_network_clear', [ $this, 'lwuc_network_clear' ] );
        
        // Hook into user creation
        add_action( 'user_register', [ $this, 'capture_user_creation' ], 10, 1 );
        add_action( 'wp_insert_user', [ $this, 'capture_user_creation' ], 10, 1 );
    }

    public static function instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self;
        }
        return self::$instance;
    }

    function init() {
        include( LWUC_DIR . '/includes/class-upgrade.php' );
        include( LWUC_DIR . '/includes/class-query.php' );

        new LWUC_Upgrade();
        $this->query = new LWUC_Query();
    }

    function cleanup() {
        global $wpdb;

        $now = current_time( 'timestamp' );
        $expires = apply_filters( 'lwuc_expiration_days', 30 );
        $expires = date( 'Y-m-d H:i:s', strtotime( '-' . $expires . ' days', $now ) );
        $blog_id = $this->get_current_blog_id();
        
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->base_prefix}lwuc_log WHERE date_added < %s AND blog_id = %d",
            $expires,
            $blog_id
        ));
    }

    function admin_menu() {
        add_management_page( 'Log WP User Creation', 'Log WP User Creation', 'manage_options', 'log-wp-user-creation', [ $this, 'settings_page' ] );
    }
    
    function network_admin_menu() {
        if (!function_exists('is_multisite') || !is_multisite()) {
            return;
        }
        
        add_submenu_page(
            'settings.php', // Parent slug
            'Log WP User Creation', // Page title
            'Log WP User Creation', // Menu title
            'manage_network_options', // Capability
            'log-wp-user-creation-network', // Menu slug
            [ $this, 'network_settings_page' ] // Callback function
        );
    }

    function settings_page() {
        include( LWUC_DIR . '/templates/page-settings.php' );
    }
    
    function network_settings_page() {
        include( LWUC_DIR . '/templates/page-network-settings.php' );
    }

    function admin_scripts( $hook ) {
        if ( 'tools_page_log-wp-user-creation' == $hook || 'settings_page_log-wp-user-creation-network' == $hook ) {
            wp_enqueue_script( 'lwuc', LWUC_URL . '/assets/js/admin.js', [ 'jquery' ] );
            wp_enqueue_style( 'lwuc', LWUC_URL . '/assets/css/admin.css' );
            wp_enqueue_style( 'media-views' );
        }
    }

    function validate() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die();
        }

        check_ajax_referer( 'lwuc_nonce' );
    }
    
    function validate_network() {
        if ( ! current_user_can( 'manage_network_options' ) ) {
            wp_die();
        }

        check_ajax_referer( 'lwuc_network_nonce' );
    }

    function lwuc_query() {
        $this->validate();

        $output = [
            'rows'  => LWUC()->query->get_results( $_POST['data'] ),
            'pager' => LWUC()->query->paginate()
        ];

        wp_send_json( $output );
    }
    
    function lwuc_network_query() {
        $this->validate_network();

        $output = [
            'rows'  => LWUC()->query->get_network_results( $_POST['data'] ),
            'pager' => LWUC()->query->paginate()
        ];

        wp_send_json( $output );
    }

    function lwuc_clear() {
        $this->validate();

        LWUC()->query->truncate_table();
        wp_send_json_success();
    }
    
    function lwuc_network_clear() {
        $this->validate_network();

        $blog_id = isset($_POST['data']['blog_id']) ? (int)$_POST['data']['blog_id'] : 0;
        LWUC()->query->truncate_network_table($blog_id);
        wp_send_json_success();
    }

    function capture_user_creation( $user_id ) {
        // Get user data
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return;
        }

        // Store the user creation data
        $this->user_creation_data = [
            'user_id' => $user_id,
            'user_login' => $user->user_login,
            'user_email' => $user->user_email,
            'user_roles' => implode(', ', $user->roles),
            'created_by_user_id' => get_current_user_id(),
            'ip_address' => LWUC_LOG_IP ? $this->get_client_ip() : '',
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '',
            'request_uri' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '',
            'referer' => isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '',
            'source' => $this->detect_source(),
            'backtrace' => $this->get_user_creation_backtrace(),
            'cookies' => $this->get_cookie_names(),
            'is_ajax' => wp_doing_ajax(),
            'is_rest' => defined('REST_REQUEST') && REST_REQUEST,
            'is_cli' => defined('WP_CLI') && WP_CLI,
            'is_admin' => is_admin(),
            'is_frontend' => !is_admin() && !wp_doing_ajax() && !(defined('REST_REQUEST') && REST_REQUEST)
        ];
        
        // Log the user creation
        $this->log_user_creation();
    }
    
    function detect_source() {
        $source = 'unknown';
        
        if ( defined('WP_CLI') && WP_CLI ) {
            $source = 'cli';
        } elseif ( defined('REST_REQUEST') && REST_REQUEST ) {
            $source = 'rest';
        } elseif ( wp_doing_ajax() ) {
            $source = 'ajax';
        } elseif ( is_admin() ) {
            $source = 'admin';
        } elseif ( !is_admin() ) {
            $source = 'frontend';
        }
        
        return $source;
    }
    
    function get_user_creation_backtrace() {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15);
        $trace = [];
        
        foreach ($backtrace as $item) {
            // Skip our own plugin files
            if (!isset($item['file']) || strpos($item['file'], 'wp-content/plugins/log-wp-user-creation') !== false) {
                continue;
            }
            
            // Skip WordPress core files for cleaner trace
            if (isset($item['file']) && strpos($item['file'], 'wp-includes/') !== false) {
                //continue;
            }
            
            $trace[] = [
                'file' => isset($item['file']) ? $item['file'] : '',
                'line' => isset($item['line']) ? $item['line'] : '',
                'function' => isset($item['function']) ? $item['function'] : '',
                'class' => isset($item['class']) ? $item['class'] : '',
                'type' => isset($item['type']) ? $item['type'] : ''
            ];
        }
        
        return $trace;
    }
    
    /**
     * Get client IP address
     */
    function get_client_ip() {
        $ip = '';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return $ip;
    }
    
    /**
     * Get cookie names (not values)
     */
    function get_cookie_names() {
        if (empty($_COOKIE)) {
            return '';
        }
        
        return implode(', ', array_keys($_COOKIE));
    }
    
    /**
     * Get current blog ID for multisite
     */
    function get_current_blog_id() {
        if (function_exists('is_multisite') && is_multisite()) {
            return get_current_blog_id();
        }
        
        return 1; // Default blog ID for non-multisite
    }
    
    function log_user_creation() {
        global $wpdb;
        
        if (empty($this->user_creation_data)) {
            return;
        }
        
        // Allow filtering user creation logs
        $should_log = apply_filters('lwuc_should_log_user_creation', true, $this->user_creation_data);
        
        if (!$should_log) {
            return;
        }
        
        $data = [
            'blog_id' => $this->get_current_blog_id(),
            'user_id' => $this->user_creation_data['user_id'],
            'user_login' => $this->user_creation_data['user_login'],
            'user_email' => $this->user_creation_data['user_email'],
            'user_roles' => $this->user_creation_data['user_roles'],
            'created_by_user_id' => $this->user_creation_data['created_by_user_id'],
            'ip_address' => $this->user_creation_data['ip_address'],
            'user_agent' => $this->user_creation_data['user_agent'],
            'request_uri' => $this->user_creation_data['request_uri'],
            'referer' => $this->user_creation_data['referer'],
            'source' => $this->user_creation_data['source'],
            'backtrace' => json_encode($this->user_creation_data['backtrace']),
            'cookies' => $this->user_creation_data['cookies'],
            'is_ajax' => $this->user_creation_data['is_ajax'] ? 1 : 0,
            'is_rest' => $this->user_creation_data['is_rest'] ? 1 : 0,
            'is_cli' => $this->user_creation_data['is_cli'] ? 1 : 0,
            'is_admin' => $this->user_creation_data['is_admin'] ? 1 : 0,
            'is_frontend' => $this->user_creation_data['is_frontend'] ? 1 : 0,
            'date_added' => current_time('mysql')
        ];

        /**
         * Filter the data before inserting into database
         * 
         * @param array $data The data to be inserted
         * @param array $user_creation_data The original user creation data
         */
        $data = apply_filters('lwuc_pre_insert_data', $data, $this->user_creation_data);
        
        // Log the user creation
        $wpdb->insert($wpdb->base_prefix . 'lwuc_log', $data);
        
        // Reset data
        $this->user_creation_data = null;
    }
    
    /**
     * Returns human readable time difference between given time and now
     *
     * @param string $time MySQL time string
     * @return string Human readable time difference
     */
    function time_since( $time ) {
        return human_time_diff( strtotime( $time ), current_time( 'timestamp' ) );
    }
}

function LWUC() {
    return Log_WP_User_Creation::instance();
}

LWUC();
