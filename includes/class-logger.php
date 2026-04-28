<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UBList_Logger {

	public static function get_client_ip() {
		$settings = ublist_settings();
		$mode     = isset( $settings['ip_header'] ) ? $settings['ip_header'] : 'auto';

		$candidates = [];
		if ( $mode === 'cf' ) {
			$candidates = [ 'HTTP_CF_CONNECTING_IP' ];
		} elseif ( $mode === 'xff' ) {
			$candidates = [ 'HTTP_X_FORWARDED_FOR' ];
		} elseif ( $mode === 'remote' ) {
			$candidates = [ 'REMOTE_ADDR' ];
		} else {
			$candidates = [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ];
		}

		foreach ( $candidates as $key ) {
			if ( empty( $_SERVER[ $key ] ) ) {
				continue;
			}
			$val = $_SERVER[ $key ];
			if ( strpos( $val, ',' ) !== false ) {
				$parts = explode( ',', $val );
				$val   = trim( $parts[0] );
			}
			$val = trim( $val );
			if ( filter_var( $val, FILTER_VALIDATE_IP ) ) {
				return $val;
			}
		}
		return isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
	}

	public static function normalize_path( $request_uri ) {
		$path = parse_url( $request_uri, PHP_URL_PATH );
		if ( ! is_string( $path ) || $path === '' ) {
			$path = '/';
		}
		return $path;
	}

	public static function should_skip() {
		if ( wp_doing_cron() ) {
			return true;
		}
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			$action = isset( $_REQUEST['action'] ) ? (string) $_REQUEST['action'] : '';
			if ( strpos( $action, 'ublist_' ) === 0 ) {
				return true;
			}
		}
		$settings = ublist_settings();
		$path     = self::normalize_path( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/' );
		$ip       = self::get_client_ip();

		foreach ( self::lines( $settings['excluded_paths'] ) as $p ) {
			if ( UBList_Glob::match( $p, $path ) ) {
				return true;
			}
		}
		foreach ( self::lines( $settings['excluded_ips'] ) as $p ) {
			if ( UBList_Glob::match( $p, $ip ) ) {
				return true;
			}
		}
		return false;
	}

	public static function lines( $text ) {
		$out = [];
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( $line !== '' ) {
				$out[] = $line;
			}
		}
		return $out;
	}

	public static function log_request() {
		if ( self::should_skip() ) {
			return;
		}
		global $wpdb;
		$table = $wpdb->prefix . UBLIST_TABLE_LOG;

		$ip       = self::get_client_ip();
		$method   = isset( $_SERVER['REQUEST_METHOD'] ) ? substr( (string) $_SERVER['REQUEST_METHOD'], 0, 8 ) : '';
		$url_full = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		$url_path = self::normalize_path( $url_full );
		$ua       = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( (string) $_SERVER['HTTP_USER_AGENT'], 0, 512 ) : '';
		$ref      = isset( $_SERVER['HTTP_REFERER'] ) ? substr( (string) $_SERVER['HTTP_REFERER'], 0, 512 ) : '';

		$wpdb->insert(
			$table,
			[
				'ts'         => current_time( 'mysql' ),
				'ip'         => $ip,
				'method'     => $method,
				'url_path'   => substr( $url_path, 0, 255 ),
				'url_full'   => substr( $url_full, 0, 2048 ),
				'status'     => 200,
				'user_agent' => $ua,
				'referer'    => $ref,
			],
			[ '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' ]
		);
	}

	public static function cron_cleanup() {
		global $wpdb;
		$settings = ublist_settings();
		$days     = max( 1, (int) $settings['log_retention_days'] );
		$table    = $wpdb->prefix . UBLIST_TABLE_LOG;
		$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE ts < (NOW() - INTERVAL %d DAY)", $days ) );
	}
}
