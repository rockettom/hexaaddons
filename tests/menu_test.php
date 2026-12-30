<?php
/** Data of the site shared by modules, the HexaApp menu and "Show in the left menu": wp eval-file tests/menu_test.php */
use HexaAddOns\Admin\App_Menu;
use HexaAddOns\Admin\Catalog;
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Site;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
if ( ! Site::available() ) { // HexaBuilder before 1.18.0: nothing is shared.
	$ok( 'an older HexaBuilder: no shared data, no shared menu', '' === Site::get( 'company' ) && ! App_Menu::shared() && get_option( 'admin_email' ) === Site::notify() );
	return;
}
$data  = array( 'company' => 'Acme Ltd', 'phone' => '+48 111', 'email' => 'shop@example.com', 'notify' => 'desk@example.com', 'primary' => '#fc0', 'secondary' => '#1e3a8a', 'terms' => '', 'logo' => '' );
$site  = static fn( $d ) => array_merge( (array) $d, $data );
$keep  = array();
$names = array( Modules::OPTION, App_Menu::LEFT );
foreach ( Modules::all() as $slug => $module ) {
	$names[] = Options::name( (string) $slug );
}
foreach ( $names as $name ) {
	$keep[ $name ] = get_option( $name );
}
add_filter( 'hexa_site_data', $site, 99 );
\HexaBuilder\Core\Site_Data::reset();
Options::reset();

// Values of the site.
$ok( 'one line of contact details', 'shop@example.com, +48 111' === Site::get( 'contact' ) );
$ok( 'short colours are written in full', '#ffcc00' === Site::get( 'primary' ) );
$ok( 'white text gets the colour it is readable on', '#1e3a8a' === Site::get( 'primary_white' ) );
$ok( 'notifications: own address, the one of the site', 'own@example.com' === Site::notify( 'own@example.com' ) && 'desk@example.com' === Site::notify() && 'desk@example.com' === Site::notify( 'broken' ) );

// Every shared field of every module points at something that exists, and is empty until somebody fills it in.
$known  = array_merge( array_keys( \HexaBuilder\Core\Site_Data::all() ), array( 'contact', 'primary_white', 'secondary_white' ) );
$wrong  = array();
$shared = array();
foreach ( Modules::all() as $slug => $module ) {
	foreach ( $module->options() as $key => $field ) {
		if ( ! empty( $field['shared'] ) ) {
			in_array( $field['shared'], $known, true ) || ( $wrong[] = "$slug.$key" );
			$shared[ $slug ][ $key ] = $field;
		}
	}
}
$ok( 'shared fields: ' . count( $shared, COUNT_RECURSIVE ) . ' ' . implode( ', ', $wrong ), $shared && ! $wrong );

// A module without a value of its own uses the one of the site; its own value wins; "everywhere" drops it again.
$slug = isset( $shared['age'] ) ? 'age' : (string) array_key_first( $shared );
$key  = (string) array_key_first( array_filter( $shared[ $slug ], static fn( $f ) => 'color' === $f['type'] ) );
$want = Site::get( (string) $shared[ $slug ][ $key ]['shared'] );
delete_option( Options::name( $slug ) );
Options::reset();
$ok( 'colour of the site', '' !== $want && $want === Options::get( $slug )[ $key ] );
Options::save( Modules::get( $slug ), array( $key => '#123456' ) );
$ok( 'own colour', '#123456' === Options::get( $slug )[ $key ] );
Options::save( Modules::get( $slug ), array( $key => '#123456', $key . '__site' => '1' ) );
$ok( '"Colour of the site" ticked', $want === Options::get( $slug )[ $key ] );
Options::save( Modules::get( $slug ), array( $key => '#123456' ) );
do_action( 'hexa_site_everywhere', 'contact' );
$ok( 'contact details everywhere: colours stay', '#123456' === Options::get( $slug )[ $key ] );
do_action( 'hexa_site_everywhere', 'brand' );
$ok( 'colours everywhere: the own one is gone', $want === Options::get( $slug )[ $key ] );
ob_start();
Options::render( Modules::get( $slug ) );
$ok( 'settings say where the value comes from', str_contains( (string) ob_get_clean(), $key . '__site' ) );
remove_filter( 'hexa_site_data', $site, 99 );
\HexaBuilder\Core\Site_Data::reset();
Options::reset();
$ok( 'a site without data: modules look as before', '' !== (string) Options::get( $slug )[ $key ] && $want !== Options::get( $slug )[ $key ] );

// Menu.
Modules::save( array_fill_keys( array_keys( Modules::all() ), true ) );
delete_option( App_Menu::LEFT );
$empty = array( 'hexaaddons' => array( 'label' => 'HexaAddOns', 'sections' => array() ), 'templates' => array( 'label' => 'T', 'sections' => array() ) );
$list  = static function () use ( $empty ): array {
	$out = array();
	foreach ( apply_filters( 'hexa_app_menu', $empty )['hexaaddons']['sections'] as $section ) {
		$out += $section['items'];
	}
	return $out;
};
$items = $list();
$shown = array_filter( $items, static fn( $i ) => empty( $i['found'] ) );
$ok( 'menu: ' . count( $shown ) . ' of ' . count( $items ) . ' items without searching', count( $shown ) > 5 && count( $shown ) <= 45 );
$ok( 'every item has a name and an address', ! array_filter( $items, static fn( $i ) => '' === $i['label'] || '' === $i['url'] ) );
$ok( 'only "Modules" is on the left at first', 1 === count( array_filter( $items, static fn( $i ) => ! empty( $i['left'] ) ) ) );
App_Menu::pin( 'forms', true );
App_Menu::pin( 'forms', true );
$ok( '"Show in the left menu"', array( 'forms' ) === App_Menu::pinned() && 2 === count( array_filter( $list(), static fn( $i ) => ! empty( $i['left'] ) ) ) );
App_Menu::pin( 'forms', false );
$ok( 'and off again', array() === App_Menu::pinned() );
Modules::save( array_fill_keys( array_keys( Modules::all() ), false ) );
$ok( 'modules that are off are not in the menu', 1 === count( $list() ) );
Modules::save( array_fill_keys( array_keys( Modules::all() ), true ) );

// The screen of a module that shares an item of the menu shows the name of the item.
$wrong = array();
$hubs  = new ReflectionClassConstant( Catalog::class, 'HUBS' );
foreach ( $hubs->getValue() as $key => $slugs ) {
	$slug = $slugs[0];
	$hub  = Catalog::hub( $slug );
	foreach ( Catalog::LISTS[ $slug ] ?? array() as $type ) {
		if ( ! post_type_exists( $type ) ) {
			continue;
		}
		$GLOBALS['pagenow'] = 'edit.php';
		$GLOBALS['typenow'] = $type;
		$_GET['post_type']  = $type;
		ob_start();
		App_Menu::tabs();
		$html = (string) ob_get_clean();
		str_contains( $html, esc_html( $hub['label'] ) ) || ( $wrong[] = $key );
		break;
	}
}
unset( $_GET['post_type'], $GLOBALS['typenow'] );
$ok( 'every shared screen shows the name from the menu ' . implode( ', ', $wrong ), ! $wrong );

// "?": every module and widget of ours says what it is for.
$none = array();
foreach ( Modules::all() as $module ) {
	ob_start();
	App_Menu::help( $module );
	str_contains( (string) ob_get_clean(), esc_html( $module->title() ) ) || ( $none[] = $module->slug() );
}
$ok( 'every module has a page behind "?" ' . implode( ', ', $none ), ! $none );
$none = array();
foreach ( \HexaBuilder\Widgets\Registry::all() as $widget ) {
	if ( str_starts_with( $widget::class, 'HexaAddOns\\' ) && '' === \HexaBuilder\Widgets\Widget_Help::text( $widget ) ) {
		$none[] = $widget->id();
	}
}
$ok( 'every widget says what it is for ' . implode( ', ', $none ), ! $none );

foreach ( $keep as $name => $value ) {
	false === $value ? delete_option( $name ) : update_option( $name, $value );
}
Options::reset();
echo $fail ? "FAIL $fail\n" : "ok   all\n";
