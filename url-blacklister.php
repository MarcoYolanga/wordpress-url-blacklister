<?php
/**
 * Plugin Name: Url Blacklister
 * Description: Logga le navigazioni del sito, individua gli URL più colpiti e blocca gli IP che li visitano (con wildcard, scadenza configurabile, sincronizzazione .htaccess).
 * Version: 1.0.0
 * Author: Marco Bordino
 * License: GPL-2.0-or-later
 * Text Domain: url-blacklister
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UBLIST_VERSION', '1.0.0' );
define( 'UBLIST_FILE', __FILE__ );
define( 'UBLIST_PATH', plugin_dir_path( __FILE__ ) );
define( 'UBLIST_URL', plugin_dir_url( __FILE__ ) );
define( 'UBLIST_TABLE_LOG', 'ublist_log' );
define( 'UBLIST_TABLE_RULES', 'ublist_rules' );
define( 'UBLIST_OPTION', 'ublist_settings' );
define( 'UBLIST_HTACCESS_MARKER', 'UrlBlacklister' );
define( 'UBLIST_CRON_RETENTION', 'ublist_log_cleanup' );
define( 'UBLIST_CRON_PURGE', 'ublist_rules_purge' );

require_once UBLIST_PATH . 'includes/class-glob.php';
require_once UBLIST_PATH . 'includes/class-htaccess.php';
require_once UBLIST_PATH . 'includes/class-activator.php';
require_once UBLIST_PATH . 'includes/class-deactivator.php';
require_once UBLIST_PATH . 'includes/class-logger.php';
require_once UBLIST_PATH . 'includes/class-blocker.php';

if ( is_admin() ) {
	require_once UBLIST_PATH . 'admin/class-admin.php';
}

register_activation_hook( __FILE__, [ 'UBList_Activator', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'UBList_Deactivator', 'deactivate' ] );

function ublist_settings() {
	$defaults = [
		'log_retention_days'  => 30,
		'block_default_days'  => 7,
		'ip_header'           => 'auto',
		'write_htaccess'      => 1,
		'excluded_paths'      => "/wp-admin\n/wp-login.php",
		'excluded_ips'        => '',
	];
	$saved = get_option( UBLIST_OPTION, [] );
	if ( ! is_array( $saved ) ) {
		$saved = [];
	}
	return array_merge( $defaults, $saved );
}

add_action( 'plugins_loaded', [ 'UBList_Blocker', 'maybe_block' ], 1 );
add_action( 'init', [ 'UBList_Logger', 'log_request' ], 99 );

add_action( UBLIST_CRON_RETENTION, [ 'UBList_Logger', 'cron_cleanup' ] );
add_action( UBLIST_CRON_PURGE, [ 'UBList_Blocker', 'cron_purge_expired' ] );

if ( is_admin() ) {
	add_action( 'plugins_loaded', [ 'UBList_Admin', 'init' ], 5 );
}
