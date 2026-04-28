<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UBList_Glob {

	public static function pattern_to_regex( $pattern ) {
		$out = '';
		$len = strlen( $pattern );
		for ( $i = 0; $i < $len; $i++ ) {
			$c = $pattern[ $i ];
			if ( $c === '*' ) {
				$out .= '.*';
			} elseif ( $c === '?' ) {
				$out .= '.';
			} else {
				$out .= preg_quote( $c, '#' );
			}
		}
		return '#^' . $out . '$#';
	}

	public static function match( $pattern, $subject, $case_insensitive = false ) {
		$regex = self::pattern_to_regex( $pattern );
		if ( $case_insensitive ) {
			$regex .= 'i';
		}
		return (bool) preg_match( $regex, (string) $subject );
	}

	public static function match_any( array $patterns, $subject, $case_insensitive = false ) {
		foreach ( $patterns as $p ) {
			if ( self::match( $p, $subject, $case_insensitive ) ) {
				return $p;
			}
		}
		return false;
	}
}
