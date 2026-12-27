<?php
/**
 * Modules of 0.9.0: own order, replacing files, comments switched off; product information required in the EU (needs
 * WooCommerce, skipped without it).
 *   wp eval-file tests/p6free_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Euinfo\Display;
use HexaAddOns\Modules\Euinfo\Info;
use HexaAddOns\Modules\Tidy\Comments;
use HexaAddOns\Modules\Tidy\Order;
use HexaAddOns\Modules\Tidy\Replace;
use HexaBuilder\Widgets\Registry;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$save = static fn( string $slug, array $input ) => Options::save( Modules::get( $slug ), $input );
$evil = '<script>alert(1)</script>';
$keep = array();
foreach ( array( 'tidy', 'euinfo' ) as $slug ) {
	$keep[ $slug ] = get_option( Options::name( $slug ) );
	$ok( "module: $slug", Modules::get( $slug ) && 'free' === Modules::get( $slug )->tier() );
}
$trash = array();

// ---- Order ----
$new = static function ( string $title, string $type = 'post', int $parent = 0, string $date = '' ) use ( &$trash ): int {
	return $trash[] = wp_insert_post( array( 'post_title' => $title, 'post_type' => $type, 'post_status' => 'publish', 'post_parent' => $parent ) + ( '' !== $date ? array( 'post_date' => $date ) : array() ) );
};
$cat  = wp_insert_term( 'Order test', 'category' )['term_id'];
$a    = $new( 'A', 'post', 0, '2020-01-01 10:00:00' );
$b    = $new( 'B', 'post', 0, '2020-01-02 10:00:00' );
$c    = $new( 'C', 'post', 0, '2020-01-03 10:00:00' );
foreach ( array( $a, $b, $c ) as $id ) {
	wp_set_post_categories( $id, array( $cat ) );
}
$mod  = get_post_field( 'post_modified_gmt', $a );
$list = static fn( array $more = array() ): array => array_map( 'intval', ( new WP_Query( array( 'post_type' => 'post', 'cat' => $cat, 'fields' => 'ids', 'posts_per_page' => 10 ) + $more ) )->posts );
$save( 'tidy', array( 'replace' => 1 ) );
$ok( 'order: nothing changes until it is switched on', array( $c, $b, $a ) === $list() );
$save( 'tidy', array( 'replace' => 1, 'o_post' => 1, 'o_page' => 1 ) );
$all = $list( array( 'cat' => 0, 'posts_per_page' => -1 ) );
Order::arrange( 'post', array( $b, $a, $c ) );
$ok( 'order: posts follow it on the site', array( $b, $a, $c ) === $list() );
$ok( 'order: other posts keep their places', array_values( array_diff( $all, array( $a, $b, $c ) ) ) === array_values( array_diff( $list( array( 'cat' => 0, 'posts_per_page' => -1 ) ), array( $a, $b, $c ) ) ) );
$ok( 'order: own sorting of a query wins', array( $a, $b, $c ) === $list( array( 'orderby' => 'date', 'order' => 'ASC' ) ) );
$ok( 'order: the date of the last change stays', get_post_field( 'post_modified_gmt', $a ) === $mod );
$n = $new( 'New' );
wp_set_post_categories( $n, array( $cat ) );
$ok( 'order: a new post is at the top', $n === $list()[0] );
$p1 = $new( 'P1', 'page' );
$p2 = $new( 'P2', 'page' );
$k1 = $new( 'K1', 'page', $p1 );
$k2 = $new( 'K2', 'page', $p1 );
Order::arrange( 'page', array( $p2, $p1, $k2, $k1 ) );
$place = static fn( int $id ): int => (int) get_post_field( 'menu_order', $id );
$ok( 'order: pages among the pages of one parent', $place( $p2 ) < $place( $p1 ) && 1 === $place( $k2 ) && 2 === $place( $k1 ) && (int) get_post_field( 'post_parent', $k2 ) === $p1 );
$ok( 'order: products and our own types are not offered', ! array_intersect( array( 'product', 'attachment', 'hexa_event' ), array_keys( Order::types() ) ) && isset( Order::types()['page'] ) );

// ---- Replace the file ----
$draw = static function ( int $w, int $h, array $rgb, string $ext = 'jpg' ): string {
	$im = imagecreatetruecolor( $w, $h );
	imagefill( $im, 0, 0, imagecolorallocate( $im, ...$rgb ) );
	$f = trailingslashit( wp_upload_dir()['path'] ) . 'hxa-new-' . wp_rand() . '.' . $ext;
	'png' === $ext ? imagepng( $im, $f ) : imagejpeg( $im, $f );
	return $f;
};
require_once ABSPATH . 'wp-admin/includes/image.php';
$add = static function ( string $file, string $type = 'image/jpeg' ) use ( &$trash ): int {
	$id = wp_insert_attachment( array( 'post_mime_type' => $type, 'post_title' => 'x', 'post_status' => 'inherit' ), $file );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $trash[] = $id;
};
$red = static function ( string $f ): bool {
	$c = imagecolorat( imagecreatefromstring( (string) file_get_contents( $f ) ), 5, 5 );
	return ( ( $c >> 16 ) & 255 ) > 200 && ( $c & 255 ) < 60;
};
foreach ( array( 'small' => array( 900, 600 ), 'big' => array( 3000, 2000 ) ) as $name => $box ) {
	$id   = $add( $draw( $box[0], $box[1], array( 20, 20, 220 ) ) );
	$url  = wp_get_attachment_url( $id );
	$old  = wp_get_attachment_metadata( $id );
	$dir  = trailingslashit( dirname( (string) get_attached_file( $id ) ) );
	$urls = array_column( $old['sizes'], 'file' );
	$up   = $draw( 500, 700, array( 230, 20, 20 ) );
	$err  = Replace::swap( $id, $up, 'image/jpeg' );
	$meta = wp_get_attachment_metadata( $id );
	$ok( "replace ($name): the address stays", '' === $err && wp_get_attachment_url( $id ) === $url && $red( (string) get_attached_file( $id ) ) );
	$ok( "replace ($name): every old size has the new picture", $urls && ! array_filter( $urls, static fn( $f ) => ! file_exists( $dir . $f ) || ! $red( $dir . $f ) ) );
	$ok( "replace ($name): dimensions are up to date", 500 === (int) $meta['width'] && 700 === (int) $meta['height'] && ! file_exists( $up ) );
	Replace::swap( $id, $draw( 3200, 1600, array( 230, 20, 20 ) ), 'image/jpeg' );
	$ok( "replace ($name): a very big picture is made smaller", 2560 === (int) wp_get_attachment_metadata( $id )['width'] && wp_get_attachment_url( $id ) === $url && 2560 === getimagesize( (string) get_attached_file( $id ) )[0] );
	$files = array_unique( array_merge( $urls, array_column( wp_get_attachment_metadata( $id )['sizes'], 'file' ), array( wp_basename( $url ) ) ) );
	wp_delete_attachment( $id, true );
	$ok( "replace ($name): deleting removes all files", ! array_filter( $files, static fn( $f ) => file_exists( $dir . $f ) ) );
}
$id  = $add( $draw( 300, 300, array( 20, 20, 220 ) ) );
$up  = $draw( 300, 300, array( 230, 20, 20 ), 'png' );
$ok( 'replace: another kind of file is refused', '' !== Replace::swap( $id, $up, 'image/png' ) && ! file_exists( $up ) && ! $red( (string) get_attached_file( $id ) ) );
wp_set_current_user( 0 );
$ok( 'replace: only for people who may edit the file', ! Replace::allowed( $id ) );
wp_set_current_user( 1 );

// ---- Comments ----
wp_insert_comment( array( 'comment_post_ID' => $a, 'comment_content' => 'Old', 'comment_approved' => 1 ) );
wp_update_post( array( 'ID' => $a, 'comment_status' => 'open' ) );
$ok( 'comments: open before', comments_open( $a ) && 1 === (int) get_comments_number( $a ) );
Comments::init();
$ok( 'comments: closed and hidden', ! comments_open( $a ) && 0 === (int) get_comments_number( $a ) );
$ok( 'comments: not deleted', 1 === count( get_comments( array( 'post_id' => $a ) ) ) );
wp_set_current_user( 0 );
$r = new WP_REST_Request( 'GET', '/wp/v2/comments' );
$r->set_param( 'post', array( $a ) );
$ok( 'comments: not listed in the REST API', array() === rest_do_request( $r )->get_data() );
wp_set_current_user( 1 );

// ---- EU information ----
if ( class_exists( 'WooCommerce' ) ) {
	$rows = array( array( 'id' => 'kaaaa1', 'name' => 'Acme' . $evil, 'contact' => 'help@acme.example', 'address' => "Street 1\n00-001 City", 'person' => '' ), array( 'id' => 'kaaaa2', 'name' => 'Far Co', 'contact' => 'far.example/contact', 'address' => 'Far away', 'person' => 'Agent, Berlin, agent@far.example' ) );
	$save( 'euinfo', array( 'where' => 'tab', 'makers' => $rows, 'product' => 1, 'checkout' => 1 ) );
	$p = new WC_Product_Simple();
	$p->set_name( 'Kettle' );
	$p->set_regular_price( '10' );
	$p->set_status( 'publish' );
	$p->set_sku( 'KET-1' );
	$p->save();
	$pid = $p->get_id();
	$ok( 'EU: nothing without a producer', '' === Info::safety_html( $p ) );
	$save( 'euinfo', array( 'where' => 'tab', 'makers' => $rows, 'rest' => 'kaaaa1', 'product' => 1, 'checkout' => 1 ) );
	$h = Info::safety_html( $p );
	$ok( 'EU: default producer, address, contact, SKU', str_contains( $h, 'Acme' ) && str_contains( $h, '00-001 City' ) && str_contains( $h, 'mailto:help@acme.example' ) && str_contains( $h, 'KET-1' ) && ! str_contains( $h, '<script' ) );
	if ( taxonomy_exists( 'product_brand' ) ) {
		$term = wp_insert_term( 'FAR co', 'product_brand' )['term_id'];
		wp_set_object_terms( $pid, array( (int) $term ), 'product_brand' );
		$h = Info::safety_html( $p );
		$ok( 'EU: producer by the brand, with the responsible person', str_contains( $h, 'Far Co' ) && str_contains( $h, 'Agent, Berlin' ) && str_contains( $h, 'href="https://far.example/contact"' ) );
		wp_delete_term( $term, 'product_brand' );
	}
	$img = $add( $draw( 400, 400, array( 0, 51, 153 ) ) );
	update_post_meta( $pid, Info::META, array( 'maker' => Info::NONE, 'warnings' => 'Hot!' . $evil, 'file' => 'https://example.com/a.pdf', 'label' => $img, 'years' => 5 ) );
	$h = Info::safety_html( $p );
	$ok( 'EU: own details of a product', ! str_contains( $h, 'Acme' ) && str_contains( $h, 'Hot!' ) && ! str_contains( $h, '<script' ) && str_contains( $h, 'a.pdf' ) );
	$ok( 'EU: label with its years for screen readers', 1 === preg_match( '/<img[^>]+alt="[^"]*5 (years|lat)/', Info::label_html( $p ) ) );
	$ok( 'EU: no notice without the official file', '' === Info::notice_html() );
	$save( 'euinfo', array( 'where' => 'tab', 'notice' => $img, 'look' => 'open', 'checkout' => 1 ) );
	$ok( 'EU: notice opens from a text', str_contains( Info::notice_html(), '<details' ) && str_contains( Info::notice_html(), wp_basename( (string) wp_get_attachment_url( $img ) ) ) );
	$GLOBALS['product'] = $p;
	$ok( 'EU: tab of the product', isset( Display::tab( array() )['hxa_safety'] ) );
	wc_load_cart();
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $pid );
	ob_start();
	Display::checkout();
	$h = (string) ob_get_clean();
	$ok( 'EU: notice and label before the order button', str_contains( $h, 'hxa-eu__notice' ) && str_contains( $h, 'hxa-eu__label' ) && str_contains( $h, 'Kettle' ) );
	WC()->cart->empty_cart();
	$w = Registry::get( 'hxa/product-safety' );
	$ok( 'EU: widget', $w && str_contains( $w->render( $w->sanitize( array( 'product' => (string) $pid ) ), 'hxb-x' ), 'Hot!' ) && '' === $w->render( $w->sanitize( array() ), 'hxb-x' ) && '' !== $w->render( $w->sanitize( array() ), 'hxb-preview' ) );
	add_filter( 'hexa_hidden_post', '__return_true' );
	$ok( 'EU: nothing about a protected product', '' === $w->render( $w->sanitize( array( 'product' => (string) $pid ) ), 'hxb-x' ) );
	remove_filter( 'hexa_hidden_post', '__return_true' );
	wc_get_product( $pid )->delete( true );
}

foreach ( $trash as $id ) {
	'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true );
}
wp_delete_term( $cat, 'category' );
foreach ( $keep as $slug => $value ) {
	false === $value ? delete_option( Options::name( $slug ) ) : update_option( Options::name( $slug ), $value );
}
Options::reset();
echo $fail ? "$fail failed\n" : "all passed\n";
exit( $fail ? 1 : 0 );
