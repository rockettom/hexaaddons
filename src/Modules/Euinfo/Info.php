<?php
namespace HexaAddOns\Modules\Euinfo;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** What is known about a product. Own details of a product are in one meta: maker, model, warnings, file, label, years. */
final class Info {

	public const META = '_hxa_euinfo';
	public const NONE = 'none'; // The product shows no producer.

	/** @return array{maker:string,model:string,warnings:string,file:string,label:int,years:int} */
	public static function own( int $id ): array {
		$own = get_post_meta( $id, self::META, true );
		return ( is_array( $own ) ? $own : array() ) + array( 'maker' => '', 'model' => '', 'warnings' => '', 'file' => '', 'label' => 0, 'years' => 0 );
	}

	/** @return array<string,mixed>|null */
	public static function maker( int $id ): ?array {
		$all    = array_column( (array) Options::get( 'euinfo' )['makers'], null, 'id' );
		$choice = self::own( $id )['maker'];
		if ( self::NONE === $choice ) {
			return null;
		}
		if ( isset( $all[ $choice ] ) ) {
			return $all[ $choice ];
		}
		$brands = taxonomy_exists( 'product_brand' ) ? get_the_terms( $id, 'product_brand' ) : false;
		foreach ( is_array( $brands ) ? $brands : array() as $brand ) {
			foreach ( $all as $maker ) {
				if ( mb_strtolower( trim( $maker['name'] ) ) === mb_strtolower( html_entity_decode( $brand->name, ENT_QUOTES, 'UTF-8' ) ) ) {
					return $maker;
				}
			}
		}
		return $all[ (string) Options::get( 'euinfo' )['rest'] ] ?? null;
	}

	/** The product, not its variation, holds the details. */
	private static function id( \WC_Product $p ): int {
		return $p->get_parent_id() ?: $p->get_id();
	}

	public static function safety_html( \WC_Product $p ): string {
		$own   = self::own( self::id( $p ) );
		$maker = self::maker( self::id( $p ) );
		$rows  = array();
		if ( $maker ) {
			$rows[ __( 'Producer', 'hexaaddons' ) ] = esc_html( $maker['name'] ) . ( '' !== $maker['address'] ? '<br>' . nl2br( esc_html( $maker['address'] ) ) : '' ) . ( '' !== $maker['contact'] ? '<br>' . self::contact( $maker['contact'] ) : '' );
			if ( '' !== $maker['person'] ) {
				$rows[ __( 'Responsible person in the EU', 'hexaaddons' ) ] = nl2br( esc_html( $maker['person'] ) );
			}
		}
		if ( '' !== $own['model'] ) {
			$rows[ __( 'Product identifier', 'hexaaddons' ) ] = esc_html( $own['model'] );
		} elseif ( $rows && '' !== $p->get_sku() ) {
			$rows[ __( 'Product identifier', 'hexaaddons' ) ] = esc_html( $p->get_sku() );
		}
		if ( '' !== $own['warnings'] ) {
			$rows[ __( 'Warnings and safety information', 'hexaaddons' ) ] = nl2br( esc_html( $own['warnings'] ) );
		}
		if ( '' !== $own['file'] ) {
			$rows[ __( 'Documents', 'hexaaddons' ) ] = '<a href="' . esc_url( $own['file'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Safety information (file)', 'hexaaddons' ) . '</a>';
		}
		$html = '';
		foreach ( $rows as $name => $value ) {
			$html .= '<dt>' . esc_html( $name ) . '</dt><dd>' . $value . '</dd>';
		}
		return '' === $html ? '' : '<dl class="hxa-eu__list">' . $html . '</dl>';
	}

	private static function contact( string $text ): string {
		if ( is_email( $text ) ) {
			return '<a href="mailto:' . esc_attr( $text ) . '">' . esc_html( $text ) . '</a>';
		}
		if ( 1 === preg_match( '~^(https?://)?[\w-]+(\.[\w-]+)+(/\S*)?$~u', $text, $m ) ) {
			return '<a href="' . esc_url( empty( $m[1] ) ? 'https://' . $text : $text ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $text ) . '</a>';
		}
		return esc_html( $text );
	}

	/** An official picture: never cropped or recoloured. A click opens it in full size. */
	private static function picture( int $id, string $alt, string $class ): string {
		$url = (string) wp_get_attachment_url( $id );
		if ( '' === $url || ! str_starts_with( (string) get_post_mime_type( $id ), 'image/' ) ) {
			return '';
		}
		$own = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . wp_get_attachment_image( $id, 'large', false, array( 'alt' => '' !== $own ? $own : $alt ) ) . '</a>';
	}

	public static function notice_html(): string {
		$set = Options::get( 'euinfo' );
		$img = self::picture( absint( $set['notice'] ), __( 'EU notice about the legal guarantee of conformity. Opens in full size.', 'hexaaddons' ), 'hxa-eu__notice' );
		if ( '' === $img || 'full' === $set['look'] ) {
			return $img;
		}
		return '<details class="hxa-eu__more"><summary>' . esc_html( $set['text'] ) . '</summary>' . $img . '</details>';
	}

	public static function label_html( \WC_Product $p, bool $named = false ): string {
		$own = self::own( self::id( $p ) );
		$alt = $own['years'] > 0
			/* translators: 1: number of years, 2: name of the product */
			? sprintf( _n( 'Producer\'s durability guarantee: %1$d year. %2$s. Opens in full size.', 'Producer\'s durability guarantee: %1$d years. %2$s. Opens in full size.', $own['years'], 'hexaaddons' ), $own['years'], $p->get_name() )
			/* translators: %s: name of the product */
			: sprintf( __( 'Producer\'s durability guarantee. %s. Opens in full size.', 'hexaaddons' ), $p->get_name() );
		$img = self::picture( (int) $own['label'], $alt, 'hxa-eu__label' );
		return '' !== $img && $named ? '<div class="hxa-eu__item"><span>' . esc_html( $p->get_name() ) . '</span>' . $img . '</div>' : $img;
	}
}
