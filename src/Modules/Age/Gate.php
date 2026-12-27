<?php
namespace HexaAddOns\Modules\Age;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/**
 * The window with the question. The server decides on which pages it is printed, a short script in the browser whether this
 * visitor has answered already, so cached pages stay right. Search engines read the page as usual.
 */
final class Gate {

	public const META = '_hxa_age'; // Of a product: ask here.

	private static bool $done = false;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_body_open', array( self::class, 'show' ), 0 );
		add_action( 'wp_footer', array( self::class, 'show' ), 0 ); // Themes without wp_body_open.
		add_action( 'woocommerce_product_options_general_product_data', array( self::class, 'field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
	}

	/** @return int[] */
	private static function ids(): array {
		return array_values( array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', (string) Options::get( 'age' )['pages'] ) ?: array() ) ) );
	}

	/** @return string[] */
	private static function slugs(): array {
		return array_values( array_filter( array_map( 'sanitize_title', preg_split( '/[\s,;]+/', (string) Options::get( 'age' )['cats'] ) ?: array() ) ) );
	}

	/** Is this category, or one above it, on the list? */
	private static function term( \WP_Term $term ): bool {
		$slugs = self::slugs();
		if ( ! $slugs || ! in_array( $term->taxonomy, array( 'category', 'product_cat' ), true ) ) {
			return false;
		}
		foreach ( array_merge( array( $term->term_id ), get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
			$one = get_term( (int) $id, $term->taxonomy );
			if ( $one instanceof \WP_Term && in_array( $one->slug, $slugs, true ) ) {
				return true;
			}
		}
		return false;
	}

	public static function covers( int $id ): bool {
		if ( in_array( $id, self::ids(), true ) || get_post_meta( $id, self::META, true ) ) {
			return true;
		}
		foreach ( array( 'category', 'product_cat' ) as $tax ) {
			$terms = taxonomy_exists( $tax ) ? get_the_terms( $id, $tax ) : array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				if ( self::term( $term ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Is the question asked on the page being viewed? */
	public static function here(): bool {
		$id = (int) get_queried_object_id();
		// Everybody may read what happens with their data.
		if ( ( is_page() && $id === (int) get_option( 'wp_page_for_privacy_policy' ) ) || is_preview() || is_customize_preview() ) {
			$is = false;
		} elseif ( 'site' === Options::get( 'age' )['where'] ) {
			$is = true;
		} else {
			$what = get_queried_object();
			$shop = function_exists( 'is_shop' ) && is_shop() ? (int) wc_get_page_id( 'shop' ) : 0;
			$is   = is_singular() ? self::covers( $id ) : ( $what instanceof \WP_Term ? self::term( $what ) : in_array( $shop ? $shop : $id, self::ids(), true ) && ( $shop || is_home() ) );
		}
		/** Whether the question about age is asked on this page. */
		return (bool) apply_filters( 'hexa_addons_ask_age', $is );
	}

	public static function enqueue(): void {
		if ( self::here() ) {
			wp_enqueue_style( 'hxa-age', HEXAADDONS_URL . 'assets/age/age.css', array(), HEXAADDONS_VERSION );
			wp_enqueue_script( 'hxa-age', HEXAADDONS_URL . 'assets/age/age.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	}

	public static function show(): void {
		if ( self::$done || ( ! wp_style_is( 'hxa-age', 'enqueued' ) && ! wp_style_is( 'hxa-age', 'done' ) ) ) {
			return;
		}
		self::$done = true;
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts below.
		// Before anything is painted: hidden without JavaScript, shown to people who have not answered yet.
		wp_print_inline_script_tag( '(function(b){if(!b)return;var k="hxa-age",a=+b.dataset.age,o=0;try{var v=JSON.parse(localStorage.getItem(k)||sessionStorage.getItem(k)||"{}");o=v.a>=a&&(!v.t||v.t>Date.now()/1e3)}catch(e){}if(!o){b.hidden=false;document.documentElement.classList.add("hxa-age-on")}})(document.getElementById("hxa-age"));' );
	}

	public static function html(): string {
		$o     = Options::get( 'age' );
		$age   = max( 1, (int) $o['age'] );
		$say   = static fn( string $k ): string => str_replace( '{age}', (string) $age, (string) $o[ $k ] );
		$logo  = absint( $o['logo'] ) ? wp_get_attachment_image( absint( $o['logo'] ), 'medium', false, array( 'class' => 'hxa-age__logo', 'loading' => 'eager' ) ) : '';
		$form  = 'date' === $o['how'] ? '<p class="hxa-age__field"><label for="hxa-age-day">' . esc_html__( 'Your date of birth', 'hexaaddons' ) . '</label><input type="date" id="hxa-age-day" min="1900-01-01" max="' . esc_attr( (string) wp_date( 'Y-m-d' ) ) . '" autocomplete="bday" required></p><p class="hxa-age__bad" role="alert"></p>' : '';
		$home  = 'some' === $o['where'] && ! is_front_page() ? '<p><a class="hxa-age__btn" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Go to the home page', 'hexaaddons' ) . '</a></p>' : '';
		$style = '--hxa-age-bg:' . $o['bg'] . ';--hxa-age-btn:' . $o['btn'];
		return '<div id="hxa-age" class="hxa-age hxa-age--' . esc_attr( $o['back'] ) . '" style="' . esc_attr( $style ) . '" role="dialog" aria-modal="true" aria-labelledby="hxa-age-title" data-age="' . $age . '" data-days="' . (int) $o['days'] . '" data-leave="' . esc_url( (string) $o['leave'] ) . '" data-bad="' . esc_attr__( 'Enter the full date of your birth.', 'hexaaddons' ) . '" hidden>'
			. '<div class="hxa-age__box" tabindex="-1">' . $logo . '<h2 id="hxa-age-title" class="hxa-age__title">' . esc_html( $say( 'title' ) ) . '</h2>'
			. '<form class="hxa-age__form" novalidate><p class="hxa-age__text">' . nl2br( esc_html( $say( 'text' ) ) ) . '</p>' . $form
			. '<p class="hxa-age__btns"><button type="submit" class="hxa-age__btn">' . esc_html( 'date' === $o['how'] ? __( 'Continue', 'hexaaddons' ) : $say( 'yes' ) ) . '</button>' . ( 'date' === $o['how'] ? '' : '<button type="button" class="hxa-age__btn hxa-age__btn--no" data-no>' . esc_html( $say( 'no' ) ) . '</button>' ) . '</p></form>'
			. '<div class="hxa-age__sorry" tabindex="-1" hidden><p>' . nl2br( esc_html( $say( 'sorry' ) ) ) . '</p>' . $home . '</div></div></div>';
	}

	// ---- Product ----

	public static function field(): void {
		if ( 'some' === Options::get( 'age' )['where'] ) {
			woocommerce_wp_checkbox( array( 'id' => self::META, 'label' => __( 'Age question', 'hexaaddons' ), 'description' => __( 'Ask about the age before showing this product', 'hexaaddons' ), 'cbvalue' => '1' ) );
		}
	}

	/** @param mixed $product */
	public static function save( $product ): void {
		if ( $product instanceof \WC_Product && 'some' === Options::get( 'age' )['where'] ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce has checked it.
			empty( $_POST[ self::META ] ) ? $product->delete_meta_data( self::META ) : $product->update_meta_data( self::META, '1' );
		}
	}
}
