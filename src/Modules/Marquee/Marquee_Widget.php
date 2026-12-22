<?php
namespace HexaAddOns\Modules\Marquee;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Moving strip (hxa/marquee). The list is printed once; marquee.js adds hidden copies, as many as the width needs.
 * Without the script the strip is an ordinary list that can be scrolled sideways.
 */
final class Marquee_Widget extends Widget_Base {

	public function id(): string {
		return 'hxa/marquee';
	}

	public function title(): string {
		return __( 'Moving strip', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-marquee';
	}

	public function assets(): array {
		return array( 'css' => 'marquee.css', 'js' => 'marquee.js' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/marquee/',
			'url' => HEXAADDONS_URL . 'assets/marquee/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		return array(
			'items'  => array(
				'type'        => 'repeater',
				'label'       => __( 'Items', 'hexaaddons' ),
				'max_items'   => 50,
				'item_fields' => array(
					'image' => array( 'type' => 'image', 'label' => __( 'Logo or picture (optional)', 'hexaaddons' ), 'default' => '' ),
					'text'  => array( 'type' => 'text', 'label' => __( 'Text (optional)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'link'  => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexaaddons' ), 'default' => '' ),
				),
				'default'     => array(
					array( 'image' => '', 'text' => __( 'Free delivery', 'hexaaddons' ), 'link' => '' ),
					array( 'image' => '', 'text' => __( 'New collection', 'hexaaddons' ), 'link' => '' ),
					array( 'image' => '', 'text' => __( 'Handmade in Poland', 'hexaaddons' ), 'link' => '' ),
				),
			),
			'speed'  => array( 'type' => 'select', 'label' => __( 'Speed', 'hexaaddons' ), 'default' => '60', 'options' => array( '25' => __( 'Very slow', 'hexaaddons' ), '40' => __( 'Slow', 'hexaaddons' ), '60' => __( 'Medium', 'hexaaddons' ), '100' => __( 'Fast', 'hexaaddons' ), '180' => __( 'Very fast', 'hexaaddons' ) ) ),
			'dir'    => array( 'type' => 'select', 'label' => __( 'Direction', 'hexaaddons' ), 'default' => 'left', 'options' => array( 'left' => __( 'To the left', 'hexaaddons' ), 'right' => __( 'To the right', 'hexaaddons' ) ) ),
			'hover'  => array( 'type' => 'checkbox', 'label' => __( 'Stop under the pointer', 'hexaaddons' ), 'default' => true ),
			'height' => array( 'type' => 'select', 'label' => __( 'Height of pictures', 'hexaaddons' ), 'default' => '48', 'options' => array( '24' => '24 px', '32' => '32 px', '48' => '48 px', '64' => '64 px', '96' => '96 px', '140' => '140 px', '220' => '220 px' ) ),
			'gray'   => array( 'type' => 'checkbox', 'label' => __( 'Grey logos, in colour under the pointer', 'hexaaddons' ), 'default' => false ),
			'size'   => array( 'type' => 'select', 'label' => __( 'Size of texts', 'hexaaddons' ), 'default' => 'm', 'options' => array( 's' => __( 'Small', 'hexaaddons' ), 'm' => __( 'Medium', 'hexaaddons' ), 'l' => __( 'Large', 'hexaaddons' ), 'xl' => __( 'Very large', 'hexaaddons' ) ) ),
			'stroke' => array( 'type' => 'checkbox', 'label' => __( 'Texts as an outline only', 'hexaaddons' ), 'default' => false ),
			'sep'    => array( 'type' => 'select', 'label' => __( 'Between the items', 'hexaaddons' ), 'default' => 'none', 'options' => array( 'none' => __( 'Nothing', 'hexaaddons' ), 'dot' => __( 'Dot', 'hexaaddons' ), 'star' => __( 'Star', 'hexaaddons' ), 'slash' => __( 'Slash', 'hexaaddons' ), 'line' => __( 'Line', 'hexaaddons' ) ) ),
			'gap'    => array( 'type' => 'select', 'label' => __( 'Space between items', 'hexaaddons' ), 'default' => '48', 'options' => array( '16' => '16 px', '32' => '32 px', '48' => '48 px', '72' => '72 px', '100' => '100 px' ) ),
			'fade'   => array( 'type' => 'checkbox', 'label' => __( 'Fade out at the edges', 'hexaaddons' ), 'default' => true ),
		);
	}

	private static function pick( array $data, string $key, array $allowed ): string {
		$value = (string) ( $data[ $key ] ?? '' );
		return in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}

	public function render( array $data, string $class ): string {
		$sep   = self::pick( $data, 'sep', array( 'none', 'dot', 'star', 'slash', 'line' ) );
		$items = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			$text  = trim( (string) ( $item['text'] ?? '' ) );
			$image = absint( $item['image'] ?? 0 );
			$link  = (string) ( $item['link'] ?? '' );
			$inner = $image > 0 ? wp_get_attachment_image( $image, 'medium_large', false, array( 'class' => 'hxa-mq__img', 'loading' => 'lazy' ) + ( '' !== $text ? array( 'alt' => '' ) : array() ) ) : '';
			$inner .= '' !== $text ? '<span class="hxa-mq__text">' . esc_html( $text ) . '</span>' : '';
			if ( '' === $inner ) {
				continue;
			}
			$items .= '<li class="hxa-mq__item">' . ( '' !== $link ? '<a href="' . esc_url( $link ) . '">' . $inner . '</a>' : $inner ) . '</li>';
		}
		if ( '' === $items ) {
			return str_contains( $class, 'hxb-preview' ) ? '<div class="' . esc_attr( $class ) . '"><p>' . esc_html__( 'Add the first logo or text.', 'hexaaddons' ) . '</p></div>' : '';
		}
		$box = $this->classes( 'hxa-mq', 'hxa-mq--t-' . self::pick( $data, 'size', array( 'm', 's', 'l', 'xl' ) ), 'none' !== $sep ? 'hxa-mq--sep hxa-mq--' . $sep : '', ! empty( $data['gray'] ) ? 'hxa-mq--gray' : '', ! empty( $data['stroke'] ) ? 'hxa-mq--stroke' : '', ! empty( $data['fade'] ) ? 'hxa-mq--fade' : '', ! empty( $data['hover'] ) ? 'hxa-mq--hover' : '', $class );
		return '<div class="' . esc_attr( $box ) . '" style="--hxa-mq-gap:' . self::pick( $data, 'gap', array( '48', '16', '32', '72', '100' ) ) . 'px;--hxa-mq-h:' . self::pick( $data, 'height', array( '48', '24', '32', '64', '96', '140', '220' ) ) . 'px" data-hxa-mq data-speed="' . self::pick( $data, 'speed', array( '60', '25', '40', '100', '180' ) ) . '" data-dir="' . self::pick( $data, 'dir', array( 'left', 'right' ) ) . '" data-l-pause="' . esc_attr__( 'Stop the motion', 'hexaaddons' ) . '" data-l-play="' . esc_attr__( 'Start the motion', 'hexaaddons' ) . '">'
			. '<div class="hxa-mq__view"><ul class="hxa-mq__list" role="list">' . $items . '</ul></div></div>';
	}
}
