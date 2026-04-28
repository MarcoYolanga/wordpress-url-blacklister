<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UBList_Blocker {

	const CACHE_IP  = 'ublist_active_ip_rules';
	const CACHE_URL = 'ublist_active_url_rules';

	public static function get_active_rules( $type ) {
		$cache_key = $type === 'url' ? self::CACHE_URL : self::CACHE_IP;
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$table = $wpdb->prefix . UBLIST_TABLE_RULES;
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, pattern, expires_at FROM $table WHERE type = %s AND (expires_at IS NULL OR expires_at > NOW())",
				$type
			)
		);
		if ( ! is_array( $rows ) ) {
			$rows = [];
		}
		set_transient( $cache_key, $rows, 5 * MINUTE_IN_SECONDS );
		return $rows;
	}

	public static function flush_cache() {
		delete_transient( self::CACHE_IP );
		delete_transient( self::CACHE_URL );
	}

	public static function maybe_block() {
		$ip = UBList_Logger::get_client_ip();
		if ( empty( $ip ) ) {
			return;
		}

		$settings = ublist_settings();
		foreach ( UBList_Logger::lines( $settings['excluded_ips'] ) as $p ) {
			if ( UBList_Glob::match( $p, $ip ) ) {
				return;
			}
		}

		$ip_rules = self::get_active_rules( 'ip' );
		foreach ( $ip_rules as $rule ) {
			if ( UBList_Glob::match( $rule->pattern, $ip ) ) {
				self::increment_hits( (int) $rule->id );
				self::deny();
			}
		}

		$url_path = UBList_Logger::normalize_path( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/' );
		foreach ( UBList_Logger::lines( $settings['excluded_paths'] ) as $p ) {
			if ( UBList_Glob::match( $p, $url_path ) ) {
				return;
			}
		}
		$url_rules = self::get_active_rules( 'url' );
		foreach ( $url_rules as $rule ) {
			if ( UBList_Glob::match( $rule->pattern, $url_path ) ) {
				self::increment_hits( (int) $rule->id );
				self::add_ip_rule( $ip, sprintf( 'auto: matched %s', $rule->pattern ) );
				self::deny();
			}
		}
	}

	protected static function deny() {
		status_header( 403 );
		nocache_headers();
		wp_die( 'Forbidden', 'Forbidden', [ 'response' => 403 ] );
	}

	protected static function increment_hits( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . UBLIST_TABLE_RULES;
		$wpdb->query( $wpdb->prepare( "UPDATE $table SET hits = hits + 1 WHERE id = %d", $id ) );
	}

	public static function add_ip_rule( $pattern, $note = '', $days = null ) {
		$pattern = trim( (string) $pattern );
		if ( $pattern === '' ) {
			return false;
		}
		return self::add_rule( 'ip', $pattern, $note, $days );
	}

	public static function add_url_rule( $pattern, $note = '', $days = null ) {
		$pattern = trim( (string) $pattern );
		if ( $pattern === '' ) {
			return false;
		}
		return self::add_rule( 'url', $pattern, $note, $days );
	}

	public static function add_rule( $type, $pattern, $note = '', $days = null ) {
		global $wpdb;
		$table    = $wpdb->prefix . UBLIST_TABLE_RULES;
		$settings = ublist_settings();
		if ( $days === null ) {
			$days = (int) $settings['block_default_days'];
		} else {
			$days = (int) $days;
		}

		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM $table WHERE type = %s AND pattern = %s LIMIT 1",
				$type,
				$pattern
			)
		);
		$expires = $days > 0 ? date( 'Y-m-d H:i:s', current_time( 'timestamp' ) + $days * DAY_IN_SECONDS ) : null;

		if ( $existing ) {
			$wpdb->update(
				$table,
				[
					'expires_at' => $expires,
					'note'       => substr( (string) $note, 0, 255 ),
				],
				[ 'id' => (int) $existing ],
				[ '%s', '%s' ],
				[ '%d' ]
			);
			$id = (int) $existing;
		} else {
			$wpdb->insert(
				$table,
				[
					'type'       => $type,
					'pattern'    => substr( $pattern, 0, 255 ),
					'note'       => substr( (string) $note, 0, 255 ),
					'created_at' => current_time( 'mysql', true ),
					'expires_at' => $expires,
					'hits'       => 0,
				],
				[ '%s', '%s', '%s', '%s', '%s', '%d' ]
			);
			$id = (int) $wpdb->insert_id;
		}

		self::flush_cache();
		UBList_Htaccess::rebuild();
		return $id;
	}

	public static function delete_rule( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . UBLIST_TABLE_RULES;
		$wpdb->delete( $table, [ 'id' => (int) $id ], [ '%d' ] );
		self::flush_cache();
		UBList_Htaccess::rebuild();
	}

	public static function extend_rule( $id, $days ) {
		global $wpdb;
		$table = $wpdb->prefix . UBLIST_TABLE_RULES;
		$days  = max( 0, (int) $days );
		$expires = $days > 0 ? gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS ) : null;
		$wpdb->update(
			$table,
			[ 'expires_at' => $expires ],
			[ 'id' => (int) $id ],
			[ '%s' ],
			[ '%d' ]
		);
		self::flush_cache();
		UBList_Htaccess::rebuild();
	}

	public static function block_ips_for_url( $url_path, $note_suffix = '' ) {
		global $wpdb;
		$table_log = $wpdb->prefix . UBLIST_TABLE_LOG;
		$ips = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT ip FROM $table_log WHERE url_path = %s AND ip <> ''",
			$url_path
		) );
		$count = 0;
		foreach ( $ips as $ip ) {
			$note = sprintf( 'da %s', $url_path );
			if ( $note_suffix ) {
				$note .= ' ' . $note_suffix;
			}
			if ( self::add_ip_rule( $ip, $note ) ) {
				$count++;
			}
		}
		return $count;
	}

	public static function cron_purge_expired() {
		global $wpdb;
		$table = $wpdb->prefix . UBLIST_TABLE_RULES;
		$wpdb->query( "DELETE FROM $table WHERE expires_at IS NOT NULL AND expires_at < NOW()" );
		self::flush_cache();
		UBList_Htaccess::rebuild();
	}
}
