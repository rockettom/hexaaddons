<?php
/**
 * Module of 0.14.0: question about age.
 *   wp eval-file tests/p10free_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules\Age\Gate;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$evil  = '"><script>alert(1)</script>';
$keep  = get_option( Options::name( 'age' ), null );
$trash = array();
$set   = static function ( array $o ): void {
	update_option( Options::name( 'age' ), $o );
	Options::reset();
};
$ok( 'a new site asks nobody', 'age' === HexaAddOns\Modules::all()['age']->slug() && '' === Options::get( 'age' )['where'] );

$set( array( 'where' => 'site', 'age' => '21', 'title' => 'Are you {age}?' . $evil, 'text' => 'Only {age}+' . $evil, 'how' => 'yes' ) );
$html = Gate::html();
$ok( 'the age is put into the texts', str_contains( $html, 'Are you 21?' ) && str_contains( $html, 'data-age="21"' ) );
$ok( 'texts of the owner are escaped', ! str_contains( $html, '<script>' ) );
$ok( 'it is a dialog for screen readers', str_contains( $html, 'role="dialog"' ) && str_contains( $html, 'aria-modal="true"' ) );
$set( array( 'where' => 'site', 'age' => '18', 'how' => 'date' ) );
$ok( 'a date of birth can be asked', str_contains( Gate::html(), 'type="date"' ) );

$page  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Age page' ) );
$other = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Other page' ) );
$trash = array( $page, $other );
$set( array( 'where' => 'some', 'pages' => (string) $page, 'cats' => '', 'age' => '18' ) );
$ok( 'only chosen pages are covered', Gate::covers( $page ) && ! Gate::covers( $other ) );
update_post_meta( $other, Gate::META, '1' );
$ok( 'a post can ask for itself', Gate::covers( $other ) );
$term = wp_insert_term( 'Spirits', 'category', array( 'slug' => 'age-spirits' ) );
$sub  = wp_insert_term( 'Whisky', 'category', array( 'parent' => (int) $term['term_id'], 'slug' => 'age-whisky' ) );
$post = wp_insert_post( array( 'post_status' => 'publish', 'post_title' => 'Age post', 'post_category' => array( (int) $sub['term_id'] ) ) );
$trash[] = $post;
$set( array( 'where' => 'some', 'pages' => '', 'cats' => 'age-spirits', 'age' => '18' ) );
$ok( 'a category covers its sub-categories', Gate::covers( $post ) );
$ok( 'and not other posts', ! Gate::covers( $page ) );

foreach ( $trash as $id ) {
	wp_delete_post( $id, true );
}
wp_delete_term( (int) $sub['term_id'], 'category' );
wp_delete_term( (int) $term['term_id'], 'category' );
null === $keep ? delete_option( Options::name( 'age' ) ) : update_option( Options::name( 'age' ), $keep );
Options::reset();
echo $fail ? "$fail FAILED\n" : "all passed\n";
exit( $fail ? 1 : 0 );
