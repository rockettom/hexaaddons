<?php
namespace HexaAddOns\Modules\Toolbar;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** The toolbar placed on a page (hxa/access-toolbar). */
final class Toolbar_Widget extends Widget_Base {

	public function id(): string {
		return 'hxa/access-toolbar';
	}

	public function title(): string {
		return __( 'Accessibility toolbar', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-toolbar';
	}

	public function assets(): array {
		return array( 'css' => 'toolbar.css', 'js' => 'toolbar.js' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/toolbar/',
			'url' => HEXAADDONS_URL . 'assets/toolbar/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		return array(
			'features' => array( 'type' => 'text', 'label' => __( 'Features', 'hexaaddons' ), 'default' => 'text,contrast,links,font,motion', 'help' => __( 'Comma separated: text, contrast, links, font, motion.', 'hexaaddons' ) ),
		);
	}

	/** @return array<string,string> */
	private static function names(): array {
		return array(
			'text'     => __( 'Bigger text', 'hexaaddons' ),
			'contrast' => __( 'High contrast', 'hexaaddons' ),
			'links'    => __( 'Underline links', 'hexaaddons' ),
			'font'     => __( 'Readable font', 'hexaaddons' ),
			'motion'   => __( 'Stop animations', 'hexaaddons' ),
		);
	}

	/** @param string[] $features Keys of the features. */
	public static function panel( array $features, string $mode, string $side = 'left' ): string {
		$list = '';
		foreach ( $features as $key ) {
			$names = self::names();
			if ( isset( $names[ $key ] ) ) {
				$list .= '<li><button type="button" class="hxa-tb__opt" data-hxa-tb="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $names[ $key ] ) . '</button></li>';
			}
		}
		$float = 'float' === $mode;
		return '<div class="hxa-tb' . ( $float ? ' hxa-tb--float hxa-tb--' . esc_attr( $side ) : '' ) . '" data-hxa-tb-root>'
			. ( $float ? '<button type="button" class="hxa-tb__open" aria-expanded="false" aria-label="' . esc_attr__( 'Accessibility options', 'hexaaddons' ) . '"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="4.5" r="1.8"/><path d="M5 8.5l7 1.5 7-1.5M12 10v5m0 0l-3 5m3-5l3 5"/></svg></button>' : '' )
			. '<div class="hxa-tb__panel"' . ( $float ? ' hidden' : '' ) . '><ul role="list">' . $list . '<li><button type="button" class="hxa-tb__opt hxa-tb__reset" data-hxa-tb-reset>' . esc_html__( 'Reset', 'hexaaddons' ) . '</button></li></ul></div></div>';
	}

	public function render( array $data, string $class ): string {
		return '<div class="' . esc_attr( $this->classes( 'hxa-tb-wrap' ) ) . '">' . self::panel( Module::features( (string) ( $data['features'] ?? '' ) ), 'inline' ) . '</div>';
	}
}
