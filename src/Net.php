<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * Downloads from addresses typed by people who edit the site. wp_safe_remote_get() refuses the server's own network, but
 * the first releases of WordPress 7.0 let 169.254.0.0/16 (settings of cloud servers) and 100.64.0.0/10 through,
 * so they are checked here as well, also after every redirect.
 */
final class Net {

	/** @param array<string,mixed> $args @return array<string,mixed>|\WP_Error */
	public static function get( string $url, array $args = array() ) {
		$args['redirection'] = 0;
		for ( $i = 0; $i < 5; $i++ ) {
			if ( ! self::outside( $url ) ) {
				return new \WP_Error( 'hexaaddons_address', __( 'This address is not allowed.', 'hexaaddons' ) );
			}
			$got = wp_safe_remote_get( $url, $args );
			$to  = is_wp_error( $got ) || ! in_array( wp_remote_retrieve_response_code( $got ), array( 301, 302, 303, 307, 308 ), true ) ? '' : wp_remote_retrieve_header( $got, 'location' );
			$to  = is_array( $to ) ? (string) end( $to ) : (string) $to;
			if ( '' === $to ) {
				return $got;
			}
			$url = \WP_Http::make_absolute_url( $to, $url );
		}
		return new \WP_Error( 'hexaaddons_redirects', __( 'Too many redirects.', 'hexaaddons' ) );
	}

	/** False for the addresses that older versions of WordPress miss; the rest is checked by wp_safe_remote_get(). */
	public static function outside( string $url ): bool {
		$host = strtolower( rtrim( (string) wp_parse_url( $url, PHP_URL_HOST ), '.' ) );
		if ( strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) === $host ) {
			return true; // This site itself, like in WordPress.
		}
		$ip = false !== filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ? $host : gethostbyname( $host );
		$n  = ip2long( $ip );
		if ( false === $n ) {
			return true; // Not found by name: the request will fail with a clear message.
		}
		foreach ( array( array( '169.254.0.0', 16 ), array( '100.64.0.0', 10 ), array( '192.0.0.0', 24 ), array( '198.18.0.0', 15 ) ) as list( $net, $bits ) ) {
			$mask = -1 << ( 32 - $bits );
			if ( ( $n & $mask ) === ( ip2long( $net ) & $mask ) ) {
				return false;
			}
		}
		return true;
	}
}
