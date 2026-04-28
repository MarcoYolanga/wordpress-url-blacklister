<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UBList_Activator {

	public static function activate() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$log     = $wpdb->prefix . UBLIST_TABLE_LOG;
		$rules   = $wpdb->prefix . UBLIST_TABLE_RULES;

		$sql_log = "CREATE TABLE $log (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			ts DATETIME NOT NULL,
			ip VARCHAR(45) NOT NULL DEFAULT '',
			method VARCHAR(8) NOT NULL DEFAULT '',
			url_path VARCHAR(255) NOT NULL DEFAULT '',
			url_full VARCHAR(2048) NOT NULL DEFAULT '',
			status SMALLINT NOT NULL DEFAULT 0,
			user_agent VARCHAR(512) NOT NULL DEFAULT '',
			referer VARCHAR(512) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY ts (ts),
			KEY ip (ip),
			KEY url_path (url_path)
		) $charset;";

		$sql_rules = "CREATE TABLE $rules (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			type VARCHAR(8) NOT NULL DEFAULT 'ip',
			pattern VARCHAR(255) NOT NULL DEFAULT '',
			note VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			expires_at DATETIME NULL,
			hits BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY type_pattern (type, pattern),
			KEY expires_at (expires_at)
		) $charset;";

		dbDelta( $sql_log );
		dbDelta( $sql_rules );

		if ( ! wp_next_scheduled( UBLIST_CRON_RETENTION ) ) {
			wp_schedule_event( time() + 3600, 'daily', UBLIST_CRON_RETENTION );
		}
		if ( ! wp_next_scheduled( UBLIST_CRON_PURGE ) ) {
			wp_schedule_event( time() + 1800, 'daily', UBLIST_CRON_PURGE );
		}

		add_option( UBLIST_OPTION, ublist_settings() );
	}
}
