<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UBList_Admin {

	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_post_ublist_block_ip', [ __CLASS__, 'handle_block_ip' ] );
		add_action( 'admin_post_ublist_block_url_ips', [ __CLASS__, 'handle_block_url_ips' ] );
		add_action( 'admin_post_ublist_add_url_pattern', [ __CLASS__, 'handle_add_url_pattern' ] );
		add_action( 'admin_post_ublist_add_rule', [ __CLASS__, 'handle_add_rule' ] );
		add_action( 'admin_post_ublist_delete_rule', [ __CLASS__, 'handle_delete_rule' ] );
		add_action( 'admin_post_ublist_extend_rule', [ __CLASS__, 'handle_extend_rule' ] );
		add_action( 'admin_post_ublist_bulk_delete_ips', [ __CLASS__, 'handle_bulk_delete_ips' ] );
		add_action( 'admin_post_ublist_save_settings', [ __CLASS__, 'handle_save_settings' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
	}

	public static function assets( $hook ) {
		if ( strpos( (string) $hook, 'url-blacklister' ) === false ) {
			return;
		}
		wp_enqueue_style( 'ublist-admin', UBLIST_URL . 'assets/admin.css', [], UBLIST_VERSION );
	}

	public static function menu() {
		$cap = 'manage_options';
		add_menu_page(
			'Url Blacklister',
			'Url Blacklister',
			$cap,
			'url-blacklister',
			[ __CLASS__, 'page_log' ],
			'dashicons-shield',
			80
		);
		add_submenu_page( 'url-blacklister', 'Log navigazioni', 'Log navigazioni', $cap, 'url-blacklister', [ __CLASS__, 'page_log' ] );
		add_submenu_page( 'url-blacklister', 'URL più visitati', 'URL più visitati', $cap, 'url-blacklister-top', [ __CLASS__, 'page_top' ] );
		add_submenu_page( 'url-blacklister', 'Blacklist IP', 'Blacklist IP', $cap, 'url-blacklister-blacklist', [ __CLASS__, 'page_blacklist' ] );
		add_submenu_page( 'url-blacklister', 'Regole', 'Regole', $cap, 'url-blacklister-rules', [ __CLASS__, 'page_rules' ] );
		add_submenu_page( 'url-blacklister', 'Impostazioni', 'Impostazioni', $cap, 'url-blacklister-settings', [ __CLASS__, 'page_settings' ] );
	}

	protected static function require_cap() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accesso negato.' );
		}
	}

	public static function page_log() {
		self::require_cap();
		require UBLIST_PATH . 'admin/views/page-log.php';
	}

	public static function page_top() {
		self::require_cap();
		require UBLIST_PATH . 'admin/views/page-top-urls.php';
	}

	public static function page_blacklist() {
		self::require_cap();
		require UBLIST_PATH . 'admin/views/page-blacklist.php';
	}

	public static function page_rules() {
		self::require_cap();
		require UBLIST_PATH . 'admin/views/page-rules.php';
	}

	public static function page_settings() {
		self::require_cap();
		require UBLIST_PATH . 'admin/views/page-settings.php';
	}

	protected static function back( $page, $msg = null, $type = 'updated' ) {
		$args = [ 'page' => $page ];
		if ( $msg ) {
			$args['ublist_msg']  = rawurlencode( $msg );
			$args['ublist_type'] = $type;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_block_ip() {
		self::require_cap();
		check_admin_referer( 'ublist_block_ip' );
		$ip   = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$note = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : 'manuale';
		UBList_Blocker::add_ip_rule( $ip, $note );
		self::back( 'url-blacklister', 'IP bloccato: ' . $ip );
	}

	public static function handle_block_url_ips() {
		self::require_cap();
		check_admin_referer( 'ublist_block_url_ips' );
		$url = isset( $_POST['url_path'] ) ? sanitize_text_field( wp_unslash( $_POST['url_path'] ) ) : '';
		$n   = UBList_Blocker::block_ips_for_url( $url );
		self::back( 'url-blacklister-top', sprintf( '%d IP bloccati per %s', $n, $url ) );
	}

	public static function handle_add_url_pattern() {
		self::require_cap();
		check_admin_referer( 'ublist_add_url_pattern' );
		$pattern = isset( $_POST['pattern'] ) ? sanitize_text_field( wp_unslash( $_POST['pattern'] ) ) : '';
		UBList_Blocker::add_url_rule( $pattern, 'honeypot' );
		self::back( 'url-blacklister-rules', 'Pattern URL aggiunto: ' . $pattern );
	}

	public static function handle_add_rule() {
		self::require_cap();
		check_admin_referer( 'ublist_add_rule' );
		$type    = isset( $_POST['type'] ) && $_POST['type'] === 'url' ? 'url' : 'ip';
		$pattern = isset( $_POST['pattern'] ) ? sanitize_text_field( wp_unslash( $_POST['pattern'] ) ) : '';
		$note    = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
		$days    = isset( $_POST['days'] ) ? max( 0, (int) $_POST['days'] ) : null;
		if ( isset( $_POST['days'] ) && $_POST['days'] === '' ) {
			$days = null;
		}
		UBList_Blocker::add_rule( $type, $pattern, $note, $days );
		self::back( 'url-blacklister-rules', 'Regola aggiunta' );
	}

	public static function handle_delete_rule() {
		self::require_cap();
		check_admin_referer( 'ublist_delete_rule' );
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		UBList_Blocker::delete_rule( $id );
		self::back( 'url-blacklister-rules', 'Regola eliminata' );
	}

	public static function handle_extend_rule() {
		self::require_cap();
		check_admin_referer( 'ublist_extend_rule' );
		$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$days = isset( $_POST['days'] ) ? max( 0, (int) $_POST['days'] ) : 7;
		UBList_Blocker::extend_rule( $id, $days );
		self::back( 'url-blacklister-rules', 'Scadenza aggiornata' );
	}

	public static function handle_bulk_delete_ips() {
		self::require_cap();
		check_admin_referer( 'ublist_bulk_delete_ips' );
		$ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'intval', $_POST['ids'] ) : [];
		$n = 0;
		foreach ( $ids as $id ) {
			if ( $id > 0 ) {
				UBList_Blocker::delete_rule( $id );
				$n++;
			}
		}
		self::back( 'url-blacklister-blacklist', sprintf( '%d IP rimossi dalla blacklist', $n ) );
	}

	public static function handle_save_settings() {
		self::require_cap();
		check_admin_referer( 'ublist_save_settings' );
		$in = $_POST['settings'] ?? [];
		$clean = [
			'log_retention_days' => max( 1, (int) ( $in['log_retention_days'] ?? 30 ) ),
			'block_default_days' => max( 0, (int) ( $in['block_default_days'] ?? 7 ) ),
			'ip_header'          => in_array( ( $in['ip_header'] ?? 'auto' ), [ 'auto', 'remote', 'xff', 'cf' ], true ) ? $in['ip_header'] : 'auto',
			'write_htaccess'     => ! empty( $in['write_htaccess'] ) ? 1 : 0,
			'excluded_paths'     => isset( $in['excluded_paths'] ) ? sanitize_textarea_field( wp_unslash( $in['excluded_paths'] ) ) : '',
			'excluded_ips'       => isset( $in['excluded_ips'] ) ? sanitize_textarea_field( wp_unslash( $in['excluded_ips'] ) ) : '',
		];
		update_option( UBLIST_OPTION, $clean );
		UBList_Htaccess::rebuild();
		self::back( 'url-blacklister-settings', 'Impostazioni salvate' );
	}

	public static function notice() {
		if ( empty( $_GET['ublist_msg'] ) ) {
			return;
		}
		$type = ( $_GET['ublist_type'] ?? 'updated' ) === 'error' ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( rawurldecode( wp_unslash( $_GET['ublist_msg'] ) ) ) . '</p></div>';
	}

	public static function format_expiry( $expires_at ) {
		if ( empty( $expires_at ) ) {
			return '<span class="ublist-permanent">permanente</span>';
		}
		$ts  = strtotime( $expires_at . ' UTC' );
		$now = time();
		if ( $ts < $now ) {
			return '<span class="ublist-expired">scaduta</span>';
		}
		$diff = $ts - $now;
		$days = floor( $diff / DAY_IN_SECONDS );
		if ( $days >= 1 ) {
			return sprintf( '<span>tra %d giorni</span>', $days );
		}
		$hours = max( 1, floor( $diff / HOUR_IN_SECONDS ) );
		return sprintf( '<span>tra %d ore</span>', $hours );
	}
}
