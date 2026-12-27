<?php
/**
 * Module of 0.11.0: login protection. Uses real requests, so the site must answer at its address.
 *   wp eval-file tests/p8free_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Limit;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Login\Address;
use HexaAddOns\Modules\Login\Attempts;
use HexaAddOns\Modules\Login\Codes;
use HexaAddOns\Modules\Login\Totp;
use HexaAddOns\Qr;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
add_filter( 'pre_wp_mail', '__return_true' );
Limit::clean( true );
$name = Options::name( 'login' );
$keep = array( $name => get_option( $name, null ), Attempts::LIST => get_option( Attempts::LIST, null ) );
delete_option( $name );
delete_option( Attempts::LIST );
$ok( 'module: login', Modules::get( 'login' ) && 'free' === Modules::get( 'login' )->tier() );

// ---- Counting ----
Limit::hit( 'p8', 5, 60 );
Limit::hit( 'p8', 5, 60 );
Limit::back( 'p8' );
$ok( 'limit: an attempt can be taken back', 1 === Limit::count( 'p8' ) );
Limit::back( 'p8' );
Limit::back( 'p8' );
$ok( 'limit: never below zero', 0 === Limit::count( 'p8' ) && ! Limit::hit( 'p8', 1, 60 ) );

// ---- Codes (values from RFC 6238) ----
$rfc = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
$ok( 'codes: as in the standard', '287082' === Totp::code( $rfc, intdiv( 59, 30 ) ) && '081804' === Totp::code( $rfc, intdiv( 1111111109, 30 ) ) && '353130' === Totp::code( $rfc, intdiv( 20000000000, 30 ) ) );
$now = intdiv( time(), 30 );
$ok( 'codes: half a minute of difference is fine, more is not', Totp::check( $rfc, Totp::code( $rfc, $now - 1 ) ) > 0 && 0 === Totp::check( $rfc, Totp::code( $rfc, $now - 5 ) ) );
$ok( 'codes: random keys', 1 === preg_match( '/^[A-Z2-7]{32}$/', Totp::secret() ) && Totp::secret() !== Totp::secret() );
$m = Qr::matrix( 'HELLO' );
$ok( 'QR: size and corners', 21 === count( $m ) && array( 1, 1, 1, 1, 1, 1, 1, 0 ) === array_slice( $m[0], 0, 8 ) && 1 === $m[13][8] && ! Qr::matrix( str_repeat( 'x', 900 ) ) );

// ---- Requests ----
$base = home_url();
$ask  = static function ( string $path, array $post = array(), array $jar = array(), array $head = array() ) use ( $base ) {
	$url = str_starts_with( $path, 'http' ) ? $path : $base . $path;
	$r   = wp_remote_request( $url, array( 'method' => $post ? 'POST' : 'GET', 'body' => $post, 'redirection' => 0, 'timeout' => 30, 'cookies' => $jar, 'headers' => $head ) );
	return array( 'code' => (int) wp_remote_retrieve_response_code( $r ), 'to' => (string) wp_remote_retrieve_header( $r, 'location' ), 'html' => (string) wp_remote_retrieve_body( $r ), 'jar' => (array) wp_remote_retrieve_cookies( $r ) );
};
$in   = static fn( array $r ): bool => (bool) array_filter( $r['jar'], static fn( $c ): bool => str_starts_with( $c->name, 'wordpress_logged_in' ) && strlen( (string) $c->value ) > 20 );
$pass = wp_generate_password( 20, false );
$uid  = wp_insert_user( array( 'user_login' => 'p8user' . wp_rand(), 'user_pass' => $pass, 'user_email' => 'p8' . wp_rand() . '@example.com', 'role' => 'editor' ) );
$user = get_userdata( $uid );
$form = static fn( string $pwd ): array => array( 'log' => $user->user_login, 'pwd' => $pwd, 'wp-submit' => 'x', 'redirect_to' => admin_url( 'edit.php' ), 'testcookie' => '1' );
$jar  = array( new WP_Http_Cookie( array( 'name' => 'wordpress_test_cookie', 'value' => 'WP%20Cookie%20check' ) ) );
$save = static function ( array $set ): void {
	Options::save( Modules::get( 'login' ), $set );
};

for ( $i = 0; $i < 7; $i++ ) {
	$r = $ask( '/wp-login.php', $form( 'bad' ), $jar );
}
$ok( 'nothing works before the settings are saved', $in( $ask( '/wp-login.php', $form( $pass ), $jar ) ) && ! Attempts::recent() );

$save( array( 'limit' => '1', 'tries' => '3', 'minutes' => '5', 'two' => '1', 'vague' => '1' ) );
$r = $ask( '/wp-login.php', $form( 'bad' ), $jar );
$x = $ask( '/wp-login.php', array( 'log' => 'nobody' . wp_rand() ) + $form( 'bad' ), $jar );
$cut = static fn( string $h ): string => preg_match( '~id="login_error".*?</div>~s', $h, $m ) ? $m[0] : '';
$ok( 'limit: the message does not say what was wrong', '' !== $cut( $r['html'] ) && $cut( $r['html'] ) === $cut( $x['html'] ) );
$ok( 'limit: a right password is not counted', $in( $ask( '/wp-login.php', $form( $pass ), $jar ) ) && $in( $ask( '/wp-login.php', $form( $pass ), $jar ) ) );
$ask( '/wp-login.php', $form( 'bad' ), $jar );
$r = $ask( '/wp-login.php', $form( 'bad' ), $jar );
$ok( 'limit: blocked after 3 wrong passwords, also with the right one', str_contains( $cut( $r['html'] ), 'Too many' ) && ! $in( $ask( '/wp-login.php', $form( $pass ), $jar ) ) );
wp_cache_flush();
$list = Attempts::recent();
$ok( 'limit: written down', 1 === count( $list ) && $user->user_login === $list[0]['name'] && $list[0]['until'] > time() );
Attempts::unlock( $list[0]['ip'] );
$ok( 'limit: unblocked by the owner', $in( $ask( '/wp-login.php', $form( $pass ), $jar ) ) );
$save( array( 'limit' => '1', 'tries' => '3', 'minutes' => '5', 'allow' => $list[0]['ip'] ) );
for ( $i = 0; $i < 5; $i++ ) {
	$ask( '/wp-login.php', $form( 'bad' ), $jar );
}
$ok( 'limit: an address of the owner is never blocked', $in( $ask( '/wp-login.php', $form( $pass ), $jar ) ) );

// ---- Own address ----
$save( array( 'url' => 'login' ) );
$ok( 'address: an easy one is refused', '' === Address::slug() && '' !== get_transient( Address::NOTE ) );
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'x', 'post_name' => 'p8-taken' ) );
$save( array( 'url' => 'p8-taken' ) );
$ok( 'address: one used by a page is refused', '' === Address::slug() );
wp_delete_post( $page, true );
$save( array( 'url' => 'My Entrance', 'limit' => '' ) );
$ok( 'address: written properly', 'my-entrance' === Address::slug() );
$was = get_option( 'permalink_structure' );
foreach ( array( '', '/%postname%/' ) as $links ) {
	update_option( 'permalink_structure', $links );
	$GLOBALS['wp_rewrite']->init();
	$door = Address::url();
	$r    = $ask( $door );
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': the login screen is there', 200 === $r['code'] && str_contains( $r['html'], 'id="loginform"' ) && str_contains( $r['html'], 'action="' . esc_url( $door ) . '"' ) && ! str_contains( $r['html'], 'wp-login.php' ) );
	$closed = true;
	foreach ( array( '/wp-login.php', '/wp-login.php?action=lostpassword', '/wp-admin/', '/wp-admin/index.php', '/wp-admin/options.php', '/wp-register.php', '/wp-register.php/', '/x/wp-register.php/', '/wp%2Dregister.php/', '/wp-signup.php' ) as $path ) {
		$r      = $ask( $path );
		$closed = $closed && in_array( $r['code'], array( 404 ), true ) && ! str_contains( $r['html'] . $r['to'], 'my-entrance' );
	}
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': the usual ones say "not found" and do not give it away', $closed );
	$told = '';
	foreach ( array( '/login', '/admin', '/wp-admin' ) as $path ) {
		$told .= $ask( $path )['to'];
	}
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': short addresses of WordPress do not give it away', ! str_contains( $told, 'my-entrance' ) );
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': requests of the site still work', 404 !== $ask( '/wp-admin/admin-ajax.php?action=x' )['code'] && 404 !== $ask( '/wp-admin/admin-post.php' )['code'] && 302 === $ask( '/wp-login.php?action=postpass', array( 'post_password' => 'x' ), array(), array( 'Referer' => home_url( '/' ) ) )['code'] );
	$r = $ask( $door, $form( $pass ), $jar );
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': logging in', $in( $r ) && str_contains( $r['to'], 'edit.php' ) && 200 === $ask( '/wp-admin/edit.php', array(), $r['jar'] )['code'] );
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': a new password', str_contains( $ask( add_query_arg( 'action', 'lostpassword', $door ) )['html'], 'name="user_login"' ) && add_query_arg( 'checkemail', 'confirm', $door ) === Address::redirect( 'wp-login.php?checkemail=confirm' ) );
	$r = $ask( add_query_arg( 'action', 'logout', $door ), array(), $r['jar'] );
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': logging out asks first', 403 === $r['code'] || str_contains( $r['html'], 'action=logout' ) );
	$ok( 'address, ' . ( $links ? 'names' : 'numbers' ) . ': the form of a page with a password does not give it away', ! str_contains( get_the_password_form( wp_insert_post( array( 'post_title' => 'p', 'post_status' => 'draft' ) ) ), 'my-entrance' ) );
}
update_option( 'permalink_structure', $was );

// ---- Second step ----
$key  = Totp::secret();
$back = array( wp_fast_hash( 'abcd2345' ), wp_fast_hash( 'efgh6789' ) );
update_user_meta( $uid, Codes::META, array( 'key' => $key, 'since' => time(), 'back' => $back ) );
$save( array( 'two' => '1', 'limit' => '' ) );
$first = static function () use ( $ask, $form, $pass, $jar ): array {
	$r = $ask( '/wp-login.php', $form( $pass ), $jar );
	parse_str( (string) wp_parse_url( $r['to'], PHP_URL_QUERY ), $q );
	return array( $r, (string) ( $q['hxa_t'] ?? '' ) );
};
[ $r, $t ] = $first();
$ok( 'second step: the password alone gives no cookie', ! $in( $r ) && 40 === strlen( $t ) );
$ok( 'second step: the screen', str_contains( $ask( $r['to'] )['html'], 'name="hxa_code"' ) );
$send = static fn( string $t, string $code ) => $ask( '/wp-login.php?action=hxa_code', array( 'hxa_t' => $t, 'hxa_code' => $code ), $jar );
$ok( 'second step: a wrong code', ! $in( $send( $t, '000000' === Totp::code( $key, $now ) ? '111111' : '000000' ) ) );
$code = Totp::code( $key, intdiv( time(), 30 ) );
$r    = $send( $t, $code );
$ok( 'second step: the right code', $in( $r ) && str_contains( $r['to'], 'edit.php' ) && 200 === $ask( '/wp-admin/edit.php', array(), $r['jar'] )['code'] );
$ok( 'second step: the same link and code do not work again', ! $in( $send( $t, $code ) ) && ! $in( $send( $first()[1], $code ) ) );
$ok( 'second step: a recovery code works once', $in( $send( $first()[1], 'ABCD-2345' ) ) && ! $in( $send( $first()[1], 'abcd2345' ) ) );
wp_cache_flush();
$ok( 'second step: a used recovery code is gone', 1 === count( get_user_meta( $uid, Codes::META, true )['back'] ) );
for ( $i = 0; $i < 7; $i++ ) {
	$r = $send( $first()[1], 'zzzz-zzzz' );
}
$ok( 'second step: guessing is limited', str_contains( $r['html'], 'Too many' ) && ! $in( $send( $first()[1], 'efgh6789' ) ) );
$xml = '<?xml version="1.0"?><methodCall><methodName>wp.getProfile</methodName><params><param><value><int>1</int></value></param><param><value><string>' . $user->user_login . '</string></value></param><param><value><string>' . $pass . '</string></value></param></params></methodCall>';
$rpc = static fn(): string => (string) wp_remote_retrieve_body( wp_remote_post( site_url( 'xmlrpc.php' ), array( 'body' => $xml, 'headers' => array( 'Content-Type' => 'text/xml' ) ) ) );
$ok( 'second step: XML-RPC with the password alone is refused', str_contains( $rpc(), 'faultString' ) );
delete_user_meta( $uid, Codes::META );
$ok( 'XML-RPC: works for others', ! str_contains( $rpc(), 'faultString' ) );
$save( array( 'xmlrpc' => '1' ) );
$ok( 'XML-RPC: switched off', str_contains( $rpc(), 'faultString' ) );
$save( array( 'two' => '1', 'must' => 'staff', 'limit' => '' ) );
$r = $ask( '/wp-login.php', $form( $pass ), $jar );
$ok( 'required: only the profile until it is set up', str_contains( $ask( '/wp-admin/edit.php', array(), $r['jar'] )['to'], 'profile.php#hxa-two' ) && str_contains( $ask( '/wp-admin/profile.php', array(), $r['jar'] )['html'], 'aria-label="QR code' ) );

require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $uid );
Limit::clean( true );
delete_transient( Address::NOTE );
foreach ( $keep as $k => $v ) {
	null === $v ? delete_option( $k ) : update_option( $k, $v );
}
echo $fail ? "$fail failed\n" : "all passed\n";
exit( $fail ? 1 : 0 );
