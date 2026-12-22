<?php
namespace HexaAddOns\Modules\Notice;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/**
 * The announcement bar. Dates and "closed" are checked in the browser by a short script printed right after the
 * bar, before the page is painted, so cached pages stay right and nothing jumps.
 */
final class Bar {

	private const MAX = 6;

	private static bool $done = false;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_body_open', array( self::class, 'show' ), 1 );
		add_action( 'wp_footer', array( self::class, 'show' ), 1 ); // Themes without wp_body_open: moved up by the script.
	}

	/** @return string[] */
	public static function messages(): array {
		$lines = array_map( 'trim', preg_split( '/\R/u', (string) Options::get( 'notice' )['text'] ) ?: array() );
		return array_slice( array_values( array_filter( $lines, static fn( string $l ): bool => '' !== $l ) ), 0, self::MAX );
	}

	/** Unix time of a date from the settings; 0 = not set. */
	private static function time( string $value ): int {
		$date = '' !== $value ? date_create_immutable( $value, wp_timezone() ) : false;
		return $date ? $date->getTimestamp() : 0;
	}

	private static function visible(): bool {
		$o   = Options::get( 'notice' );
		$end = self::time( (string) $o['to'] );
		if ( ! self::messages() || ( $end > 0 && $end < time() ) ) {
			return false;
		}
		$ids  = array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', (string) $o['pages'] ) ?: array() ) );
		$here = is_singular() || is_home() ? in_array( (int) get_queried_object_id(), $ids, true ) : false;
		return match ( (string) $o['where'] ) {
			'home'  => is_front_page(),
			'only'  => $here,
			'skip'  => ! $here,
			default => true,
		};
	}

	public static function enqueue(): void {
		if ( self::visible() ) {
			wp_enqueue_style( 'hxa-notice', HEXAADDONS_URL . 'assets/notice/notice.css', array(), HEXAADDONS_VERSION );
			wp_enqueue_script( 'hxa-notice', HEXAADDONS_URL . 'assets/notice/notice.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	}

	public static function show(): void {
		if ( self::$done || ! wp_style_is( 'hxa-notice', 'enqueued' ) && ! wp_style_is( 'hxa-notice', 'done' ) ) {
			return;
		}
		self::$done = true;
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts below.
		// Hide a closed, early or finished bar before anything is painted.
		wp_print_inline_script_tag( '(function(b){if(!b)return;var d=b.dataset,n=Date.now()/1e3,c=0;try{c=+localStorage.getItem("hxa-bar-"+d.id)||0}catch(e){}if(c>n||(+d.from&&n<+d.from)||(+d.to&&n>=+d.to))b.hidden=true})(document.getElementById("hxa-bar"));' );
	}

	public static function html(): string {
		$o      = Options::get( 'notice' );
		$link   = (string) $o['link'];
		$button = trim( (string) $o['button'] );
		$items  = '';
		foreach ( self::messages() as $i => $text ) {
			$inner  = '' !== $link && '' === $button ? '<a href="' . esc_url( $link ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
			$items .= '<p class="hxa-bar__msg' . ( 0 === $i ? ' is-on' : '' ) . '">' . $inner . '</p>';
		}
		$from  = self::time( (string) $o['from'] );
		$to    = self::time( (string) $o['to'] );
		$id    = substr( md5( implode( '|', self::messages() ) . $link . $button . $from . $to ), 0, 10 );
		$class = 'hxa-bar hxa-bar--' . $o['position'] . ( 'all' !== $o['devices'] ? ' hxa-bar--only-' . $o['devices'] : '' );
		$style = '--hxa-bar-bg:' . $o['bg'] . ';--hxa-bar-c:' . $o['color'] . ';--hxa-bar-bb:' . $o['btn_bg'] . ';--hxa-bar-bc:' . $o['btn_text'];
		$units = array( __( 'd', 'hexaaddons' ), __( 'h', 'hexaaddons' ), __( 'min', 'hexaaddons' ), __( 's', 'hexaaddons' ) );

		return '<div id="hxa-bar" class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '" role="region" aria-label="' . esc_attr__( 'Announcement', 'hexaaddons' ) . '" data-id="' . $id . '" data-from="' . $from . '" data-to="' . $to . '" data-days="' . (int) $o['days'] . '">'
			. '<div class="hxa-bar__in"><div class="hxa-bar__msgs">' . $items . '</div>'
			. ( ! empty( $o['count'] ) && $to > 0 ? '<span class="hxa-bar__count" role="timer" data-units="' . esc_attr( implode( '|', $units ) ) . '"></span>' : '' )
			. ( '' !== $button && '' !== $link ? '<a class="hxa-bar__btn" href="' . esc_url( $link ) . '">' . esc_html( $button ) . '</a>' : '' )
			. '</div>'
			. ( ! empty( $o['close'] ) ? '<button type="button" class="hxa-bar__x" aria-label="' . esc_attr__( 'Close', 'hexaaddons' ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' : '' )
			. '</div>';
	}
}
