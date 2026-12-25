<?php
/** Limits of attempts, networks of visitors and addresses inside a server's network. wp eval-file tests/limits_test.php */
use HexaAddOns\Limit;
use HexaAddOns\Net;
use HexaAddOns\Visitor;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};

// ---- Limit ----
$what = 'test|' . wp_rand();
$hits = array_map( static fn(): bool => Limit::hit( $what, 3, 60 ), range( 1, 5 ) );
$ok( 'limit: the fourth attempt is too many', array( false, false, false, true, true ) === $hits && 5 === Limit::count( $what ) );
$ok( 'limit: another visitor is counted apart', ! Limit::hit( $what . 'x', 3, 60 ) );
Limit::clear( $what );
$ok( 'limit: cleared', 0 === Limit::count( $what ) && ! Limit::hit( $what, 3, 60 ) );
Limit::clear( $what );
Limit::hit( $what, 1, -5 );
$ok( 'limit: a finished period starts again', 0 === Limit::count( $what ) && ! Limit::hit( $what, 1, 60 ) && 1 === Limit::count( $what ) );
Limit::hit( $what . 'old', 1, -5 );
Limit::clean();
$ok( 'limit: cleaning keeps what still counts', 1 === Limit::count( $what ) );
Limit::clean( true );
$ok( 'limit: everything removed on uninstall', 0 === Limit::count( $what ) );

// ---- Visitor ----
$ok( 'visitor: one IPv6 network is one visitor', '2001:db8:1:2::/64' === Visitor::network( '2001:db8:1:2::1' ) && Visitor::network( '2001:db8:1:2::1' ) === Visitor::network( '2001:db8:1:2:ffff:1:2:3' ) );
$ok( 'visitor: another network is another visitor', Visitor::network( '2001:db8:1:2::1' ) !== Visitor::network( '2001:db8:1:3::1' ) );
$ok( 'visitor: IPv4 as it is, also written as IPv6', '203.0.113.7' === Visitor::network( '203.0.113.7' ) && '203.0.113.7' === Visitor::network( '::ffff:203.0.113.7' ) && '' === Visitor::network( '' ) );

// ---- Net: only the check of the address, nothing is sent ----
$bad = array( 'http://169.254.169.254/latest/', 'http://100.64.0.1/', 'http://198.18.0.1/', 'http://10.0.0.1/', 'http://192.168.1.1/', 'http://172.16.0.1/', 'http://127.0.0.2/', 'http://0.0.0.0/', 'http://203.0.113.7:22/', 'file:///etc/passwd', 'http://u:p@203.0.113.7/', '' );
$ok( 'net: addresses inside a network are refused', array() === array_filter( $bad, static fn( string $u ): bool => Net::outside( $u ) && wp_http_validate_url( $u ) ) );
$ok( 'net: cloud settings refused by us as well', ! Net::outside( 'http://169.254.169.254/latest/' ) && ! Net::outside( 'http://100.64.0.1/' ) );
$ok( 'net: addresses outside are allowed', Net::outside( 'https://8.8.8.8/a.png' ) && Net::outside( 'http://100.128.0.1/' ) && Net::outside( 'http://169.253.1.1/' ) );
$seen  = array();
$reply = static function ( $x, $args, $url ) use ( &$seen ) {
	$seen[] = $url;
	$to     = array( 'https://8.8.8.8/in' => 'http://169.254.169.254/x', 'https://8.8.8.8/ok' => '/end', 'https://8.8.8.8/loop' => '/loop' )[ $url ] ?? '';
	return array( 'headers' => array( 'location' => $to ), 'body' => 'END', 'response' => array( 'code' => '' === $to ? 200 : 302, 'message' => '' ), 'cookies' => array(), 'filename' => null );
};
add_filter( 'pre_http_request', $reply, 999, 3 );
$ok( 'net: a redirect into a network is not followed', is_wp_error( Net::get( 'https://8.8.8.8/in' ) ) && array( 'https://8.8.8.8/in' ) === $seen );
$ok( 'net: an ordinary redirect is followed', 'END' === wp_remote_retrieve_body( Net::get( 'https://8.8.8.8/ok' ) ) && 'https://8.8.8.8/end' === end( $seen ) );
$ok( 'net: a loop ends', is_wp_error( Net::get( 'https://8.8.8.8/loop' ) ) );
remove_filter( 'pre_http_request', $reply, 999 );

echo $fail ? "FAIL: $fail\n" : "ok   all\n";
exit( $fail ? 1 : 0 );
