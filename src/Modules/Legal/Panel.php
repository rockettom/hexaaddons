<?php
namespace HexaAddOns\Modules\Legal;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Buttons that make the pages. */
final class Panel {

	public const MADE = 'hexa_addons_legal_pages';

	/** @return array<string,string> Documents and the names of their buttons. */
	public static function docs(): array {
		return array(
			'privacy' => __( 'Privacy policy', 'hexaaddons' ),
			'cookies' => __( 'Cookie policy', 'hexaaddons' ),
			'terms'   => __( 'Terms of the shop', 'hexaaddons' ),
			'returns' => __( 'Information about returns', 'hexaaddons' ),
		);
	}

	public static function show( string $slug ): void {
		if ( 'legal' !== $slug ) {
			return;
		}
		$made = (array) get_option( self::MADE, array() );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexa_addons_legal">';
		wp_nonce_field( 'hexa_addons_legal' );
		echo '<p>';
		foreach ( self::docs() as $key => $name ) {
			/* translators: %s: name of a document */
			echo '<button type="submit" class="button" name="doc" value="' . esc_attr( $key ) . '">' . esc_html( sprintf( __( 'Create: %s (draft)', 'hexaaddons' ), $name ) ) . '</button> ';
		}
		echo '</p>';
		foreach ( self::docs() as $key => $name ) {
			$id = (int) ( $made[ $key ] ?? 0 );
			if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
				echo '<p><a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html( sprintf( /* translators: %s: name of a document */ __( 'Edit the last one: %s', 'hexaaddons' ), $name ) ) . '</a></p>';
			}
		}
		echo '</form>';
	}

	public static function create(): void {
		check_admin_referer( 'hexa_addons_legal' );
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		$doc = isset( $_POST['doc'] ) ? sanitize_key( wp_unslash( (string) $_POST['doc'] ) ) : '';
		if ( ! isset( self::docs()[ $doc ] ) ) {
			wp_die( esc_html__( 'Unknown document.', 'hexaaddons' ), 400 );
		}
		$other = switch_to_locale( get_locale() ); // The page is in the language of the site, not of the person.
		$title = self::docs()[ $doc ];
		$id    = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_content' => Writer::make( $doc, Options::get( 'legal' ) ),
				)
			)
		);
		if ( $other ) {
			restore_previous_locale();
		}
		if ( $id ) {
			$made         = (array) get_option( self::MADE, array() );
			$made[ $doc ] = (int) $id;
			update_option( self::MADE, $made, false );
		}
		wp_safe_redirect( $id ? (string) get_edit_post_link( $id, 'raw' ) : wp_get_referer() );
		exit;
	}
}
