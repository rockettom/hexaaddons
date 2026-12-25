<?php
/**
 * Content the integration tests need: a category with a sub-category, posts with pictures and, with
 * WooCommerce, products (on sale, featured, out of stock, low stock, with a colour attribute).
 * Only for a THROW-AWAY site:  wp eval-file tests/seed.php
 */
wp_set_current_user( 1 );
// A new site starts with the basic modules only; the tests use all of them.
HexaAddOns\Modules::save( array_fill_keys( array_keys( HexaAddOns\Modules::all() ), true ) );
if ( get_option( 'hxa_test_seeded' ) ) {
	echo "already seeded\n";
	return;
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$parent = wp_insert_term( 'Parent cat', 'category' )['term_id'];
$child  = wp_insert_term( 'Child cat', 'category', array( 'parent' => $parent ) )['term_id'];
$images = array();
foreach ( array( array( 60, 90, 160 ), array( 160, 90, 60 ), array( 60, 140, 90 ) ) as $i => $rgb ) {
	$im = imagecreatetruecolor( 900, 700 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, ...$rgb ) );
	$tmp = wp_tempnam( 'seed.png' );
	imagepng( $im, $tmp );
	$images[] = media_handle_sideload( array( 'name' => "seed-$i.png", 'tmp_name' => $tmp ), 0 );
}
for ( $i = 1; $i <= 8; $i++ ) {
	$id = wp_insert_post( array(
		'post_title'    => "Seed post $i",
		'post_status'   => 'publish',
		'post_content'  => "<p>Lorem $i ipsum dolor.</p>",
		'post_category' => array( $i % 2 ? $parent : $child ),
	) );
	set_post_thumbnail( $id, $images[ $i % 3 ] );
}

if ( class_exists( 'WC_Product_Simple' ) ) {
	update_option( 'woocommerce_coming_soon', 'no' );
	WC_Install::create_pages();
	$attr = wc_create_attribute( array( 'name' => 'Color', 'slug' => 'color' ) );
	register_taxonomy( 'pa_color', array( 'product' ) );
	$colors = array();
	foreach ( array( 'Red', 'Blue' ) as $name ) {
		$colors[] = wp_insert_term( $name, 'pa_color' )['term_id'];
	}
	$cat = wp_insert_term( 'Mugs', 'product_cat' )['term_id'];
	for ( $i = 1; $i <= 8; $i++ ) {
		$p = new WC_Product_Simple();
		$p->set_name( "Seed product $i" );
		$p->set_status( 'publish' );
		$p->set_sku( "SEED-$i" );
		$p->set_regular_price( (string) ( 20 + $i ) );
		if ( 0 === $i % 3 ) {
			$p->set_sale_price( (string) ( 10 + $i ) );
		}
		$p->set_featured( $i <= 2 );
		if ( 5 === $i ) {
			$p->set_stock_status( 'outofstock' );
		}
		if ( $i > 6 ) {
			$p->set_manage_stock( true );
			$p->set_stock_quantity( 3 );
		}
		$a = new WC_Product_Attribute();
		$a->set_id( $attr );
		$a->set_name( 'pa_color' );
		$a->set_options( array( $colors[ $i % 2 ] ) );
		$a->set_visible( true );
		$p->set_attributes( array( $a ) );
		$p->set_image_id( $images[ $i % 3 ] );
		$p->set_gallery_image_ids( $images );
		$p->set_category_ids( array( $cat ) );
		$p->save();
	}
}
update_option( 'hxa_test_seeded', 1 );
echo "seeded\n";
