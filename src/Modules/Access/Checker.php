<?php
namespace HexaAddOns\Modules\Access;

defined( 'ABSPATH' ) || exit;

/** Loads the check in the editor (the canvas is examined) and on the site (the whole page is examined). */
final class Checker {

	private const ASK = 'hxa-access';

	/** @param mixed $config Editor configuration. */
	public static function editor( $config ) {
		add_action( 'wp_print_scripts', array( self::class, 'print' ) );
		if ( is_array( $config ) && is_array( $config['menu'] ?? null ) ) {
			$config['menu'][] = array( 'label' => __( 'Check accessibility', 'hexaaddons' ), 'event' => 'hxa-access-open' );
		}
		return $config;
	}

	public static function print(): void {
		if ( wp_script_is( 'hexa-editor', 'registered' ) ) {
			remove_action( 'wp_print_scripts', array( self::class, 'print' ) );
			wp_add_inline_script( 'hexa-editor', self::data( true ) . (string) file_get_contents( HEXAADDONS_DIR . 'assets/access/access.js' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		}
	}

	private static function may(): bool {
		return ! is_admin() && is_user_logged_in() && ( is_singular() ? current_user_can( 'edit_post', (int) get_queried_object_id() ) : current_user_can( 'edit_pages' ) );
	}

	/** @param \WP_Admin_Bar $bar Bar at the top of the site. */
	public static function bar( $bar ): void {
		if ( self::may() ) {
			$bar->add_node(
				array(
					'id'    => 'hxa-access',
					'title' => esc_html__( 'Check accessibility', 'hexaaddons' ),
					'href'  => esc_url( add_query_arg( self::ASK, '1' ) ),
				)
			);
		}
	}

	public static function site(): void {
		if ( isset( $_GET[ self::ASK ] ) && self::may() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a panel to the person who opened the address.
			wp_enqueue_script( 'hxa-access', HEXAADDONS_URL . 'assets/access/access.js', array(), HEXAADDONS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_add_inline_script( 'hxa-access', self::data( false ), 'before' );
		}
	}

	private static function data( bool $editor ): string {
		$data = array(
			'editor' => $editor,
			'css'    => (string) file_get_contents( HEXAADDONS_DIR . 'assets/access/panel.css' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			'vague'  => array_values( array_filter( array_map( 'trim', explode( '|', mb_strtolower( __( 'here|click here|more|read more|see more|learn more|link', 'hexaaddons' ) ) ) ) ) ),
			's'      => array(
				'title'    => __( 'Accessibility check', 'hexaaddons' ),
				'close'    => __( 'Close', 'hexaaddons' ),
				'again'    => __( 'Check again', 'hexaaddons' ),
				'error'    => __( 'To correct', 'hexaaddons' ),
				'hint'     => __( 'To look at yourself', 'hexaaddons' ),
				'none'     => __( 'No common mistakes were found.', 'hexaaddons' ),
				'empty'    => __( 'There is nothing on the page yet.', 'hexaaddons' ),
				/* translators: %s: number of further places with the same mistake */
				'rest'     => __( 'and %s more', 'hexaaddons' ),
				'note'     => $editor
					? __( 'Only the content of this page is checked here, at the chosen screen size. The menu and the footer are checked on the site. The check does not find every mistake and does not prove that the page meets the law.', 'hexaaddons' )
					: __( 'The check does not find every mistake and does not prove that the site meets the law. Also go through the page with the Tab key and enlarge it to 200%.', 'hexaaddons' ),
				/* translators: 1: contrast found, for example 2.9, 2: contrast needed, for example 4.5 */
				'contrast' => __( 'Weak contrast of text and background: %1$s, at least %2$s is needed.', 'hexaaddons' ),
				'picture'  => __( 'Text over a picture or gradient: check that it can be read everywhere.', 'hexaaddons' ),
				'alt'      => __( 'The picture has no description (alternative text).', 'hexaaddons' ),
				'altempty' => __( 'The picture has an empty description. That is right only when it is a decoration.', 'hexaaddons' ),
				'altfile'  => __( 'The description of the picture looks like the name of a file.', 'hexaaddons' ),
				/* translators: 1: level of the previous heading, 2: level of this heading */
				'skip'     => __( 'Wrong order of headings: H%1$s is followed by H%2$s.', 'hexaaddons' ),
				'headless' => __( 'The heading has no text.', 'hexaaddons' ),
				'h1none'   => __( 'The page has no main heading (H1).', 'hexaaddons' ),
				'h1many'   => __( 'The page has more than one main heading (H1).', 'hexaaddons' ),
				'link'     => __( 'The link has no name. A screen reader cannot say where it leads.', 'hexaaddons' ),
				'button'   => __( 'The button has no name.', 'hexaaddons' ),
				'vague'    => __( 'The text of the link does not say where it leads.', 'hexaaddons' ),
				'field'    => __( 'The form field has no label.', 'hexaaddons' ),
				'frame'    => __( 'The embedded content (frame) has no title.', 'hexaaddons' ),
				'video'    => __( 'The film has sound but no captions.', 'hexaaddons' ),
				'table'    => __( 'The table has no header cells.', 'hexaaddons' ),
				'tab'      => __( 'The order of moving with the Tab key was changed by hand.', 'hexaaddons' ),
				'lang'     => __( 'The page does not say what language it is in.', 'hexaaddons' ),
				'zoom'     => __( 'The page does not let people enlarge it on a phone.', 'hexaaddons' ),
			),
		);
		return 'window.hxaAccess=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';';
	}
}
