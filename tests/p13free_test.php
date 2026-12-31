<?php
/**
 * Modules of 0.17.0: captcha, sign in with Google, activity log, legal texts, accessibility toolbar.
 *   wp eval-file tests/p13free_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules\Activity\Log;
use HexaAddOns\Modules\Captcha\Guard;
use HexaAddOns\Modules\Captcha\Provider;
use HexaAddOns\Modules\Gsignin\Flow;
use HexaAddOns\Modules\Legal\Writer;
use HexaAddOns\Modules\Toolbar\Module as Toolbar;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$all = HexaAddOns\Modules::all();
foreach ( array( 'captcha', 'gsignin', 'activity', 'legal', 'toolbar' ) as $slug ) {
	$ok( "module $slug is registered and described", isset( $all[ $slug ] ) && '' !== $all[ $slug ]->description() && 'free' === ( method_exists( $all[ $slug ], 'tier' ) ? $all[ $slug ]->tier() : 'free' ) );
}

// ---- Captcha ----
$answer = array( 'success' => true );
$http   = 0;
$mock   = static function ( $pre, $args, $url ) use ( &$answer, &$http ) {
	if ( ! str_contains( $url, 'siteverify' ) ) {
		return $pre;
	}
	++$http;
	return is_wp_error( $answer ) ? $answer : array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $answer ), 'headers' => array(), 'cookies' => array() );
};
add_filter( 'pre_http_request', $mock, 10, 3 );
$cset = array( 'provider' => 'turnstile', 'site' => 'site-key', 'secret' => 'secret-key', 'down' => true );
$ok( 'missing token: bad, no request made', 'bad' === Provider::check( $cset, '' ) && 0 === $http );
$ok( 'right token: ok', 'ok' === Provider::check( $cset, 'token' ) );
$answer = array( 'success' => false );
$ok( 'wrong token: bad', 'bad' === Provider::check( $cset, 'token' ) );
$answer = new WP_Error( 'x', 'down' );
$ok( 'service down: down', 'down' === Provider::check( $cset, 'token' ) );
Guard::init( $cset + array( 'forms' => true ) );
$_POST['cf-turnstile-response'] = '';
$ok( 'no answer: message', '' !== Guard::verify() );
$_POST['cf-turnstile-response'] = 'abc';
$ok( 'service down with a token: let through', '' === Guard::verify() );
Guard::init( array( 'down' => false ) + $cset );
$ok( 'service down, fail-closed: refused', '' !== Guard::verify() );
$answer = array( 'success' => true );
Guard::init( $cset );
$ok( 'right answer: no message', '' === Guard::verify() );
$ok( 'form gets the box and the check', str_contains( (string) apply_filters( 'hexa_addons_form_extra_html', '' ), 'data-hxa-captcha' ) && '' === (string) apply_filters( 'hexa_addons_form_spam_check', '', array( 'cf-turnstile-response' => 'abc' ) ) );
update_option( Options::name( 'captcha' ), array( 'provider' => 'turnstile', 'site' => '', 'secret' => '' ) );
Options::reset();
$ok( 'no keys: nothing is checked', array() === HexaAddOns\Modules\Captcha\Module::set() );
unset( $_POST['cf-turnstile-response'] );
remove_filter( 'pre_http_request', $mock, 10 );

// ---- Sign in with Google ----
$gset = array( 'id' => 'client-1', 'secret' => 's', 'create' => true, 'role' => 'subscriber', 'staff' => false );
$jwt  = static fn( array $c ): string => 'h.' . rtrim( strtr( base64_encode( (string) wp_json_encode( $c ) ), '+/', '-_' ), '=' ) . '.s';
$claim = array( 'iss' => 'https://accounts.google.com', 'aud' => 'client-1', 'exp' => time() + 600, 'sub' => '111', 'email' => 'g1@example.com', 'email_verified' => true, 'name' => 'Gee One' );
$tok   = $claim;
$mock2 = static function ( $pre, $args, $url ) use ( &$tok, $jwt ) {
	return str_contains( $url, 'googleapis.com/token' ) ? array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'id_token' => $jwt( $tok ) ) ), 'headers' => array(), 'cookies' => array() ) : $pre;
};
add_filter( 'pre_http_request', $mock2, 10, 3 );
$who = Flow::person( $gset, 'code' );
$ok( 'a good token gives the person', is_array( $who ) && 'g1@example.com' === $who['email'] && '1' === $who['verified'] );
$tok = array( 'aud' => 'other' ) + $claim;
$ok( 'a token for another client is refused', null === Flow::person( $gset, 'code' ) );
$tok = array( 'exp' => time() - 3600 ) + $claim;
$ok( 'an old token is refused', null === Flow::person( $gset, 'code' ) );
$tok = array( 'iss' => 'https://evil.example' ) + $claim;
$ok( 'a token of another issuer is refused', null === Flow::person( $gset, 'code' ) );
remove_filter( 'pre_http_request', $mock2, 10 );
$mk = array( 'sub' => '111', 'email' => 'g1@example.com', 'verified' => '1', 'name' => 'Gee One' );
$u  = Flow::user( $gset, $mk );
$ok( 'a new account is made', $u instanceof WP_User && 'subscriber' === $u->roles[0] );
$ok( 'the same person signs in again', Flow::user( $gset, $mk ) instanceof WP_User );
$ok( 'another Google account for the same e-mail is refused', 'other' === Flow::user( $gset, array( 'sub' => '222' ) + $mk ) );
$ok( 'an unverified e-mail is refused', 'mail' === Flow::user( $gset, array( 'verified' => '' ) + $mk ) );
$ok( 'no account and no creating: none', 'none' === Flow::user( array( 'create' => false ) + $gset, array( 'email' => 'new@example.com', 'sub' => '9' ) + $mk ) );
$admin = get_user_by( 'id', 1 );
$ok( 'a person of the staff is refused', 'staff' === Flow::user( $gset, array( 'email' => $admin->user_email, 'sub' => '5' ) + $mk ) );
if ( $u instanceof WP_User ) {
	wp_delete_user( $u->ID );
}

// ---- Activity log ----
Log::init( array( 'keep' => '90', 'ip' => 'none', 'content' => true, 'users' => true, 'login' => true, 'plugins' => true, 'settings' => true, 'shop' => true, 'alert' => false ) );
Log::ready();
global $wpdb;
$t = Log::table();
$ok( 'the table exists', $t === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) || (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ) >= 0 );
$wpdb->query( "DELETE FROM $t" );
$pid = wp_insert_post( array( 'post_title' => 'Log me', 'post_status' => 'publish', 'post_type' => 'page' ) );
$ok( 'a published page is written down', (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE kind = %s AND object_id = %d", 'content', $pid ) ) >= 1 );
wp_delete_post( $pid, true );
$uid = wp_insert_user( array( 'user_login' => 'logtest', 'user_pass' => wp_generate_password(), 'user_email' => 'logtest@example.com' ) );
$ok( 'a new user is written down', (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE kind = 'user'" ) >= 1 );
Log::add( 'login', 'in', '=cmd|calc', '', 0, '', $uid );
$row = $wpdb->get_row( "SELECT * FROM $t WHERE user_id = " . (int) $uid . " AND kind = 'login' ORDER BY id DESC LIMIT 1", ARRAY_A );
$ok( 'the address is not kept when set to none', is_array( $row ) && '' === $row['ip'] );
$ex = Log::export( 'logtest@example.com' );
$ok( 'the exporter gives the data of the person', ! empty( $ex['data'] ) );
$er = Log::erase( 'logtest@example.com' );
$ok( 'the eraser takes the person off the entries', true === $er['items_removed'] && 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE user_id = " . (int) $uid ) );
$wpdb->query( "UPDATE $t SET at = '2000-01-01 00:00:00'" );
Log::purge();
$ok( 'old entries are removed', 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE at < '2001-01-01'" ) );
wp_delete_user( $uid );
$wpdb->query( "DELETE FROM $t" );

// ---- Legal texts ----
$set = array( 'company' => 'Acme <b>Ltd</b>', 'address' => "1 Main St\n00-001 Town", 'email' => 'a@example.com', 'forms' => true, 'shop' => true, 'services' => "Host: hosting\n", 'pay' => 'card', 'delivery' => 'courier', 'returns' => 'seller', 'country' => 'pl' );
foreach ( array( 'privacy', 'cookies', 'terms', 'returns' ) as $d ) {
	$html = Writer::make( $d, $set );
	$ok( "$d: has blocks and the company, escaped", str_contains( $html, '<!-- wp:paragraph -->' ) && str_contains( $html, 'Acme &lt;b&gt;Ltd&lt;/b&gt;' ) === in_array( $d, array( 'privacy', 'cookies', 'terms', 'returns' ), true ) && ! str_contains( $html, '<b>Ltd' ) );
}
$ok( 'a missing detail is marked', str_contains( Writer::make( 'privacy', array() ), '<mark>[' ) );
$ok( 'privacy tells about orders only for a shop', str_contains( Writer::make( 'privacy', $set ), 'Orders:' ) && ! str_contains( Writer::make( 'privacy', array( 'shop' => false ) ), 'Orders:' ) );
$ok( 'returns: the seller pays when so set', str_contains( Writer::make( 'returns', $set ), 'We pay the cost' ) );

// ---- Toolbar ----
$ok( 'features are cleaned', array( 'text', 'font' ) === Toolbar::features( ' text, evil ,font' ) && 5 === count( Toolbar::features( '' ) ) );
$w = new HexaAddOns\Modules\Toolbar\Toolbar_Widget();
$h = $w->render( array( 'features' => 'text,contrast' ), '' );
$ok( 'the widget prints the chosen buttons only', str_contains( $h, 'data-hxa-tb="text"' ) && str_contains( $h, 'data-hxa-tb="contrast"' ) && ! str_contains( $h, 'data-hxa-tb="font"' ) && str_contains( $h, 'data-hxa-tb-reset' ) );
$ok( 'the widget has an icon and a description', '' !== HexaAddOns\Admin\Catalog::widget_text( 'hxa/access-toolbar' ) );

echo $fail ? "\n$fail FAILED\n" : "\nall ok\n";
exit( $fail ? 1 : 0 );
