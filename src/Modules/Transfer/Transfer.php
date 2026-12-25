<?php
namespace HexaAddOns\Modules\Transfer;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Registry;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Turns an element into a text that can be pasted on another site, and brings its images over.
 *
 * In the text every image is a token: "hxa-media:3" stands for an attachment ID and "hxa-media-url:3" for the
 * address of a file. The other site downloads the files one by one, and the editor puts the new IDs and
 * addresses in. The element itself is checked by HexaBuilder when it is pasted and again when it is saved.
 */
final class Transfer {

	private const NS         = 'hexa-addons/v1';
	private const MAX_MEDIA  = 60;
	private const MAX_BYTES  = 15728640; // 15 MB per picture
	private const SOURCE     = '_hxa_source_url';
	private const EXTENSIONS = 'jpe?g|png|gif|webp|avif';

	public static function routes(): void {
		register_rest_route(
			self::NS,
			'/transfer/export',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'export' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
			)
		);
		register_rest_route(
			self::NS,
			'/transfer/media',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'media' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ) && current_user_can( 'upload_files' ),
			)
		);
	}

	/** @return WP_REST_Response|WP_Error */
	public static function export( WP_REST_Request $request ) {
		$node = $request->get_json_params()['node'] ?? null;
		if ( ! is_array( $node ) || ! in_array( $node['type'] ?? '', array( 'container', 'widget' ), true ) ) {
			return new WP_Error( 'hexaaddons_bad_node', __( 'Select an element first.', 'hexaaddons' ), array( 'status' => 400 ) );
		}
		$media = array();
		$node  = self::pack( $node, $media );
		return new WP_REST_Response(
			array(
				'hexa'  => 1,
				'site'  => home_url( '/' ),
				'node'  => $node,
				'media' => array_values( $media ),
			)
		);
	}

	/**
	 * Replace the images of an element (and of everything inside it) with tokens.
	 *
	 * @param array<string,mixed>               $node  Element.
	 * @param array<string,array<string,mixed>> $media Files found so far, by address.
	 * @return array<string,mixed>
	 */
	public static function pack( array $node, array &$media ): array {
		if ( 'widget' === ( $node['type'] ?? '' ) && is_array( $node['data'] ?? null ) ) {
			$widget = Registry::get( (string) ( $node['widget'] ?? '' ) );
			if ( $widget ) {
				$node['data'] = self::pack_ids( $widget->fields(), $node['data'], $media );
			}
		}
		$children = $node['children'] ?? null;
		unset( $node['children'] );
		array_walk_recursive(
			$node,
			static function ( &$value ) use ( &$media ): void {
				if ( is_string( $value ) ) {
					$value = self::pack_urls( $value, $media );
				}
			}
		);
		if ( is_array( $children ) ) {
			$node['children'] = array();
			foreach ( $children as $child ) {
				if ( is_array( $child ) ) {
					$node['children'][] = self::pack( $child, $media );
				}
			}
		}
		return $node;
	}

	/** Image fields hold attachment IDs. */
	private static function pack_ids( array $fields, array $data, array &$media ): array {
		foreach ( $fields as $key => $field ) {
			if ( ! isset( $data[ $key ] ) ) {
				continue;
			}
			if ( 'repeater' === ( $field['type'] ?? '' ) && is_array( $data[ $key ] ) ) {
				foreach ( $data[ $key ] as $i => $item ) {
					$data[ $key ][ $i ] = is_array( $item ) ? self::pack_ids( (array) ( $field['item_fields'] ?? array() ), $item, $media ) : $item;
				}
			} elseif ( 'image' === ( $field['type'] ?? '' ) && is_scalar( $data[ $key ] ) ) {
				$data[ $key ] = self::pack_id( absint( $data[ $key ] ), $media );
			} elseif ( 'gallery' === ( $field['type'] ?? '' ) && is_scalar( $data[ $key ] ) ) {
				// "12,34" -> "hxa-media:0,hxa-media:1".
				$ids          = array_filter( array_map( 'absint', explode( ',', (string) $data[ $key ] ) ) );
				$data[ $key ] = implode( ',', array_filter( array_map( static function ( int $id ) use ( &$media ): string {
					return self::pack_id( $id, $media );
				}, $ids ), 'strlen' ) );
			}
		}
		return $data;
	}

	/** Token of one attachment; empty when there is no such picture. */
	private static function pack_id( int $id, array &$media ): string {
		$url = $id && ( 'inherit' === get_post_status( $id ) || current_user_can( 'read_post', $id ) ) ? (string) wp_get_attachment_url( $id ) : '';
		$n   = '' !== $url ? self::add( $url, $id, $media ) : null;
		return null !== $n ? 'hxa-media:' . $n : '';
	}

	/** Addresses of pictures from this site's uploads inside a text (background images, pictures in rich text). */
	private static function pack_urls( string $value, array &$media ): string {
		$base = (string) preg_replace( '#^https?:#i', '', (string) ( wp_get_upload_dir()['baseurl'] ?? '' ) );
		if ( '' === $base || ! str_contains( $value, $base ) ) {
			return $value;
		}
		return (string) preg_replace_callback(
			'#(?:https?:)?' . preg_quote( $base, '#' ) . '/[^\s"\'()<>\\\\]+?\.(?:' . self::EXTENSIONS . ')(?![A-Za-z0-9])#i',
			static function ( array $m ) use ( &$media ): string {
				$n = self::add( str_starts_with( $m[0], '//' ) ? set_url_scheme( 'http:' . $m[0] ) : $m[0], 0, $media );
				return null !== $n ? 'hxa-media-url:' . $n . ':' : $m[0];
			},
			$value
		);
	}

	/** Number of a file in the list; null when the list is full. */
	private static function add( string $url, int $id, array &$media ): ?int {
		if ( ! isset( $media[ $url ] ) ) {
			if ( count( $media ) >= self::MAX_MEDIA ) {
				return null;
			}
			$media[ $url ] = array( 'n' => count( $media ), 'url' => $url, 'alt' => '', 'title' => '' );
		}
		if ( $id && '' === $media[ $url ]['title'] ) {
			$media[ $url ]['alt']   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$media[ $url ]['title'] = (string) get_post_field( 'post_title', $id, 'raw' );
		}
		return (int) $media[ $url ]['n'];
	}

	/** Download one picture into the media library (once: a picture copied before is used again). @return WP_REST_Response|WP_Error */
	public static function media( WP_REST_Request $request ) {
		$params = (array) $request->get_json_params();
		$url    = esc_url_raw( is_string( $params['url'] ?? null ) ? $params['url'] : '', array( 'http', 'https' ) );
		$path   = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( '' === $url || 1 !== preg_match( '#\.(?:' . self::EXTENSIONS . ')$#i', $path ) ) {
			return new WP_Error( 'hexaaddons_bad_media', __( 'This file is not a picture.', 'hexaaddons' ), array( 'status' => 400 ) );
		}
		$known = attachment_url_to_postid( $url );
		if ( ! $known ) {
			$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => self::SOURCE, 'meta_value' => $url ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- once per copied picture, in the editor only.
			$known = $found ? (int) $found[0] : 0;
		}
		if ( $known ) {
			return new WP_REST_Response( array( 'id' => $known, 'url' => (string) wp_get_attachment_url( $known ) ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( 'hxa' );
		// Refuses addresses inside the server's own network.
		$got = \HexaAddOns\Net::get( $url, array( 'timeout' => 30, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => self::MAX_BYTES + 1 ) );
		if ( is_wp_error( $got ) || 200 !== wp_remote_retrieve_response_code( $got ) || filesize( $tmp ) > self::MAX_BYTES || ! wp_getimagesize( $tmp ) ) {
			wp_delete_file( $tmp );
			return new WP_Error( 'hexaaddons_media_failed', __( 'The picture could not be downloaded from the other site.', 'hexaaddons' ), array( 'status' => 502 ) );
		}
		$title = sanitize_text_field( is_string( $params['title'] ?? null ) ? $params['title'] : '' );
		$id    = media_handle_sideload( array( 'name' => sanitize_file_name( rawurldecode( basename( $path ) ) ), 'tmp_name' => $tmp ), 0, null, '' !== $title ? array( 'post_title' => $title ) : array() );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			$id->add_data( array( 'status' => 500 ) );
			return $id;
		}
		update_post_meta( $id, self::SOURCE, $url );
		$alt = sanitize_text_field( is_string( $params['alt'] ?? null ) ? $params['alt'] : '' );
		if ( '' !== $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		}
		return new WP_REST_Response( array( 'id' => $id, 'url' => (string) wp_get_attachment_url( $id ) ) );
	}

	/** Add the button to the editor: the editor screen prints its scripts right after this filter. */
	public static function editor( $config ) {
		add_action( 'wp_print_scripts', array( self::class, 'print' ) );
		// HexaBuilder 1.10.0+: an item of the "More" menu; without it the script adds its own button.
		if ( is_array( $config ) && is_array( $config['menu'] ?? null ) ) {
			$config['menu'][] = array( 'label' => __( 'Copy to another site', 'hexaaddons' ), 'event' => 'hxa-transfer-open' );
		}
		return $config;
	}

	public static function print(): void {
		if ( ! wp_script_is( 'hexa-editor', 'registered' ) ) {
			return;
		}
		remove_action( 'wp_print_scripts', array( self::class, 'print' ) );
		$css  = (string) file_get_contents( HEXAADDONS_DIR . 'assets/transfer/transfer.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$js   = (string) file_get_contents( HEXAADDONS_DIR . 'assets/transfer/transfer.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$data = array(
			'rest'    => esc_url_raw( rest_url( self::NS . '/transfer/' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'site'    => home_url( '/' ),
			'upload'  => current_user_can( 'upload_files' ),
			'css'     => $css,
			'strings' => array(
				'button'   => __( 'Copy to another site', 'hexaaddons' ),
				'title'    => __( 'Copy sections between sites', 'hexaaddons' ),
				'close'    => __( 'Close', 'hexaaddons' ),
				'copyHead' => __( '1. Copy', 'hexaaddons' ),
				'copyHelp' => __( 'Select a section or another element, then copy it.', 'hexaaddons' ),
				'copy'     => __( 'Copy the selected element', 'hexaaddons' ),
				'copied'   => __( 'Copied. Open the editor on the other site, choose "Copy to another site" there and paste.', 'hexaaddons' ),
				'manual'   => __( 'The browser did not allow copying. Copy the text from the field below yourself.', 'hexaaddons' ),
				'none'     => __( 'Select an element first.', 'hexaaddons' ),
				'pasteHead' => __( '2. Paste', 'hexaaddons' ),
				'pasteHelp' => __( 'Paste the copied text here (Ctrl+V). The element goes into the selected container, or at the end of the page.', 'hexaaddons' ),
				'insert'   => __( 'Insert', 'hexaaddons' ),
				'bad'      => __( 'This is not an element copied from HexaBuilder.', 'hexaaddons' ),
				/* translators: 1: number of the picture, 2: number of pictures */
				'media'    => __( 'Copying pictures: %1$s of %2$s', 'hexaaddons' ),
				'done'     => __( 'Inserted. Remember to save the page.', 'hexaaddons' ),
				/* translators: %s: number of pictures */
				'missing'  => __( 'Inserted, but %s pictures could not be copied. Choose them again in the element settings.', 'hexaaddons' ),
				/* translators: %s: names of widgets */
				'widgets'  => __( 'These widgets are not available on this site and were left out: %s', 'hexaaddons' ),
				'error'    => __( 'Something went wrong. Please try again.', 'hexaaddons' ),
			),
		);
		// HexaBuilder enables pasting only when something was copied before; an empty entry (ignored on paste) switches it on.
		wp_add_inline_script( 'hexa-editor', "try{localStorage.getItem('hexa_clipboard')||localStorage.setItem('hexa_clipboard','{\"v\":1,\"node\":{\"type\":\"none\"}}')}catch(e){}", 'before' );
		wp_add_inline_script( 'hexa-editor', 'window.hxaTransfer=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';' . $js );
	}
}
