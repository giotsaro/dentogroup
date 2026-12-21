<?php
/**
 * Plugin Name: DentoGroup Booking Manager
 * Plugin URI:  https://dentogroup.ge
 * Description: ჩაწერების სრული მართვა — Rate limiting, Email notifications, WhatsApp, Calendar .ics, Excel Export, Reminders.
 * Version:     2.1.0
 * Author:      DentoGroup
 * Text Domain: dgb
 * License:     GPLv2
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'DGB_VERSION', '2.1.0' );
define( 'DGB_DIR',     plugin_dir_path( __FILE__ ) );
define( 'DGB_URI',     plugin_dir_url( __FILE__ ) );

// Table name helper — safe to call any time after $wpdb is available
function dgb_get_table() {
    global $wpdb;
    return $wpdb->prefix . 'dg_bookings';
}

// Load all classes
$dgb_classes = [
    'class-db', 'class-notify', 'class-email', 'class-export',
    'class-api', 'class-admin', 'class-frontend', 'class-cron',
];
foreach ( $dgb_classes as $f ) {
    $file = DGB_DIR . 'includes/' . $f . '.php';
    if ( file_exists( $file ) ) {
        require_once $file;
    }
}

register_activation_hook( __FILE__,  [ 'DGB_DB',   'install'    ] );
register_deactivation_hook( __FILE__, [ 'DGB_Cron', 'deactivate' ] );

add_action( 'plugins_loaded', function () {
    // WP Pusher updates don't run the activation hook: upgrade here.
    if ( get_option( 'dgb_version' ) !== DGB_VERSION ) {
        DGB_DB::install();          // updates dgb_version
        DGB_Email::cleanup_ics();   // remove old public .ics files
    }
    DGB_Admin::init();
    DGB_Frontend::init();
    DGB_API::init();
    DGB_Cron::init();
} );
