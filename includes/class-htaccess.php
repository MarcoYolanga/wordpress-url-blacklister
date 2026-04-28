<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UBList_Htaccess {

	public static function file() {
		return ABSPATH . '.htaccess';
	}

	public static function rebuild() {
		$settings = ublist_settings();
		if ( empty( $settings['write_htaccess'] ) ) {
			return self::clear();
		}

		$file = self::file();
		if ( ! file_exists( $file ) ) {
			if ( ! is_writable( dirname( $file ) ) ) {
				return false;
			}
			@touch( $file );
		}
		if ( ! is_writable( $file ) ) {
			return false;
		}

		require_once ABSPATH . 'wp-admin/includes/misc.php';

		$lines = self::build_lines();
		return insert_with_markers( $file, UBLIST_HTACCESS_MARKER, $lines );
	}

	public static function clear() {
		$file = self::file();
		if ( ! file_exists( $file ) || ! is_writable( $file ) ) {
			return false;
		}
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		return insert_with_markers( $file, UBLIST_HTACCESS_MARKER, [] );
	}

	protected static function build_lines() {
		global $wpdb;
		$table = $wpdb->prefix . UBLIST_TABLE_RULES;
		$rows  = $wpdb->get_results(
			"SELECT pattern FROM $table WHERE type = 'ip' AND (expires_at IS NULL OR expires_at > NOW())"
		);

		$apache_tokens = [];
		$skipped       = [];
		foreach ( $rows as $r ) {
			$tok = self::pattern_to_apache( $r->pattern );
			if ( $tok === null ) {
				$skipped[] = $r->pattern;
			} else {
				$apache_tokens[ $tok ] = true;
			}
		}

		$lines = [];
		$lines[] = '# IP bloccati da Url Blacklister (rigenerato automaticamente)';
		if ( ! empty( $apache_tokens ) ) {
			$lines[] = '<RequireAll>';
			$lines[] = '    Require all granted';
			foreach ( array_keys( $apache_tokens ) as $tok ) {
				$lines[] = '    Require not ip ' . $tok;
			}
			$lines[] = '</RequireAll>';
		}
		if ( ! empty( $skipped ) ) {
			$lines[] = '# Pattern non esprimibili in Apache (gestiti via PHP):';
			foreach ( $skipped as $p ) {
				$lines[] = '#   ' . $p;
			}
		}
		return $lines;
	}

	protected static function pattern_to_apache( $pattern ) {
		$pattern = trim( (string) $pattern );
		if ( $pattern === '' ) {
			return null;
		}
		if ( strpos( $pattern, '?' ) !== false ) {
			return null;
		}
		if ( strpos( $pattern, '*' ) === false ) {
			return $pattern;
		}
		$parts = explode( '.', $pattern );
		$prefix_parts = [];
		foreach ( $parts as $part ) {
			if ( $part === '*' ) {
				break;
			}
			if ( strpos( $part, '*' ) !== false ) {
				return null;
			}
			$prefix_parts[] = $part;
		}
		if ( empty( $prefix_parts ) ) {
			return null;
		}
		return implode( '.', $prefix_parts );
	}
}
