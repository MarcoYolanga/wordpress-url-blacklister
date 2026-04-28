<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UBList_Deactivator {

	public static function deactivate() {
		wp_clear_scheduled_hook( UBLIST_CRON_RETENTION );
		wp_clear_scheduled_hook( UBLIST_CRON_PURGE );
		UBList_Htaccess::clear();
		delete_transient( 'ublist_active_ip_rules' );
		delete_transient( 'ublist_active_url_rules' );
	}
}
