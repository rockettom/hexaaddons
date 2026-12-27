<?php
namespace HexaAddOns\Modules\Labels;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;
use HexaAddOns\Modules;
use HexaAddOns\Modules\Omnibus\History;

/** Which labels a product has. */
final class Labels {

	public const META = '_hxa_label';

	/** Colour of labels typed in a product. */
	private const COLOR = '#1f2937';

	/** @var array<string,array<int,array{text:string,color:string,when:string}>> */
	private static array $memo = array();

	/** @var array<string,int[]> */
	private static array $terms = array();

	/** @return array<int,array{text:string,color:string,when:string}> */
	public static function of( \WC_Product $product ): array {
		$key = $product->get_id() . '|' . determine_locale();
		if ( ! isset( self::$memo[ $key ] ) ) {
			self::$memo[ $key ] = self::find( $product );
		}
		return self::$memo[ $key ];
	}

	public static function reset(): void {
		self::$memo  = array();
		self::$terms = array();
	}

	/** @return array<int,array{text:string,color:string,when:string}> */
	private static function find( \WC_Product $product ): array {
		if ( ! $product->is_in_stock() ) {
			return array();
		}
		$set = Options::get( 'labels' );
		$out = array();
		$own = trim( (string) $product->get_meta( self::META ) );
		if ( '' !== $own ) {
			$out[] = array( 'text' => $own, 'color' => self::COLOR, 'when' => 'own' );
		}
		foreach ( (array) $set['rules'] as $rule ) {
			if ( count( $out ) >= (int) $set['max'] ) {
				break;
			}
			$text = (string) ( $rule['text'] ?? '' );
			if ( '' === $text || ! self::fits( $product, (string) $rule['when'], trim( (string) $rule['value'] ) ) ) {
				continue;
			}
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WPML (Polylang supports it too).
			$text = self::fill( (string) apply_filters( 'wpml_translate_single_string', $text, 'HexaAddOns', 'labels_' . md5( $text ) ), $product );
			if ( '' !== $text ) {
				$out[] = array( 'text' => $text, 'color' => (string) $rule['color'], 'when' => (string) $rule['when'] );
			}
		}
		return $out;
	}

	private static function fits( \WC_Product $product, string $when, string $value ): bool {
		$number = (float) str_replace( ',', '.', $value );
		switch ( $when ) {
			case 'new':
				$made = $product->get_date_created();
				return $made && $made->getTimestamp() > time() - max( 1, $number ) * DAY_IN_SECONDS;
			case 'sale':
				return $product->is_on_sale();
			case 'low':
				$left = self::left( $product );
				return null !== $left && $left > 0 && $left <= max( 1, $number );
			case 'best':
				return $product->get_total_sales() >= max( 1, $number );
			case 'star':
				return $product->is_featured();
			case 'back':
				return $product->is_on_backorder();
			case 'cat':
			case 'tag':
				$tax = 'cat' === $when ? 'product_cat' : 'product_tag';
				return (bool) array_intersect( self::terms( $value, $tax ), wc_get_product_term_ids( $product->get_parent_id() ?: $product->get_id(), $tax ) );
		}
		return false;
	}

	/** Terms named in a rule with everything below them. @return int[] */
	private static function terms( string $slugs, string $tax ): array {
		$key = $tax . '|' . $slugs;
		if ( ! isset( self::$terms[ $key ] ) ) {
			$ids = array();
			foreach ( array_filter( array_map( 'sanitize_title', explode( ',', $slugs ) ) ) as $slug ) {
				$term = get_term_by( 'slug', $slug, $tax );
				if ( $term instanceof \WP_Term ) {
					$below = is_taxonomy_hierarchical( $tax ) ? get_term_children( $term->term_id, $tax ) : array();
					$ids   = array_merge( $ids, array( $term->term_id ), is_array( $below ) ? array_map( 'intval', $below ) : array() );
				}
			}
			self::$terms[ $key ] = $ids;
		}
		return self::$terms[ $key ];
	}

	private static function left( \WC_Product $product ): ?float {
		return $product->managing_stock() ? (float) $product->get_stock_quantity() : null;
	}

	/** A label whose number is not known is not shown. */
	private static function fill( string $text, \WC_Product $product ): string {
		if ( str_contains( $text, '{left}' ) ) {
			$left = self::left( $product );
			if ( null === $left || $left <= 0 ) {
				return '';
			}
			$text = str_replace( '{left}', wc_format_localized_decimal( (string) $left ), $text );
		}
		if ( str_contains( $text, '{percent}' ) ) {
			[ $low, $high ] = self::percent( $product );
			if ( $high < 1 ) {
				return '';
			}
			$text = str_replace( '{percent}', (string) $high, $text );
			/* translators: %s: label with the biggest reduction, e.g. -30% */
			$text = $low !== $high ? sprintf( __( 'up to %s', 'hexaaddons' ), $text ) : $text;
		}
		return trim( $text );
	}

	/** @return array{0:int,1:int} The smallest and the biggest reduction among the variants, rounded down. */
	public static function percent( \WC_Product $product ): array {
		$all = array();
		foreach ( $product->is_type( 'variable' ) ? array_slice( $product->get_children(), 0, 100 ) : array( $product ) as $one ) {
			$one = $one instanceof \WC_Product ? $one : wc_get_product( $one );
			if ( ! $one || ! $one->is_purchasable() || ( $one->is_type( 'variation' ) && 'publish' !== $one->get_status() ) ) {
				continue;
			}
			$price = (float) $one->get_price();
			$from  = $one->is_on_sale() ? self::before( $one ) : 0.0;
			$all[] = $from > $price ? (int) floor( round( ( $from - $price ) / $from * 100, 4 ) ) : 0;
		}
		return $all ? array( min( $all ), max( $all ) ) : array( 0, 0 );
	}

	/** The price a reduction is counted from: the lowest one of the 30 days before it, when it is shown and known. */
	private static function before( \WC_Product $product ): float {
		$low = Modules::enabled( 'omnibus' ) && ! empty( Options::stored( 'omnibus' )['enabled'] ) ? History::lowest( $product ) : null;
		return null !== $low ? $low : (float) $product->get_regular_price();
	}
}
