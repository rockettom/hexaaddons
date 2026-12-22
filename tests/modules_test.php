<?php
/** Settings, cookie banner, contact button, maintenance mode and copying sections: wp eval-file tests/modules_test.php */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Chat\Button;
use HexaAddOns\Modules\Cookies\Banner;
use HexaAddOns\Modules\Maintenance\Gate;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$slugs = array( 'cookies', 'chat', 'maintenance' );
$keep  = array_map( static fn( $s ) => get_option( Options::name( $s ) ), array_combine( $slugs, $slugs ) );
$save  = static function ( string $slug, array $input ): array {
	Options::save( Modules::get( $slug ), $input );
	return Options::stored( $slug );
};
$evil  = '"><script>alert(1)</script>';

// Settings.
$s = $save( 'cookies', array( 'enabled' => '1', 'title' => $evil, 'color_bg' => 'red;}', 'days' => '9999', 'layout' => 'x', 'google_id' => 'g-abcd1234', 'cat_a' => '1', 'cat_m' => '1', 'consent_mode' => '1', 'unknown' => 'x' ) );
$ok( 'settings are cleaned', true === $s['enabled'] && ! str_contains( $s['title'], '<script' ) && '#ffffff' === $s['color_bg'] && '390' === $s['days'] && 'left' === $s['layout'] && ! isset( $s['unknown'] ) );
$ok( 'empty texts use the ready ones', '' !== Options::get( 'cookies' )['accept'] && '' === Options::raw( 'cookies' )['accept'] );

// Cookie banner.
$ok( 'Google tag IDs', 'G-ABCD1234' === Banner::google_id( ' g-abcd1234 ' ) && '' === Banner::google_id( "G-1');alert(1)//" ) && '' === Banner::google_id( 'UA-1' ) );
$ok( 'only chosen categories', array( 'a', 'm' ) === array_keys( Banner::categories() ) );
ob_start();
Banner::head();
$h = (string) ob_get_clean();
$ok( 'consent is denied first, before the Google tag', str_contains( $h, '"consent","default"' ) && strpos( $h, '"consent","default"' ) < strpos( $h, 'googletagmanager.com' ) && str_contains( $h, 'data-hxa-keep' ) );
ob_start();
Banner::html();
$h = (string) ob_get_clean();
$ok( 'banner: both choices, no hostile code', str_contains( $h, 'data-hxa-ck="all"' ) && str_contains( $h, 'data-hxa-ck="none"' ) && ! str_contains( $h, '<script' ) );

// Contact button.
$save( 'chat', array( 'enabled' => '1', 'whatsapp' => '+48 600-700-800', 'label' => $evil, 'title' => $evil ) );
$c = Button::channels();
$ok( 'WhatsApp link', 1 === count( $c ) && str_contains( (string) wp_json_encode( $c, JSON_UNESCAPED_SLASHES ), 'https://wa.me/48600700800' ) );
ob_start();
Button::html();
$ok( 'contact button is escaped', ! str_contains( (string) ob_get_clean(), '<script' ) );

// Maintenance.
$save( 'maintenance', array( 'mode' => 'off' ) );
$ok( 'site open', in_array( Gate::mode(), array( '', 'off' ), true ) );
$save( 'maintenance', array( 'mode' => 'maintenance' ) );
$ok( 'maintenance on, administrators pass', 'maintenance' === Gate::mode() && Gate::allowed() );
wp_set_current_user( 0 );
$ok( 'visitors do not', ! Gate::allowed() );
wp_set_current_user( 1 );
$save( 'maintenance', array( 'mode' => 'maintenance', 'until' => '2020-01-01T10:00' ) );
$ok( 'opens by itself', 'maintenance' !== Gate::mode() );

// Copying sections.
$ask = static function ( string $path, array $body ): WP_REST_Response {
	$r = new WP_REST_Request( 'POST', '/hexa-addons/v1/transfer/' . $path );
	$r->set_header( 'Content-Type', 'application/json' );
	$r->set_body( (string) wp_json_encode( $body ) );
	return rest_do_request( $r );
};
$r = $ask( 'export', array( 'node' => array( 'id' => 'a', 'type' => 'container', 'props' => array( 'bg_image' => 'https://example.com/a.jpg' ), 'children' => array( array( 'id' => 'b', 'type' => 'widget', 'widget' => 'hxb/heading', 'data' => array( 'text' => 'Test' ) ) ) ) ) );
$ok( 'element is packed', 200 === $r->get_status() && 'Test' === $r->get_data()['node']['children'][0]['data']['text'] );
$pic = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids' ) );
$r   = $pic && Modules::get( 'pricelist' ) ? $ask( 'export', array( 'node' => array( 'id' => 'a', 'type' => 'widget', 'widget' => 'hxa/price-list', 'data' => array( 'items' => array( array( 'name' => 'x', 'image' => (string) $pic[0] ) ) ) ) ) ) : null;
$ok( 'pictures inside lists are packed', ! $r || str_contains( (string) wp_json_encode( $r->get_data() ), 'hxa-media:0' ) );
$ok( 'not an element', 400 === $ask( 'export', array( 'node' => 'x' ) )->get_status() );
foreach ( array( 'file:///etc/passwd', 'https://example.com/a.php', 'javascript:alert(1)' ) as $url ) {
	$ok( "refused: $url", $ask( 'media', array( 'url' => $url ) )->get_status() >= 400 );
}
wp_set_current_user( 0 );
$ok( 'only for editors', in_array( $ask( 'export', array( 'node' => array( 'type' => 'container' ) ) )->get_status(), array( 401, 403 ), true ) && in_array( $ask( 'media', array( 'url' => 'https://example.com/a.jpg' ) )->get_status(), array( 401, 403 ), true ) );

foreach ( $keep as $slug => $old ) {
	false === $old ? delete_option( Options::name( $slug ) ) : update_option( Options::name( $slug ), $old );
}
echo $fail ? "\n$fail FAILED\n" : "\nall passed\n";
