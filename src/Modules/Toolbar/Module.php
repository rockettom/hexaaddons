<?php
namespace HexaAddOns\Modules\Toolbar;

defined( 'ABSPATH' ) || exit;

/** Accessibility toolbar for visitors (Free): bigger text, contrast, links, font, animations. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'toolbar';
	}

	public function title(): string {
		return __( 'Accessibility toolbar', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A small panel for visitors: bigger text, high contrast, underlined links, a readable font and stopped animations. The choice is remembered in the browser. It helps, but it does not make a site accessible by itself: use the Access checker too.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Show a floating button on every page, or put the toolbar in a place of your choice with the widget. Nothing is sent anywhere: the choice stays in the browser of the visitor.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'float'    => array( 'type' => 'checkbox', 'label' => __( 'Floating button on every page', 'hexaaddons' ), 'default' => true ),
			'side'     => array( 'type' => 'select', 'label' => __( 'Side', 'hexaaddons' ), 'default' => 'left', 'options' => array( 'left' => __( 'Left', 'hexaaddons' ), 'right' => __( 'Right', 'hexaaddons' ) ) ),
			'features' => array( 'type' => 'text', 'label' => __( 'Features', 'hexaaddons' ), 'default' => 'text,contrast,links,font,motion', 'help' => __( 'Comma separated: text, contrast, links, font, motion.', 'hexaaddons' ) ),
		);
	}

	public function init(): void {
		add_action( 'wp_footer', array( $this, 'float_button' ) );
	}

	public function widgets(): array {
		return array( new Toolbar_Widget() );
	}

	/** @return string[] */
	public static function features( string $list ): array {
		$all = array( 'text', 'contrast', 'links', 'font', 'motion' );
		$out = array_values( array_intersect( $all, array_map( 'trim', explode( ',', strtolower( $list ) ) ) ) );
		return $out ? $out : $all;
	}

	public function float_button(): void {
		$set = \HexaAddOns\Admin\Options::get( 'toolbar' );
		if ( empty( $set['float'] ) || is_admin() ) {
			return;
		}
		self::enqueue();
		echo Toolbar_Widget::panel( self::features( (string) ( $set['features'] ?? '' ) ), 'float', 'right' === ( $set['side'] ?? '' ) ? 'right' : 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in panel().
	}

	public static function enqueue(): void {
		wp_enqueue_style( 'hxa-toolbar', HEXAADDONS_URL . 'assets/toolbar/toolbar.css', array(), HEXAADDONS_VERSION );
		wp_enqueue_script( 'hxa-toolbar', HEXAADDONS_URL . 'assets/toolbar/toolbar.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
}
