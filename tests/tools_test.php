<?php
/**
 * Modules of 0.7.0: duplicate, code in the header and footer, SMTP, Omnibus (needs WooCommerce, skipped without it).
 *   wp eval-file tests/tools_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Code\Output;
use HexaAddOns\Modules\Duplicate\Copier;
use HexaAddOns\Modules\Omnibus\Display;
use HexaAddOns\Modules\Omnibus\History;
use HexaAddOns\Modules\Smtp\Log;
use HexaAddOns\Modules\Smtp\Mailer;
use HexaAddOns\Modules\Smtp\Panel;
use HexaAddOns\Modules\Svg\Cleaner;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$save = static fn( string $slug, array $input ) => Options::save( Modules::get( $slug ), $input );
$keep = array();
foreach ( array( 'code', 'smtp', 'omnibus', 'cookies' ) as $slug ) {
	$keep[ $slug ] = get_option( Options::name( $slug ) );
}
foreach ( array( 'duplicate', 'code', 'smtp', 'omnibus', 'svg' ) as $slug ) {
	$ok( "module: $slug", Modules::get( $slug ) && 'free' === Modules::get( $slug )->tier() );
}
$print = static function ( callable $f ): string {
	ob_start();
	$f();
	return (string) ob_get_clean();
};

// ---- Settings with rows
$cols = array( 'l' => array( 'type' => 'rows', 'max' => 2, 'main' => 'name', 'cols' => array( 'id' => array( 'type' => 'auto' ), 'name' => array( 'type' => 'text' ), 'kind' => array( 'type' => 'select', 'default' => 'a', 'options' => array( 'a' => 'A', 'b' => 'B' ) ), 'on' => array( 'type' => 'checkbox' ) ) ) );
$one  = Options::sanitize( $cols, array( 'l' => array( array( 'name' => '<b>First</b>', 'kind' => 'x', 'on' => '1' ), array( 'name' => ' ' ), array( 'name' => 'Second', 'kind' => 'b' ), array( 'name' => 'Third' ) ) ) )['l'];
$ok( 'rows: cleaned, empty ones dropped, not more than the limit', array( 'First', 'Second' ) === array_column( $one, 'name' ) && array( 'a', 'b' ) === array_column( $one, 'kind' ) && $one[0]['on'] && ! $one[1]['on'] );
$ok( 'rows: each has its own key, kept later', $one[0]['id'] !== $one[1]['id'] && $one[1]['id'] === Options::sanitize( $cols, array( 'l' => array( $one[1] ) ) )['l'][0]['id'] );

// ---- SVG
$svg = static fn( string $in ): string => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 12" onload="a()">' . $in . '</svg>';
$out = (string) Cleaner::clean( $svg( '<script>alert(1)</script><path d="M0 0h9" onclick="x()"/><a href="javascript:1"><path d="M1 1"/></a><use href="https://example.com/x#a"/><foreignObject><p>x</p></foreignObject><style>.c{fill:red}</style><style>.d{background:url(//example.com)}</style>' ) );
$ok( 'svg: drawing stays, scripts and foreign addresses go', str_contains( $out, 'M0 0h9' ) && str_contains( $out, 'fill:red' ) && 0 === preg_match( '/script|onload|onclick|javascript|example\.com|foreignObject/i', $out ) );
$ok( 'svg: files with entities and other files refused', ! Cleaner::clean( '<!DOCTYPE svg [<!ENTITY a "b">]>' . $svg( '&a;' ) ) && ! Cleaner::clean( '<html></html>' ) && ! Cleaner::clean( 'x' ) );
Modules::enabled( 'svg' ) || HexaAddOns\Modules\Svg\Files::init();
$tmp = wp_tempnam( 'x.svg' );
file_put_contents( $tmp, $svg( '<script>1</script><path d="M0 0h9"/>' ) );
require_once ABSPATH . 'wp-admin/includes/file.php';
$it = array( 'name' => 'hxa-test.svg', 'tmp_name' => $tmp, 'type' => 'image/svg+xml', 'error' => 0, 'size' => filesize( $tmp ) );
$up = wp_handle_sideload( $it, array( 'test_form' => false ) );
$ok( 'svg: uploaded and cleaned', isset( $up['file'] ) && ! str_contains( file_get_contents( $up['file'] ), 'script' ) );
isset( $up['file'] ) && wp_delete_file( $up['file'] );
wp_set_current_user( 0 );
$ok( 'svg: not for others', ! isset( get_allowed_mime_types()['svg'] ) );
wp_set_current_user( 1 );

// ---- Duplicate
$id   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Back\\\\slash "page"' ) );
$tree = array( 'version' => 2, 'root' => array( array( 'id' => 'box', 'type' => 'container', 'props' => array(), 'children' => array( array( 'id' => 'aa11', 'type' => 'widget', 'widget' => 'hxb/heading', 'data' => array( 'text' => 'Quote " and back\\slash ąę' ) ) ) ) ) );
HexaBuilder\Builder\Storage::save( $id, $tree );
add_post_meta( $id, 'multi', 'one' );
add_post_meta( $id, 'multi', array( 'a' => 'b\\c' ) );
add_post_meta( $id, '_edit_lock', '1:1' );
$new = Copier::copy( get_post( $id ) );
$ok( 'copy is a draft with its own title', is_int( $new ) && 'draft' === get_post_status( $new ) && 'Back\\slash "page" (copy)' === get_post( $new )->post_title );
$ok( 'layout copied exactly', '' !== get_post_meta( $id, '_hexa_data', true ) && get_post_meta( $id, '_hexa_data', true ) === get_post_meta( $new, '_hexa_data', true ) );
$ok( 'content copied', get_post( $id )->post_content === get_post( $new )->post_content && str_contains( get_post( $new )->post_content, 'slash ąę' ) );
$ok( 'repeated and nested fields copied', get_post_meta( $id, 'multi' ) === get_post_meta( $new, 'multi' ) && 2 === count( get_post_meta( $new, 'multi' ) ) );
$ok( 'lock and stylesheet data not copied', ! metadata_exists( 'post', $new, '_edit_lock' ) && ! metadata_exists( 'post', $new, '_hexa_css_hash' ) );
$post = wp_insert_post( array( 'post_title' => 'With terms', 'post_status' => 'publish' ) );
wp_set_object_terms( $post, array( 'news-x' ), 'post_tag' );
$twin = Copier::copy( get_post( $post ) );
$ok( 'terms copied', array( 'news-x' ) === wp_get_object_terms( $twin, 'post_tag', array( 'fields' => 'names' ) ) );
wp_delete_post( $twin, true );
wp_delete_post( $post, true );
$ok( 'link in the list', isset( Copier::row_action( array(), get_post( $id ) )['hxa_copy'] ) );
$ok( 'no link for saved messages', array() === Copier::row_action( array(), new WP_Post( (object) array( 'ID' => 0, 'post_type' => 'hexa_form_entry', 'post_status' => 'private' ) ) ) );
$sub = get_user_by( 'login', 'hxa_sub' )->ID ?? wp_insert_user( array( 'user_login' => 'hxa_sub', 'user_pass' => 'x', 'user_email' => 'sub@example.com', 'role' => 'subscriber' ) );
wp_set_current_user( $sub );
$ok( 'subscribers cannot copy', ! Copier::allowed( get_post( $id ) ) );

// ---- Code
$code = "<script>\nif (1 < 2 && 'a\\\\b') { x(); }\n</script>";
$save( 'code', array( 'head' => $code ) );
$ok( 'code from people without unfiltered_html is not saved', '' === Options::stored( 'code' )['head'] );
wp_set_current_user( 1 );
$save( 'cookies', array( 'enabled' => 1, 'cat_a' => 1 ) );
$save( 'code', array( 'head' => $code, 'body' => '<i id="b"></i>', 'footer' => '<i id="f"></i>', 'stats' => '<script src="https://x.example/s.js"></script><script>s()</script>', 'marketing' => '<script>m()</script>', 'css' => ".a > .b { color: red }\n</style><script>alert(1)</script>", 'skip_staff' => 1 ) );
$ok( 'code saved unchanged', $code === Options::stored( 'code' )['head'] );
$head = $print( array( Output::class, 'head' ) );
$ok( 'code printed in the header', str_contains( $head, $code ) );
$ok( 'CSS cannot close its element', 1 === substr_count( $head, '</style' ) && str_contains( $head, '.a > .b { color: red }' ) );
$ok( 'code after <body> printed once', str_contains( $print( array( Output::class, 'body' ) ), 'id="b"' ) && '' === $print( array( Output::class, 'body' ) ) );
$ok( 'waiting code not used for editors', array() === Output::waiting() );
wp_set_current_user( 0 );
$foot = $print( array( Output::class, 'footer' ) );
$ok( 'waiting code is only data', str_contains( $foot, 'data-hxa-code="a"' ) && str_contains( $foot, 'data-hxa-code="m"' ) && ! str_contains( $foot, '<script>s()' ) && ! str_contains( $foot, '<script src=' ) );
wp_set_current_user( 1 );
$ok( 'warning: category missing in the banner', str_contains( $print( static fn() => Output::status( 'code' ) ), 'notice-warning' ) );
$save( 'cookies', array() );
wp_set_current_user( 0 );
$ok( 'without a banner nothing waits', array() === Output::waiting() );
wp_set_current_user( 1 );

// ---- SMTP
$pass = 'p%41<b>&"\\ x';
$save( 'smtp', array( 'enabled' => 1, 'host' => 'mail.example.com', 'secure' => 'ssl', 'port' => 465, 'user' => 'me@example.com', 'pass' => $pass, 'force' => 1, 'log' => 1, 'days' => 30 ) );
$ok( 'password kept exactly', $pass === Mailer::password() );
$save( 'smtp', array( 'enabled' => 1, 'host' => 'mail.example.com', 'secure' => 'ssl', 'port' => 465, 'user' => 'me@example.com', 'pass' => '', 'force' => 1, 'log' => 1, 'days' => 30 ) );
$ok( 'empty field keeps the password', $pass === Mailer::password() );
require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
$m = new PHPMailer\PHPMailer\PHPMailer( true );
Mailer::setup( $m );
$ok( 'mailer set up', 'smtp' === $m->Mailer && 'mail.example.com' === $m->Host && 465 === $m->Port && 'ssl' === $m->SMTPSecure && $m->SMTPAuth && $pass === $m->Password );
$ok( 'sender: the mailbox', 'me@example.com' === Mailer::from( 'other@example.com' ) );
$save( 'smtp', array( 'enabled' => 1, 'host' => 'mail.example.com', 'secure' => 'none', 'port' => 25, 'user' => 'me@example.com', 'from_name' => 'Shop', 'log' => 1, 'days' => 30 ) );
$ok( 'sender of other plugins respected', 'other@example.com' === Mailer::from( 'other@example.com' ) && 'me@example.com' === Mailer::from( 'wordpress@example.com' ) && 'Shop' === Mailer::from_name( 'WordPress' ) && 'X' === Mailer::from_name( 'X' ) );
$m = new PHPMailer\PHPMailer\PHPMailer( true );
Mailer::setup( $m );
$ok( 'no encryption only when chosen', '' === $m->SMTPSecure && false === $m->SMTPAutoTLS );
Log::clear();
Log::sent( array( 'to' => array( 'Jan <jan@example.com>', 'ann@example.com' ), 'subject' => "Hi <b>you</b>", 'message' => 'SECRET' ) );
Log::failed( new WP_Error( 'wp_mail_failed', 'SMTP Error: Could not authenticate.', array( 'to' => array( 'x@example.com' ), 'subject' => 'Bad' ) ) );
$rows = Log::all();
$ok( 'log: newest first, result, no text', 2 === count( $rows ) && 'SMTP Error: Could not authenticate.' === $rows[0]['error'] && '' === $rows[1]['error'] && ! str_contains( (string) wp_json_encode( $rows ), 'SECRET' ) );
$ok( 'log: personal data export', 1 === count( Log::export( 'JAN@example.com' )['data'] ) && array() === Log::export( 'an@example.com' )['data'] );
$ok( 'log: personal data erased', Log::erase( 'jan@example.com' )['items_removed'] && 1 === count( Log::all() ) );
$ok( 'log shown', str_contains( $print( static fn() => Panel::bottom( 'smtp' ) ), 'x@example.com' ) );
$save( 'smtp', array() );
$ok( 'log removed when switched off', array() === Log::all() );
$ok( 'test message: bad address', ! Panel::send_test( 'nope' )['ok'] );

// ---- Omnibus
if ( class_exists( 'WC_Product_Simple' ) ) {
	$save( 'omnibus', array( 'enabled' => 1, 'where' => 'all' ) );
	$old  = wc_get_products( array( 'limit' => -1, 'status' => 'any', 'return' => 'ids' ) );
	$day  = DAY_IN_SECONDS;
	$now  = time();
	$make = static function ( array $steps ) use ( $now, $day ): WC_Product {
		$p = new WC_Product_Simple();
		$p->set_name( 'Omnibus' );
		$p->set_status( 'publish' );
		$p->save();
		foreach ( $steps as [ $ago, $regular, $sale ] ) {
			$p->set_regular_price( (string) $regular );
			$p->set_sale_price( (string) $sale );
			$p->set_price( (string) ( '' === $sale ? $regular : $sale ) );
			History::record( $p, $now - $ago * $day );
		}
		return $p;
	};
	$ok( 'first sale: price before it', 100.0 === History::lowest( $make( array( array( 90, 100, '' ), array( 5, 100, 80 ) ) ) ) );
	$ok( 'earlier sale within 30 days counts', 70.0 === History::lowest( $make( array( array( 90, 100, '' ), array( 40, 100, 70 ), array( 20, 100, '' ), array( 5, 100, 80 ) ) ) ) );
	$ok( 'earlier sale that ended before the 30 days does not', 100.0 === History::lowest( $make( array( array( 90, 100, '' ), array( 60, 100, 70 ), array( 50, 100, '' ), array( 5, 100, 80 ) ) ) ) );
	$ok( 'the 30 days end when the sale begins, not today', 90.0 === History::lowest( $make( array( array( 90, 100, '' ), array( 70, 90, '' ), array( 65, 100, '' ), array( 50, 100, 80 ) ) ) ) );
	$ok( 'next reduction during a sale: price before it', 80.0 === History::lowest( $make( array( array( 90, 100, '' ), array( 10, 100, 80 ), array( 5, 100, 70 ) ) ) ) );
	$ok( 'regular price raised to pretend a sale', 80.0 === History::lowest( $make( array( array( 90, 80, '' ), array( 5, 100, 80 ) ) ) ) );
	$ok( 'on sale since the first entry: not known', null === History::lowest( $make( array( array( 5, 100, 80 ) ) ) ) );
	$typo = $make( array( array( 90, 100, '' ) ) );
	foreach ( array( array( 900, 10 ), array( 800, 100 ) ) as [ $sec, $price ] ) {
		$typo->set_regular_price( (string) $price );
		$typo->set_price( (string) $price );
		History::record( $typo, $now - 3 * $day - 1000 + ( 1000 - $sec ) );
	}
	$typo->set_sale_price( '60' );
	$typo->set_price( '60' );
	History::record( $typo, $now - $day );
	$ok( 'a price corrected at once is ignored', 100.0 === History::lowest( $typo ) );

	$p = new WC_Product_Simple();
	$p->set_name( 'Saved' );
	$p->set_status( 'publish' );
	$p->set_regular_price( '50' );
	$p->save();
	$ok( 'saving a product remembers the price', 1 === count( History::entries( $p->get_id() ) ) );
	$p->save();
	$ok( 'no entry without a change', 1 === count( History::entries( $p->get_id() ) ) );
	$p->set_sale_price( '40' );
	$p->save();
	$p = wc_get_product( $p->get_id() );
	Display::init();
	$html = $p->get_price_html();
	$ok( 'shown next to the price', str_contains( $html, 'hxa-omnibus' ) && str_contains( wp_strip_all_tags( $html ), '50' ) );
	$p->update_meta_data( History::MANUAL, '45' );
	$p->save();
	$ok( 'amount typed by hand wins', 45.0 === History::lowest( $p ) );
	$p->set_sale_price( '' );
	$p->save();
	$ok( 'and is removed after the sale', '' === get_post_meta( $p->get_id(), History::MANUAL, true ) );
	$ok( 'nothing without a sale', ! str_contains( wc_get_product( $p->get_id() )->get_price_html(), 'hxa-omnibus' ) );

	// Sale planned by date and started by WooCommerce itself.
	$p->set_sale_price( '30' );
	$p->set_date_on_sale_from( $now + $day );
	$p->save();
	$before = count( History::entries( $p->get_id() ) );
	update_post_meta( $p->get_id(), '_sale_price_dates_from', $now - 60 );
	wp_cache_flush();
	wc_scheduled_sales();
	$last = History::entries( $p->get_id() );
	$ok( 'sale started by its date is remembered', count( $last ) === $before + 1 && 30.0 === end( $last )['p'] && 1 === end( $last )['s'] );

	// Variations.
	$v = new WC_Product_Variable();
	$v->set_name( 'Variable' );
	$v->set_status( 'publish' );
	$a = new WC_Product_Attribute();
	$a->set_name( 'Size' );
	$a->set_options( array( 'S', 'L' ) );
	$a->set_variation( true );
	$v->set_attributes( array( $a ) );
	$v->save();
	$ids = array();
	foreach ( array( 'S' => 60, 'L' => 70 ) as $size => $price ) {
		$one = new WC_Product_Variation();
		$one->set_parent_id( $v->get_id() );
		$one->set_attributes( array( 'size' => $size ) );
		$one->set_regular_price( (string) $price );
		$one->save();
		$one->set_sale_price( '55' );
		$one->save();
		$ids[] = $one->get_id();
	}
	WC_Product_Variable::sync( $v->get_id() );
	$v = wc_get_product( $v->get_id() );
	$ok( 'variation has its own amount', 70.0 === History::lowest( wc_get_product( $ids[1] ) ) );
	$ok( 'variations at one price: shown at the product', 1 === substr_count( $v->get_price_html(), 'hxa-omnibus' ) && str_contains( $v->get_price_html(), '60' ) );
	delete_post_meta( $ids[0], History::META );
	History::scan();
	$ok( 'daily look adds missing entries', 1 === count( History::entries( $ids[0] ) ) );
	$copy = ( new WC_Admin_Duplicate_Product() )->product_duplicate( wc_get_product( $p->get_id() ) );
	$ok( 'a copied product starts its own history', 1 === count( History::entries( $copy->get_id() ) ) );
	foreach ( array_diff( wc_get_products( array( 'limit' => -1, 'status' => 'any', 'return' => 'ids' ) ), $old ) as $id ) {
		wc_get_product( $id )->delete( true ); // Other tests use the newest products.
	}
}

foreach ( $keep as $slug => $value ) {
	false === $value ? delete_option( Options::name( $slug ) ) : update_option( Options::name( $slug ), $value );
}
Options::reset();
echo $fail ? "$fail failed\n" : "all passed\n";
exit( $fail ? 1 : 0 );
