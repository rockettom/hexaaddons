<?php
namespace HexaAddOns\Modules\Login;

defined( 'ABSPATH' ) || exit;

/** Codes that change every 30 seconds (RFC 6238, SHA-1, six digits), as apps for phones make them. */
final class Totp {

	private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/** 160 random bits as 32 letters. */
	public static function secret(): string {
		$out = '';
		for ( $i = 0; $i < 32; $i++ ) {
			$out .= self::LETTERS[ random_int( 0, 31 ) ];
		}
		return $out;
	}

	public static function code( string $secret, int $step ): string {
		$bits = '';
		foreach ( str_split( $secret ) as $c ) {
			$bits .= str_pad( decbin( (int) strpos( self::LETTERS, $c ) ), 5, '0', STR_PAD_LEFT );
		}
		$key  = '';
		foreach ( str_split( substr( $bits, 0, intdiv( strlen( $bits ), 8 ) * 8 ), 8 ) as $b ) {
			$key .= chr( (int) bindec( $b ) );
		}
		$hash = hash_hmac( 'sha1', pack( 'J', $step ), $key, true );
		$at   = ord( $hash[19] ) & 15;
		$n    = unpack( 'N', substr( $hash, $at, 4 ) );
		return str_pad( (string) ( ( (int) ( $n[1] ?? 0 ) & 0x7FFFFFFF ) % 1000000 ), 6, '0', STR_PAD_LEFT );
	}

	/** The step a code belongs to, 0 when it is wrong. Clocks may differ by half a minute. */
	public static function check( string $secret, string $code ): int {
		$now = intdiv( time(), 30 );
		$ok  = 0;
		foreach ( array( $now - 1, $now, $now + 1 ) as $step ) {
			$ok = hash_equals( self::code( $secret, $step ), $code ) ? $step : $ok;
		}
		return $ok;
	}

	public static function link( string $secret, string $site, string $user ): string {
		$site = trim( str_replace( ':', ' ', $site ) );
		return 'otpauth://totp/' . rawurlencode( mb_substr( $site, 0, 40 ) . ':' . $user ) . '?secret=' . $secret . '&issuer=' . rawurlencode( mb_substr( $site, 0, 40 ) );
	}
}
