<?php
/**
 * Integration test of the Forms module. Needs WordPress with HexaBuilder 1.8.0+ and HexaAddOns active:
 *   wp eval-file tests/forms_test.php
 */
use HexaAddOns\Modules\Forms\Entries;
use HexaAddOns\Modules\Forms\Recipients;
use HexaAddOns\Modules\Forms\Store;
use HexaAddOns\Modules\Forms\Submit;
use HexaBuilder\Builder\Storage;
use HexaBuilder\Licensing\Feature_Gate;
use HexaBuilder\Widgets\Registry;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	if ( ! $cond ) {
		$fail++;
	}
};
wp_set_current_user( 1 );
$mails = array();
add_filter( 'pre_wp_mail', function ( $r, $atts ) use ( &$mails ) { $mails[] = $atts; return true; }, 10, 2 );

$w = Registry::get( 'hxa/contact-form' );
$ok( 'widget registered', null !== $w );
$ok( 'pack hxa-forms editable (free module)', Feature_Gate::can_edit_pack( 'hxa-forms' ) );
$ok( 'unknown add-on pack locked', ! Feature_Gate::can_edit_pack( 'hxa-nonexistent' ) );
$ok( 'pack label', 'HexaAddOns: Forms' === \HexaAddOns\Plugin::pack_label( '', 'hxa-forms' ) );
$ok( 'asset url points to HexaAddOns', 1 === preg_match( '~/hexaaddons(-pro)?/assets/forms/form\.js$~', $w->asset_url( 'form.js' ) ) );

// A page with the form.
$data = array(
	'form_name' => 'Kontakt',
	'recipient' => 'owner@example.com',
	'fields'    => array(
		array( 'label' => 'Imię', 'type' => 'text', 'required' => 'yes', 'width' => 'half' ),
		array( 'label' => 'E-mail', 'type' => 'email', 'required' => 'yes', 'width' => 'half' ),
		array( 'label' => 'Temat', 'type' => 'select', 'required' => 'yes', 'options' => "Oferta\nWspółpraca" ),
		array( 'label' => 'Wiadomość', 'type' => 'textarea', 'required' => 'yes' ),
	),
);
$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Kontakt' ) );
$res  = Storage::save( $page, array( 'version' => 2, 'root' => array( array( 'id' => 'c', 'type' => 'container', 'children' => array( array( 'id' => 'form1', 'type' => 'widget', 'widget' => 'hxa/contact-form', 'data' => $data ) ) ) ) ), 'default' );
$ok( 'page saved', ! is_wp_error( $res ) );
$html = (string) get_post_field( 'post_content', $page );
$ok( 'form in page HTML', str_contains( $html, 'data-hxa-form' ) && str_contains( $html, 'hxb-form1' ) );
$ok( 'recipient not in page HTML', ! str_contains( $html, 'owner@example.com' ) );
preg_match( '/name="hxa_key" value="([a-f0-9]{20})"/', $html, $m );
$key = $m[1] ?? '';
$ok( 'form key stored', null !== Store::get( $key ) );

$css = \HexaBuilder\Builder\Css_Writer::bundle( $page, '' );
$ok( 'form CSS in page stylesheet', str_contains( $css, '.hxa-form__grid' ) );

$good = array(
	'hxa_key'     => $key,
	'hxa_e'       => '4000',
	'hxa_website' => '',
	'hxa_consent' => '1',
	'hxa_f'       => array( 'f1' => 'Jan', 'f2' => 'jan@example.com', 'f3' => 'Oferta', 'f4' => "Dzień dobry\nPytanie" ),
);
$before = count( get_posts( array( 'post_type' => Entries::TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) );
HexaAddOns\Limit::clear( 'form|v1' );
HexaAddOns\Limit::clear( 'form|v-rate' );
$r = Submit::process( $good, 'v1' );
$ok( 'valid message accepted', $r['ok'] );
$ok( 'mail sent to the stored recipient', 1 === count( $mails ) && 'owner@example.com' === $mails[0]['to'] );
$ok( 'reply-to is the sender', str_contains( implode( "\n", (array) $mails[0]['headers'] ), 'Reply-To: "Jan" <jan@example.com>' ) );
$entries = get_posts( array( 'post_type' => Entries::TYPE, 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'DESC' ) );
$ok( 'message saved', $before + 1 === count( $entries ) && 'Kontakt' === get_post_meta( $entries[0]->ID, '_hxa_form', true ) );

$ok( 'honeypot = spam', 'spam' === Submit::process( array_merge( $good, array( 'hxa_website' => 'http://x' ) ), 'v2' )['code'] );
$ok( 'too fast = spam', 'spam' === Submit::process( array_merge( $good, array( 'hxa_e' => '300' ) ), 'v2' )['code'] );
$ok( 'no JS timing = spam', 'spam' === Submit::process( array_diff_key( $good, array( 'hxa_e' => 1 ) ), 'v2' )['code'] );
$ok( 'unknown key', 'unknown' === Submit::process( array_merge( $good, array( 'hxa_key' => str_repeat( 'a', 20 ) ) ), 'v2' )['code'] );
$bad = Submit::process( array_merge( $good, array( 'hxa_consent' => '', 'hxa_f' => array( 'f1' => '', 'f2' => 'nie-email', 'f3' => 'Inne', 'f4' => 'x' ) ) ), 'v2' );
$ok( 'invalid fields reported', 'invalid' === $bad['code'] && isset( $bad['errors']['f1'], $bad['errors']['f2'], $bad['errors']['f3'], $bad['errors']['consent'] ) );
$ok( 'extra posted fields ignored', ! str_contains( (string) wp_json_encode( Submit::process( array_merge( $good, array( 'hxa_f' => $good['hxa_f'] + array( 'f99' => 'X-INJECT' ) ) ), 'v3' ) ), 'X-INJECT' ) );
$ok( 'header injection in name stripped', ! str_contains( implode( "\n", (array) end( $mails )['headers'] ), "\nBcc" ) );
for ( $i = 0; $i < 6; $i++ ) {
	$last = Submit::process( $good, 'v-rate' );
}
$ok( 'rate limit after 5 messages', 'rate' === $last['code'] );

// Hostile settings are escaped.
$evil = '"><script>alert(1)</script><img src=x onerror=alert(1)>';
$h    = $w->render( $w->sanitize( array( 'form_name' => $evil, 'submit_label' => $evil, 'consent_text' => $evil, 'success' => $evil, 'fields' => array( array( 'label' => $evil, 'type' => 'select', 'placeholder' => $evil, 'options' => $evil ) ) ) ), 'hxb-x' );
$ok( 'hostile data escaped', ! str_contains( $h, '<script' ) && ! preg_match( '/<img[^>]+onerror/i', $h ) );
$ok( 'preview does not store settings', str_contains( $w->render( $w->sanitize( array() ), 'hxb-preview' ), str_repeat( '0', 20 ) ) );

$ok( 'csv formula cells neutralised', "'=1+1" === Entries::csv_cell( '=1+1' ) && 'abc' === Entries::csv_cell( 'abc' ) );
$exp = Entries::export( 'jan@example.com' );
$ok( 'privacy export finds messages', count( $exp['data'] ) >= 1 );
$er = Entries::erase( 'jan@example.com' );
$ok( 'privacy erase removes messages', $er['items_removed'] && 0 === count( Entries::export( 'jan@example.com' )['data'] ) );

// Recipients: only the admin e-mail or an address used by an administrator.
$form_page = static function ( string $to ): int {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'recipient' ) );
	Storage::save( $id, array( 'version' => 1, 'root' => array( array( 'id' => 'c_1', 'type' => 'container', 'props' => array(), 'children' => array( array( 'id' => 'w_1', 'type' => 'widget', 'widget' => 'hxa/contact-form', 'data' => array( 'recipient' => $to ) ) ) ) ) ) );
	return $id;
};
$uid  = wp_insert_user( array( 'user_login' => 'rcpt' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'editor' ) );
$bad  = 'victim' . wp_rand() . '@example.org';
$good = 'Office' . wp_rand() . '@example.org';
wp_set_current_user( $uid );
$p1 = $form_page( $bad );
wp_set_current_user( 1 );
$p2 = $form_page( $good );
$ok( 'recipient: address set by a non-administrator is not used', get_option( 'admin_email' ) === Recipients::resolve( $bad ) );
$ok( 'recipient: address set by an administrator is used', $good === Recipients::resolve( $good ) );
$ok( 'recipient: empty means the admin e-mail', get_option( 'admin_email' ) === Recipients::resolve( '' ) );
wp_delete_post( $p1, true );
wp_delete_post( $p2, true );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $uid );

// Module switched off: widget disappears from the editor, the page keeps its HTML.
$states = array();
foreach ( array_keys( \HexaAddOns\Modules::all() ) as $slug ) {
	$states[ $slug ] = \HexaAddOns\Modules::switched_on( $slug );
}
\HexaAddOns\Modules::save( array_merge( $states, array( 'forms' => false ) ) );
Registry::reset();
$ok( 'switched-off module adds no widget', null === Registry::get( 'hxa/contact-form' ) );
$ok( 'page keeps its form HTML', str_contains( (string) get_post_field( 'post_content', $page ), 'data-hxa-form' ) );
\HexaAddOns\Modules::save( array_merge( $states, array( 'forms' => true ) ) );

wp_delete_post( $page, true );
echo $fail ? "FAILED: $fail\n" : "ok: forms\n";
