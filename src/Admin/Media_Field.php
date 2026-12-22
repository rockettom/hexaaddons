<?php
namespace HexaAddOns\Admin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Modules;

/**
 * A "Choose from the library" button under address fields of our widgets in the HexaBuilder editor. A field asks for it
 * with 'media' => list of file types, e.g. array( 'application/pdf' ) or array( 'audio' ).
 */
final class Media_Field {

	public static function init(): void {
		add_filter( 'hexa_editor_config', array( self::class, 'editor' ), 30 );
	}

	/** @param mixed $config Editor configuration (left as it is). */
	public static function editor( $config ) {
		add_action( 'wp_print_scripts', array( self::class, 'print' ) );
		return $config;
	}

	/** @return array<string,string[]> Label of the field => file types. */
	public static function fields(): array {
		$out = array();
		foreach ( Modules::enabled_modules() as $module ) {
			foreach ( $module->widgets() as $widget ) {
				foreach ( $widget->fields() as $field ) {
					foreach ( array_merge( array( $field ), array_values( (array) ( $field['item_fields'] ?? array() ) ) ) as $f ) {
						if ( ! empty( $f['media'] ) ) {
							$out[ (string) $f['label'] ] = (array) $f['media'];
						}
					}
				}
			}
		}
		return $out;
	}

	public static function print(): void {
		if ( ! wp_script_is( 'hexa-editor', 'registered' ) ) {
			return;
		}
		remove_action( 'wp_print_scripts', array( self::class, 'print' ) );
		$fields = current_user_can( 'upload_files' ) ? self::fields() : array();
		if ( ! $fields ) {
			return;
		}
		$data = array( 'fields' => $fields, 'choose' => __( 'Choose from the library', 'hexaaddons' ), 'use' => __( 'Use this file', 'hexaaddons' ) );
		$js   = (string) file_get_contents( HEXAADDONS_DIR . 'assets/editor/media-field.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		wp_add_inline_script( 'hexa-editor', 'window.hxaMediaField=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';' . $js );
	}
}
