<?php
/**
 * Module of 0.12.0: product labels. The part with products needs WooCommerce.
 *   wp eval-file tests/p9free_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules\Labels\Labels;
use HexaAddOns\Modules\Labels\Show;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$ok( 'text is readable on every colour', '#fff' === Show::ink( '#1f2937' ) && '#111' === Show::ink( '#facc15' ) && '#111' === Show::ink( '#ffffff' ) && '#fff' === Show::ink( '#b91c1c' ) );
$module = HexaAddOns\Modules::all()['labels'];
$ok( 'without WooCommerce it says so', class_exists( 'WooCommerce' ) ? '' === $module->problem() : '' !== $module->problem() );

if ( class_exists( 'WooCommerce' ) ) {
	$evil = '"><script>alert(1)</script>';
	$keep = get_option( Options::name( 'labels' ), null );
	$omni = get_option( Options::name( 'omnibus' ), null );
	delete_option( Options::name( 'omnibus' ) );
	$set  = function ( array $rules, array $more = array() ) {
		update_option( Options::name( 'labels' ), $more + array( 'rules' => $rules, 'side' => 'left', 'shape' => 'round', 'max' => 3, 'no_sale' => true ) );
		Options::reset();
		Labels::reset();
	};
	$rule  = static fn( string $text, string $when, string $value = '' ): array => array( 'text' => $text, 'when' => $when, 'value' => $value, 'color' => '#1d4ed8' );
	$texts = function ( WC_Product $p ): array {
		Labels::reset();
		return array_column( Labels::of( wc_get_product( $p->get_id() ) ), 'text' );
	};
	$p = new WC_Product_Simple();
	$p->set_name( 'Mug' );
	$p->set_regular_price( '90' );
	$p->set_sale_price( '60' );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( 2 );
	$p->save();

	$set( array() );
	$ok( 'nothing set, nothing shown', array() === $texts( $p ) && '' === Show::html( $p ) && 'X' === Show::flash( 'X', null, $p ) );
	$set( array( $rule( 'New', 'new', '14' ), $rule( '-{percent}%', 'sale' ), $rule( 'Last {left}', 'low', '3' ) ) );
	$ok( 'new, reduced (rounded down) and last pieces', array( 'New', '-33%', 'Last 2' ) === $texts( $p ) );
	$ok( 'the usual "Sale!" gives way', '' === Show::flash( 'Sale!', null, $p ) );
	$ok( 'and stays when there is no label for it', 'Sale!' === ( function () use ( $set, $rule, $p ) {
		$set( array( $rule( 'New', 'new', '14' ) ) );
		return Show::flash( 'Sale!', null, $p );
	} )() );
	$set( array( $rule( 'New', 'new', '14' ), $rule( '-{percent}%', 'sale' ) ), array( 'max' => 1 ) );
	$ok( 'at most as many as set', array( 'New' ) === $texts( $p ) );
	$p->set_date_created( time() - 20 * DAY_IN_SECONDS );
	$p->set_stock_quantity( 4 );
	$p->save();
	$set( array( $rule( 'New', 'new', '14' ), $rule( 'Last {left}', 'low', '3' ), $rule( 'Hit', 'best', '1' ), $rule( 'Star', 'star' ) ) );
	$ok( 'conditions that are not met', array() === $texts( $p ) );
	$p->set_featured( true );
	$p->update_meta_data( Labels::META, $evil );
	$p->save();
	$ok( 'label of one product comes first, code is only text', $evil === $texts( $p )[0] && 'Star' === $texts( $p )[1] && ! str_contains( Show::html( wc_get_product( $p->get_id() ) ), '<script' ) );

	$top   = wp_insert_term( 'P9 top', 'product_cat' );
	$under = wp_insert_term( 'P9 under', 'product_cat', array( 'parent' => $top['term_id'] ) );
	$p->delete_meta_data( Labels::META );
	$p->set_category_ids( array( $under['term_id'] ) );
	$p->save();
	$set( array( $rule( 'Cat', 'cat', 'p9-top' ), $rule( 'Other', 'cat', 'no-such' ), $rule( 'Tag', 'tag', 'p9-top' ) ) );
	$ok( 'category with the ones below it', array( 'Cat' ) === $texts( $p ) );
	$ok( 'widgets of PRO get the labels', str_contains( Show::widget( '<b>Sale!</b>', wc_get_product( $p->get_id() ) ), '<b>Sale!</b><span class="hxa-label"' ) && 'x' === Show::widget( 'x', null ) );
	$p->set_stock_quantity( 0 );
	$p->save();
	$ok( 'sold out: no labels', array() === $texts( $p ) );

	$v = new WC_Product_Variable();
	$a = new WC_Product_Attribute();
	$a->set_name( 'Size' );
	$a->set_options( array( 'S', 'M' ) );
	$a->set_variation( true );
	$v->set_name( 'Shirt' );
	$v->set_attributes( array( $a ) );
	$v->save();
	foreach ( array( array( 'S', '90' ), array( 'M', '50' ) ) as $one ) {
		$x = new WC_Product_Variation();
		$x->set_parent_id( $v->get_id() );
		$x->set_attributes( array( 'size' => $one[0] ) );
		$x->set_regular_price( '100' );
		$x->set_sale_price( $one[1] );
		$x->save();
	}
	WC_Product_Variable::sync( $v->get_id() );
	$set( array( $rule( '-{percent}%', 'sale' ) ) );
	$ok( 'different reductions of variants: "up to"', 1 === count( $texts( $v ) ) && str_contains( $texts( $v )[0], '-50%' ) && '-50%' !== $texts( $v )[0] );

	foreach ( $v->get_children() as $id ) {
		wp_delete_post( $id, true );
	}
	wp_delete_post( $v->get_id(), true );
	wp_delete_post( $p->get_id(), true );
	wp_delete_term( $under['term_id'], 'product_cat' );
	wp_delete_term( $top['term_id'], 'product_cat' );
	null === $keep ? delete_option( Options::name( 'labels' ) ) : update_option( Options::name( 'labels' ), $keep );
	null === $omni ? delete_option( Options::name( 'omnibus' ) ) : update_option( Options::name( 'omnibus' ), $omni );
	Options::reset();
	Labels::reset();
}
echo $fail ? "FAILED: $fail\n" : "All tests passed.\n";
exit( $fail ? 1 : 0 );
