<?php
namespace HexaAddOns\Modules\Headline;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Animated headline (hxa/headline). The whole text is in the page: without JavaScript, for screen readers and
 * for search engines it is an ordinary heading.
 */
final class Headline_Widget extends Widget_Base {

	private const MAX_WORDS = 12;
	private const EFFECTS   = array( 'type', 'slide', 'fade', 'flip', 'zoom', 'blur' );

	/** Highlight shapes: view box 100 x 40 stretched over the word; strokes keep their width. */
	private const SHAPES = array(
		'underline' => 'M1 37 Q50 33 99 36',
		'double'    => 'M2 34 Q50 30 98 33 M8 39 Q52 36 92 38',
		'wave'      => 'M1 36 q6 -5 12 0 t12 0 t12 0 t12 0 t12 0 t12 0 t12 0 t13 0',
		'circle'    => 'M58 3 C22 0 2 9 2 21 C2 33 26 39 53 38 C80 37 98 31 98 19 C98 7 74 1 40 5',
		'box'       => 'M2 3 L98 2 L99 38 L1 38 L2 1',
		'strike'    => 'M1 22 Q50 18 99 21',
		'cross'     => 'M3 5 Q50 18 97 36 M97 4 Q50 20 3 37',
		'marker'    => '',
	);

	public function id(): string {
		return 'hxa/headline';
	}

	public function title(): string {
		return __( 'Animated headline', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-headline';
	}

	public function assets(): array {
		return array( 'css' => 'headline.css', 'js' => 'headline.js' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/headline/',
			'url' => HEXAADDONS_URL . 'assets/headline/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		$rotate = array( 'mode' => 'rotate' );
		$mark   = array( 'mode' => 'highlight' );
		return array(
			'mode'   => array(
				'type'    => 'select',
				'label'   => __( 'Kind', 'hexaaddons' ),
				'default' => 'rotate',
				'options' => array(
					'rotate'    => __( 'Changing words', 'hexaaddons' ),
					'highlight' => __( 'Highlighted word', 'hexaaddons' ),
				),
			),
			'before' => array( 'type' => 'text', 'label' => __( 'Text before', 'hexaaddons' ), 'default' => __( 'We create', 'hexaaddons' ), 'translatable' => true ),
			'words'  => array( 'type' => 'textarea', 'label' => __( 'Changing words (one per line, up to 12)', 'hexaaddons' ), 'default' => __( "websites\nshops\nbrands", 'hexaaddons' ), 'translatable' => true, 'show_if' => $rotate ),
			'marked' => array( 'type' => 'text', 'label' => __( 'Highlighted text', 'hexaaddons' ), 'default' => __( 'better websites', 'hexaaddons' ), 'translatable' => true, 'show_if' => $mark ),
			'after'  => array( 'type' => 'text', 'label' => __( 'Text after', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
			'effect' => array(
				'type'    => 'select',
				'label'   => __( 'Effect', 'hexaaddons' ),
				'default' => 'type',
				'options' => array(
					'type'  => __( 'Typing', 'hexaaddons' ),
					'slide' => __( 'Sliding up', 'hexaaddons' ),
					'fade'  => __( 'Fading', 'hexaaddons' ),
					'flip'  => __( 'Flipping', 'hexaaddons' ),
					'zoom'  => __( 'Zooming', 'hexaaddons' ),
					'blur'  => __( 'Blurring', 'hexaaddons' ),
				),
				'show_if' => $rotate,
			),
			'pause'  => array(
				'type'    => 'select',
				'label'   => __( 'Each word stays for', 'hexaaddons' ),
				'default' => '2',
				'options' => array( '1' => '1 s', '1.5' => '1.5 s', '2' => '2 s', '3' => '3 s', '4' => '4 s', '6' => '6 s' ),
				'show_if' => $rotate,
			),
			'repeat' => array(
				'type'    => 'select',
				'label'   => __( 'Repeat', 'hexaaddons' ),
				'default' => 'loop',
				'options' => array(
					'loop' => __( 'Without end', 'hexaaddons' ),
					'once' => __( 'Once, then keep the last word', 'hexaaddons' ),
				),
				'show_if' => $rotate,
			),
			'shape'  => array(
				'type'    => 'select',
				'label'   => __( 'Highlight', 'hexaaddons' ),
				'default' => 'underline',
				'options' => array(
					'underline' => __( 'Underline', 'hexaaddons' ),
					'double'    => __( 'Double underline', 'hexaaddons' ),
					'wave'      => __( 'Wavy line', 'hexaaddons' ),
					'circle'    => __( 'Circle', 'hexaaddons' ),
					'box'       => __( 'Frame', 'hexaaddons' ),
					'marker'    => __( 'Marker', 'hexaaddons' ),
					'strike'    => __( 'Strikethrough', 'hexaaddons' ),
					'cross'     => __( 'Crossed out', 'hexaaddons' ),
				),
				'show_if' => $mark,
			),
			'color'  => array(
				'type'    => 'select',
				'label'   => __( 'Colour of the animated part', 'hexaaddons' ),
				'default' => 'primary',
				'options' => array(
					'primary'   => __( 'Primary colour', 'hexaaddons' ),
					'secondary' => __( 'Secondary colour', 'hexaaddons' ),
					'text'      => __( 'Text colour', 'hexaaddons' ),
				),
			),
			'tag'    => array(
				'type'    => 'select',
				'label'   => __( 'HTML tag', 'hexaaddons' ),
				'default' => 'h2',
				'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Paragraph', 'hexaaddons' ) ),
			),
			'align'  => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexaaddons' ),
				'default' => 'left',
				'options' => array( 'left' => __( 'Left', 'hexaaddons' ), 'center' => __( 'Center', 'hexaaddons' ), 'right' => __( 'Right', 'hexaaddons' ) ),
			),
		);
	}

	/** @return string[] */
	private static function words( string $text ): array {
		$lines = array_map( 'trim', preg_split( '/\R/u', $text ) ?: array() );
		return array_slice( array_values( array_filter( $lines, static fn( string $l ): bool => '' !== $l ) ), 0, self::MAX_WORDS );
	}

	private static function pick( array $data, string $key, array $allowed ): string {
		$value = (string) ( $data[ $key ] ?? '' );
		return in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}

	public function render( array $data, string $class ): string {
		$rotate = 'highlight' !== ( $data['mode'] ?? 'rotate' );
		$before = trim( (string) ( $data['before'] ?? '' ) );
		$after  = trim( (string) ( $data['after'] ?? '' ) );
		$words  = $rotate ? self::words( (string) ( $data['words'] ?? '' ) ) : array_filter( array( trim( (string) ( $data['marked'] ?? '' ) ) ), static fn( string $w ): bool => '' !== $w );
		if ( ! $words && '' === $before . $after ) {
			return '';
		}
		$tag   = self::pick( $data, 'tag', array( 'h2', 'h1', 'h3', 'h4', 'p' ) );
		$box   = $this->classes( 'hxa-hl', 'hxa-hl--' . self::pick( $data, 'color', array( 'primary', 'secondary', 'text' ) ), 'hxa-hl--a-' . self::pick( $data, 'align', array( 'left', 'center', 'right' ) ), $class );
		$first = '' !== $before ? '<span class="hxa-hl__text">' . esc_html( $before ) . '</span> ' : '';
		$last  = '' !== $after ? ' <span class="hxa-hl__text">' . esc_html( $after ) . '</span>' : '';

		if ( ! $words ) {
			return '<' . $tag . ' class="' . esc_attr( $box ) . '">' . trim( $first . $last ) . '</' . $tag . '>';
		}
		if ( ! $rotate ) {
			$shape = self::pick( $data, 'shape', array_keys( self::SHAPES ) );
			$svg   = '' !== self::SHAPES[ $shape ] ? '<svg viewBox="0 0 100 40" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . self::SHAPES[ $shape ] . '"/></svg>' : '';
			return '<' . $tag . ' class="' . esc_attr( $box ) . '" data-hxa-hl="mark">' . $first . '<span class="hxa-hl__mark hxa-hl__mark--' . $shape . '"><span class="hxa-hl__marked">' . esc_html( $words[0] ) . '</span>' . $svg . '</span>' . $last . '</' . $tag . '>';
		}

		$effect = self::pick( $data, 'effect', self::EFFECTS );
		$pause  = self::pick( $data, 'pause', array( '2', '1', '1.5', '3', '4', '6' ) );
		$items  = '';
		foreach ( $words as $i => $word ) {
			$items .= '<span class="hxa-hl__word' . ( 0 === $i ? ' is-on' : '' ) . '">' . esc_html( $word ) . '</span>';
		}
		// One sentence for screen readers instead of words that keep changing.
		return '<' . $tag . ' class="' . esc_attr( $box ) . '" data-hxa-hl="' . $effect . '" data-pause="' . $pause . '"' . ( 'once' === ( $data['repeat'] ?? 'loop' ) ? ' data-once' : '' ) . '>'
			. '<span class="hxa-hl__sr">' . esc_html( trim( $before . ' ' . implode( ', ', $words ) . ' ' . $after ) ) . '</span>'
			. '<span aria-hidden="true">' . $first . '<span class="hxa-hl__words">' . $items . '</span>' . $last . '</span></' . $tag . '>';
	}
}
