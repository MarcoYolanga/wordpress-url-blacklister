<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

if ( ! defined( 'UBLIST_HTACCESS_MARKER' ) ) {
	define( 'UBLIST_HTACCESS_MARKER', 'UrlBlacklister' );
}

$tables = [ $wpdb->prefix . 'ublist_log', $wpdb->prefix . 'ublist_rules' ];
foreach ( $tables as $t ) {
	$wpdb->query( "DROP TABLE IF EXISTS $t" );
}

delete_option( 'ublist_settings' );
delete_transient( 'ublist_active_ip_rules' );
delete_transient( 'ublist_active_url_rules' );

wp_clear_scheduled_hook( 'ublist_log_cleanup' );
wp_clear_scheduled_hook( 'ublist_rules_purge' );

$htaccess = ABSPATH . '.htaccess';
if ( file_exists( $htaccess ) && is_writable( $htaccess ) ) {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	insert_with_markers( $htaccess, UBLIST_HTACCESS_MARKER, [] );
}
