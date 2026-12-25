<?php
namespace HexaAddOns\Modules\Code;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Cookies\Banner;

/**
 * Prints the code. Code that waits for consent is printed as data (it does nothing by itself) and code.js
 * starts it after the choice in the cookie banner, so the HTML is the same for everybody and page caches are safe.
 */
final class Output {

	/** Setting => category of the banner. */
	private const WAITING = array(
		'stats'     => 'a',
		'marketing' => 'm',
	);

	private static bool $body = false;

	public static function init(): void {
		add_action( 'wp_head', array( self::class, 'head' ), 100 );
		add_action( 'wp_body_open', array( self::class, 'body' ), 2 );
		add_action( 'wp_footer', array( self::class, 'body' ), 2 ); // Themes without wp_body_open.
		add_action( 'wp_footer', array( self::class, 'footer' ), 100 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function banner_on(): bool {
		return Modules::enabled( 'cookies' ) && ! empty( Options::stored( 'cookies' )['enabled'] );
	}

	/** @return array<string,string> Category => code. Empty when there is no banner: nobody could give the consent. */
	public static function waiting(): array {
		$o = Options::get( 'code' );
		if ( ! self::banner_on() || is_customize_preview() || ( ! empty( $o['skip_staff'] ) && current_user_can( 'edit_posts' ) ) ) {
			return array();
		}
		$out = array();
		foreach ( self::WAITING as $key => $cat ) {
			if ( '' !== trim( (string) $o[ $key ] ) ) {
				$out[ $cat ] = (string) $o[ $key ];
			}
		}
		return $out;
	}

	public static function enqueue(): void {
		if ( self::waiting() ) {
			wp_enqueue_script( 'hxa-code', HEXAADDONS_URL . 'assets/code/code.js', array( 'hxa-cookies' ), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	}

	private static function write( string $code ): void {
		if ( '' !== trim( $code ) ) {
			echo "\n" . $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- this is the purpose of the module; saved only by users with unfiltered_html.
		}
	}

	public static function head(): void {
		$o   = Options::get( 'code' );
		$css = trim( (string) $o['css'] );
		self::write( (string) $o['head'] );
		if ( '' !== $css ) {
			// The text cannot close the element.
			self::write( '<style id="hxa-code-css">' . preg_replace( '#<(/?style)#i', '\\\\3C $1', $css ) . '</style>' );
		}
	}

	public static function body(): void {
		if ( ! self::$body ) {
			self::$body = true;
			self::write( (string) Options::get( 'code' )['body'] );
		}
	}

	public static function footer(): void {
		self::write( (string) Options::get( 'code' )['footer'] );
		foreach ( self::waiting() as $cat => $code ) {
			wp_print_inline_script_tag( (string) wp_json_encode( $code, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), array( 'type' => 'application/json', 'data-hxa-code' => $cat ) );
		}
	}

	/** Above the settings: why code that waits for consent would never run. */
	public static function status( $slug ): void {
		if ( 'code' !== $slug ) {
			return;
		}
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your account may not add code to this site, so the code fields are locked.', 'hexaaddons' ) . '</p></div>';
		}
		$o    = Options::raw( 'code' );
		$cats = self::banner_on() ? array_keys( Banner::categories() ) : array();
		$dead = array_filter( self::WAITING, static fn( string $cat, string $key ): bool => '' !== trim( (string) $o[ $key ] ) && ! in_array( $cat, $cats, true ), ARRAY_FILTER_USE_BOTH );
		if ( $dead ) {
			$url = admin_url( 'admin.php?page=hexa-addons&module=cookies' );
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The code that waits for consent does not run now, because the cookie banner is off or does not offer this category.', 'hexaaddons' ) . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Cookie banner settings', 'hexaaddons' ) . '</a></p></div>';
		}
	}
}
