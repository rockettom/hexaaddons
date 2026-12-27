<?php
/**
 * Module of 0.10.0: accessibility check and statement.
 *   wp eval-file tests/p7free_test.php
 */
use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Access\Checker;
use HexaAddOns\Modules\Access\Statement;

$fail = 0;
$ok   = function ( string $name, $cond ) use ( &$fail ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
};
wp_set_current_user( 1 );
$name = Options::name( 'access' );
$keep = get_option( $name, null );
$ok( 'module: access', Modules::get( 'access' ) && 'free' === Modules::get( 'access' )->tier() );

$evil = '<script>alert(1)</script>';
Options::save( Modules::get( 'access' ), array( 'bar' => 1, 'state' => 'part', 'method' => 'self' ) );
$h    = Statement::content( Options::get( 'access' ) );
$ok( 'statement: what is missing is marked', 4 === substr_count( $h, '<mark>[' ) );
Options::save( Modules::get( 'access' ), array( 'bar' => 1, 'name' => 'Firma & Co' . $evil, 'state' => 'part', 'issues' => "Films$evil\n\nMaps", 'help' => 'Keyboard', 'method' => 'out', 'email' => 'a@example.com', 'phone' => '+48 12 345', 'authority' => "Office\nStreet 1" ) );
$h = Statement::content( Options::get( 'access' ) );
$ok( 'statement: filled in and escaped', ! str_contains( $h, '<script' ) && ! str_contains( $h, '<mark>' ) && str_contains( $h, 'Firma &amp; Co' ) && str_contains( $h, 'mailto:a@example.com' ) && str_contains( $h, 'tel:+4812345' ) );
$ok( 'statement: lists', 3 === substr_count( $h, '<li>' ) );
$ok( 'statement: valid blocks', ! array_filter( parse_blocks( $h ), static fn( array $b ): bool => null === $b['blockName'] && '' !== trim( $b['innerHTML'] ) ) );
$ok( 'statement: full state has no list of problems', ! str_contains( Statement::content( array( 'state' => 'full' ) + Options::get( 'access' ) ), 'Maps' ) );

require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
$bar = new WP_Admin_Bar();
Checker::bar( $bar );
$ok( 'check: in the bar for an editor', null !== $bar->get_node( 'hxa-access' ) );
$_GET['hxa-access'] = '1';
wp_set_current_user( 0 );
$bar = new WP_Admin_Bar();
Checker::bar( $bar );
Checker::site();
$ok( 'check: not for visitors', null === $bar->get_node( 'hxa-access' ) && ! wp_script_is( 'hxa-access', 'enqueued' ) );
wp_set_current_user( 1 );
Checker::site();
$ok( 'check: loaded only when asked', wp_script_is( 'hxa-access', 'enqueued' ) );
unset( $_GET['hxa-access'] );
$config = Checker::editor( array( 'menu' => array() ) );
$ok( 'check: in the menu of the editor', 'hxa-access-open' === ( $config['menu'][0]['event'] ?? '' ) );

null === $keep ? delete_option( $name ) : update_option( $name, $keep );
echo $fail ? "$fail failed\n" : "all passed\n";
exit( $fail ? 1 : 0 );
