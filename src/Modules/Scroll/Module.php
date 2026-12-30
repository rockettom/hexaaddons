<?php
namespace HexaAddOns\Modules\Scroll;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** "Back to top" button and reading progress bar (Free). */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'scroll';
	}

	public function title(): string {
		return __( 'Back to top and reading progress', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A button that takes the visitor back to the top of the page, and a thin bar that shows how much of a post has been read.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'top'       => array( 'type' => 'checkbox', 'label' => __( 'Back to top', 'hexaaddons' ), 'help' => __( 'Show the button on the site', 'hexaaddons' ) ),
			'ring'      => array( 'type' => 'checkbox', 'label' => __( 'Ring', 'hexaaddons' ), 'default' => true, 'help' => __( 'Show the reading progress around the button', 'hexaaddons' ) ),
			'after'     => array( 'type' => 'number', 'label' => __( 'Appears after scrolling (px)', 'hexaaddons' ), 'default' => '600', 'min' => 50, 'max' => 5000 ),
			'position'  => array( 'type' => 'select', 'label' => __( 'Position', 'hexaaddons' ), 'default' => 'right', 'options' => array( 'right' => __( 'Bottom right', 'hexaaddons' ), 'left' => __( 'Bottom left', 'hexaaddons' ), 'center' => __( 'Bottom centre', 'hexaaddons' ) ) ),
			'shape'     => array( 'type' => 'select', 'label' => __( 'Shape', 'hexaaddons' ), 'default' => 'circle', 'options' => array( 'circle' => __( 'Circle', 'hexaaddons' ), 'rounded' => __( 'Rounded corners (without the ring)', 'hexaaddons' ) ) ),
			'bg'        => array( 'type' => 'color', 'shared' => 'secondary', 'label' => __( 'Button colour', 'hexaaddons' ), 'default' => '#111827' ),
			'color'     => array( 'type' => 'color', 'shared' => 'on_secondary', 'label' => __( 'Arrow colour', 'hexaaddons' ), 'default' => '#ffffff' ),
			'devices'   => array( 'type' => 'select', 'label' => __( 'Devices', 'hexaaddons' ), 'default' => 'all', 'options' => array( 'all' => __( 'All', 'hexaaddons' ), 'mobile' => __( 'Phones only', 'hexaaddons' ), 'desktop' => __( 'Computers and tablets only', 'hexaaddons' ) ) ),
			'h_bar'     => array( 'type' => 'heading', 'label' => __( 'Reading progress', 'hexaaddons' ) ),
			'bar'       => array( 'type' => 'select', 'label' => __( 'Progress bar', 'hexaaddons' ), 'default' => 'no', 'options' => array( 'no' => __( 'Do not show', 'hexaaddons' ), 'post' => __( 'On posts', 'hexaaddons' ), 'single' => __( 'On posts, pages and other single content', 'hexaaddons' ), 'all' => __( 'Everywhere', 'hexaaddons' ) ) ),
			'bar_place' => array( 'type' => 'select', 'label' => __( 'Place of the bar', 'hexaaddons' ), 'default' => 'top', 'options' => array( 'top' => __( 'Top edge of the screen', 'hexaaddons' ), 'bottom' => __( 'Bottom edge of the screen', 'hexaaddons' ) ) ),
			'bar_size'  => array( 'type' => 'number', 'label' => __( 'Thickness (px)', 'hexaaddons' ), 'default' => '4', 'min' => 1, 'max' => 20 ),
			'bar_color' => array( 'type' => 'color', 'shared' => 'primary', 'label' => __( 'Bar colour', 'hexaaddons' ), 'default' => '#2563eb' ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		$o = Options::stored( 'scroll' );
		if ( ! is_admin() && ( ! empty( $o['top'] ) || 'no' !== ( $o['bar'] ?? 'no' ) ) ) {
			add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
			add_action( 'wp_footer', array( self::class, 'html' ) );
		}
	}

	private static function bar(): bool {
		return match ( (string) Options::get( 'scroll' )['bar'] ) {
			'post'   => is_singular( 'post' ),
			'single' => is_singular(),
			'all'    => true,
			default  => false,
		};
	}

	public static function enqueue(): void {
		if ( ! empty( Options::get( 'scroll' )['top'] ) || self::bar() ) {
			wp_enqueue_style( 'hxa-scroll', HEXAADDONS_URL . 'assets/scroll/scroll.css', array(), HEXAADDONS_VERSION );
			wp_enqueue_script( 'hxa-scroll', HEXAADDONS_URL . 'assets/scroll/scroll.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	}

	public static function html(): void {
		$o = Options::get( 'scroll' );
		if ( self::bar() ) {
			echo '<div class="hxa-read hxa-read--' . esc_attr( (string) $o['bar_place'] ) . '" style="' . esc_attr( 'height:' . (int) $o['bar_size'] . 'px;--hxa-read:' . $o['bar_color'] ) . '" aria-hidden="true"><span></span></div>';
		}
		if ( empty( $o['top'] ) ) {
			return;
		}
		$ring  = ! empty( $o['ring'] ) && 'circle' === $o['shape'];
		$class = 'hxa-top hxa-top--' . $o['position'] . ' hxa-top--' . $o['shape'] . ( 'all' !== $o['devices'] ? ' hxa-top--only-' . $o['devices'] : '' );
		echo '<button type="button" class="' . esc_attr( $class ) . '" style="' . esc_attr( '--hxa-top-bg:' . $o['bg'] . ';--hxa-top-c:' . $o['color'] ) . '" data-after="' . (int) $o['after'] . '" aria-label="' . esc_attr__( 'Back to top', 'hexaaddons' ) . '" hidden>'
			. ( $ring ? '<svg class="hxa-top__ring" viewBox="0 0 50 50" aria-hidden="true"><circle cx="25" cy="25" r="23" pathLength="100"/></svg>' : '' )
			. '<svg class="hxa-top__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V6M6 11.5L12 5.5l6 6"/></svg></button>';
	}
}
