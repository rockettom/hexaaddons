<?php
namespace HexaAddOns\Modules\Pricelist;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Price list and restaurant menu (hxa/price-list): sections of items with a price. */
final class Price_List extends Widget_Base {

	public function id(): string {
		return 'hxa/price-list';
	}

	public function title(): string {
		return __( 'Price list / menu', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-pricelist';
	}

	public function assets(): array {
		return array( 'css' => 'pricelist.css' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/pricelist/',
			'url' => HEXAADDONS_URL . 'assets/pricelist/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		$item = static fn( string $kind, string $name, string $price = '', string $text = '', string $labels = '' ): array => array( 'kind' => $kind, 'name' => $name, 'price' => $price, 'old' => '', 'text' => $text, 'labels' => $labels, 'image' => '', 'link' => '' );
		$cols = array( '1' => '1', '2' => '2', '3' => '3' );
		return array(
			'items'   => array(
				'type'        => 'repeater',
				'label'       => __( 'Items', 'hexaaddons' ),
				'max_items'   => 50,
				'item_fields' => array(
					'kind'   => array( 'type' => 'select', 'label' => __( 'Kind', 'hexaaddons' ), 'default' => 'item', 'options' => array( 'item' => __( 'Item with a price', 'hexaaddons' ), 'section' => __( 'Section heading (name and description only)', 'hexaaddons' ) ) ),
					'name'   => array( 'type' => 'text', 'label' => __( 'Name', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'price'  => array( 'type' => 'text', 'label' => __( 'Price', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'old'    => array( 'type' => 'text', 'label' => __( 'Previous price (crossed out)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'text'   => array( 'type' => 'textarea', 'label' => __( 'Description', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'labels' => array( 'type' => 'text', 'label' => __( 'Labels, separated by commas (e.g. vegan, spicy)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'image'  => array( 'type' => 'image', 'label' => __( 'Picture', 'hexaaddons' ), 'default' => '' ),
					'link'   => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexaaddons' ), 'default' => '' ),
				),
				'default'     => array(
					$item( 'section', __( 'Starters', 'hexaaddons' ) ),
					$item( 'item', __( 'Tomato soup', 'hexaaddons' ), __( '$6', 'hexaaddons' ), __( 'With basil and croutons', 'hexaaddons' ), __( 'vegan', 'hexaaddons' ) ),
					$item( 'item', __( 'Beef tartare', 'hexaaddons' ), __( '$14', 'hexaaddons' ), __( 'With pickles and rye bread', 'hexaaddons' ) ),
				),
			),
			'layout'  => array(
				'type'    => 'select',
				'label'   => __( 'Layout', 'hexaaddons' ),
				'default' => 'dots',
				'options' => array(
					'dots'  => __( 'Lines with dots to the price', 'hexaaddons' ),
					'rows'  => __( 'Rows with a separating line', 'hexaaddons' ),
					'cards' => __( 'Cards with a picture on top', 'hexaaddons' ),
				),
			),
			'columns' => array( 'type' => 'select', 'label' => __( 'Columns', 'hexaaddons' ), 'default' => '1', 'options' => $cols ),
			'tag'     => array( 'type' => 'select', 'label' => __( 'Tag of section headings', 'hexaaddons' ), 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4' ) ),
			'shape'   => array( 'type' => 'select', 'label' => __( 'Pictures', 'hexaaddons' ), 'default' => 'rounded', 'options' => array( 'rounded' => __( 'Rounded corners', 'hexaaddons' ), 'circle' => __( 'Circle (not in cards)', 'hexaaddons' ), 'square' => __( 'Square corners', 'hexaaddons' ) ) ),
			'color'   => array( 'type' => 'select', 'label' => __( 'Colour of prices', 'hexaaddons' ), 'default' => 'primary', 'options' => array( 'primary' => __( 'Primary colour', 'hexaaddons' ), 'secondary' => __( 'Secondary colour', 'hexaaddons' ), 'text' => __( 'Text colour', 'hexaaddons' ) ) ),
			'note'    => array( 'type' => 'textarea', 'label' => __( 'Note below the list (e.g. about allergens)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
		);
	}

	public function render( array $data, string $class ): string {
		$layout = in_array( $data['layout'] ?? '', array( 'dots', 'rows', 'cards' ), true ) ? (string) $data['layout'] : 'dots';
		$shape  = in_array( $data['shape'] ?? '', array( 'rounded', 'circle', 'square' ), true ) ? (string) $data['shape'] : 'rounded';
		$color  = in_array( $data['color'] ?? '', array( 'primary', 'secondary', 'text' ), true ) ? (string) $data['color'] : 'primary';
		$tag    = in_array( $data['tag'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? (string) $data['tag'] : 'h3';
		$cols   = min( 3, max( 1, (int) ( $data['columns'] ?? 1 ) ) );
		$html   = '';
		$open   = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			$item = (array) $item;
			$name = trim( (string) ( $item['name'] ?? '' ) );
			if ( 'section' === ( $item['kind'] ?? 'item' ) ) {
				$text  = trim( (string) ( $item['text'] ?? '' ) );
				$html .= self::items( $open );
				$open  = '';
				$html .= ( '' !== $name ? '<' . $tag . ' class="hxa-prices__section">' . esc_html( $name ) . '</' . $tag . '>' : '' )
					. ( '' !== $text ? '<p class="hxa-prices__intro">' . nl2br( esc_html( $text ) ) . '</p>' : '' );
			} elseif ( '' !== $name ) {
				$open .= self::item( $item, $name, $layout );
			}
		}
		$html .= self::items( $open );
		$note  = trim( (string) ( $data['note'] ?? '' ) );
		$html .= '' !== $note ? '<p class="hxa-prices__note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		if ( '' === $html ) {
			return '';
		}
		return '<div class="' . esc_attr( $this->classes( 'hxa-prices', 'hxa-prices--' . $layout, 'hxa-prices--' . $shape, 'hxa-prices--c-' . $color, $class ) ) . '" style="--hxa-cols:' . $cols . '">' . $html . '</div>';
	}

	private static function items( string $items ): string {
		return '' !== $items ? '<ul class="hxa-prices__list" role="list">' . $items . '</ul>' : '';
	}

	/** @param array<string,mixed> $item */
	private static function item( array $item, string $name, string $layout ): string {
		$link  = (string) ( $item['link'] ?? '' );
		$text  = trim( (string) ( $item['text'] ?? '' ) );
		$price = trim( (string) ( $item['price'] ?? '' ) );
		$old   = trim( (string) ( $item['old'] ?? '' ) );
		$id    = absint( $item['image'] ?? 0 );
		$image = $id ? wp_get_attachment_image( $id, 'cards' === $layout ? 'medium_large' : 'thumbnail', false, array( 'class' => 'hxa-prices__img', 'loading' => 'lazy' ) ) : '';

		$labels = '';
		foreach ( array_slice( array_filter( array_map( 'trim', explode( ',', (string) ( $item['labels'] ?? '' ) ) ), static fn( string $l ): bool => '' !== $l ), 0, 8 ) as $label ) {
			$labels .= ' <span class="hxa-prices__label">' . esc_html( $label ) . '</span>';
		}
		$cost = '';
		if ( '' !== $price ) {
			$cost = '<span class="hxa-prices__price">'
				. ( '' !== $old ? '<del><span class="hxa-prices__sr">' . esc_html__( 'Previous price:', 'hexaaddons' ) . ' </span>' . esc_html( $old ) . '</del> ' : '' )
				. '<span>' . esc_html( $price ) . '</span></span>';
		}
		$title = '<span class="hxa-prices__name">' . ( '' !== $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ) ) . $labels . '</span>';
		return '<li class="hxa-prices__item">' . $image . '<div class="hxa-prices__body"><div class="hxa-prices__line">' . $title . ( '' !== $cost ? '<span class="hxa-prices__dots" aria-hidden="true"></span>' . $cost : '' ) . '</div>'
			. ( '' !== $text ? '<p class="hxa-prices__text">' . nl2br( esc_html( $text ) ) . '</p>' : '' ) . '</div></li>';
	}
}
