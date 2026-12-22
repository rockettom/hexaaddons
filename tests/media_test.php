<?php
/**
 * Modules of 0.4.0: scrolling strip, announcement bar, back to top, PDF, audio player.
 *   wp eval-file tests/media_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Audio\Feed;
use HexaAddOns\Modules\Notice\Bar;
use HexaBuilder\Widgets\Registry;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$evil = '"><script>alert(1)</script>';
$make = static function ( string $id, array $data, string $class = 'hxb-abc' ): string {
	$w = Registry::get( $id );
	return $w->render( $w->sanitize( $data ), $class );
};
$bad  = static fn( string $h ): bool => str_contains( $h, '<script>alert' ) || str_contains( $h, 'javascript:' );
$keep = array( 'notice' => get_option( Options::name( 'notice' ) ), 'scroll' => get_option( Options::name( 'scroll' ) ) );
$save = static fn( string $slug, array $input ) => Options::save( Modules::get( $slug ), $input );

foreach ( array( 'marquee', 'notice', 'scroll', 'pdf', 'audio' ) as $slug ) {
	$ok( "module: $slug", Modules::get( $slug ) && 'free' === Modules::get( $slug )->tier() );
}

$h = $make( 'hxa/marquee', array( 'items' => array( array( 'text' => $evil, 'link' => 'javascript:alert(1)' ), array( 'text' => 'Beta', 'link' => '/b/' ) ) ) );
$ok( 'strip: texts are escaped', str_contains( $h, 'Beta' ) && ! $bad( $h ) );
$ok( 'strip: nothing without items', '' === $make( 'hxa/marquee', array( 'items' => array( array( 'text' => '' ) ) ) ) );

$h = $make( 'hxa/pdf', array( 'url' => 'https://example.com/a.pdf', 'name' => $evil ) );
$ok( 'pdf: link works without scripts', str_contains( $h, 'href="https://example.com/a.pdf"' ) && ! $bad( $h ) );
$ok( 'pdf: nothing without a file', '' === $make( 'hxa/pdf', array( 'url' => '' ) ) && ! $bad( $make( 'hxa/pdf', array( 'url' => 'javascript:alert(1)' ) ) ) );

$h = $make( 'hxa/audio', array( 'source' => 'list', 'items' => array( array( 'name' => $evil, 'url' => 'https://example.com/a.mp3' ), array( 'name' => 'Two', 'url' => 'https://example.com/b.mp3' ) ) ) );
$ok( 'audio: list', str_contains( $h, 'Two' ) && str_contains( $h, '<audio' ) && ! $bad( $h ) );
$ok( 'audio: nothing without a file', '' === $make( 'hxa/audio', array() ) );
$ok( 'audio: length of recordings', '1:02:03' === Feed::clock( 3723 ) && '2:05' === Feed::clock( 125 ) );

$save( 'notice', array( 'enabled' => '1', 'text' => "One\n" . $evil, 'link' => 'javascript:alert(1)', 'button' => 'Go', 'where' => 'all', 'devices' => 'all' ) );
$h = Bar::html();
$ok( 'bar: messages', 2 === count( Bar::messages() ) && str_contains( $h, 'One' ) && ! $bad( $h ) );

$save( 'scroll', array( 'top' => '1', 'bg' => 'red;}', 'after' => '-5', 'bar' => 'none', 'position' => 'right', 'shape' => 'circle', 'devices' => 'all' ) );
$set = Options::raw( 'scroll' );
$ok( 'back to top: wrong values are replaced', 1 === preg_match( '/^#[0-9a-f]{6}$/i', $set['bg'] ) && (int) $set['after'] >= 0 );

foreach ( array( 'hxa/marquee', 'hxa/pdf', 'hxa/audio' ) as $id ) {
	$w = Registry::get( $id );
	$a = $w->assets();
	$b = $w->asset_base();
	$ok( "$id: files exist", ! array_filter( $a, static fn( string $f ): bool => ! is_file( $b['dir'] . $f ) ) );
}

foreach ( $keep as $slug => $old ) {
	false === $old ? delete_option( Options::name( $slug ) ) : update_option( Options::name( $slug ), $old );
}
Options::reset();
echo $fail ? "\n$fail FAILED\n" : "\nall passed\n";
