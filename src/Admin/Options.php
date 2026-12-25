<?php
namespace HexaAddOns\Admin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Module;
use HexaAddOns\Modules;

/**
 * Settings of a module: one option per module (hexa_addons_set_<slug>), described by Module::options().
 *
 * Field: type => heading | text | textarea | checkbox | select | number | color | url | email | page | datetime | secret | code,
 * label, help, default, options (select), min / max (number), placeholder,
 * fallback (text used while the field is empty; shown as the placeholder, follows the site language),
 * translatable (own text can be translated with WPML / Polylang).
 * Secrets are never printed back into the page; 'exact' => true keeps every character of them (passwords).
 * Code is saved as it is, only by people who may use unfiltered HTML; for others the old value stays.
 */
final class Options {

	private const PREFIX = 'hexa_addons_set_';

	/** @var array<string,array<string,mixed>> */
	private static array $memo = array();

	public static function name( string $slug ): string {
		return self::PREFIX . $slug;
	}

	/**
	 * Settings exactly as stored, without defaults. Safe before "init" (it does not load translations).
	 *
	 * @return array<string,mixed>
	 */
	public static function stored( string $slug ): array {
		$stored = get_option( self::name( $slug ), array() );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Settings as stored, completed with the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function raw( string $slug ): array {
		$module = Modules::get( $slug );
		$stored = self::stored( $slug );
		$out    = array();
		foreach ( $module ? $module->options() : array() as $key => $field ) {
			if ( 'heading' !== $field['type'] ) {
				$out[ $key ] = array_key_exists( $key, $stored ) ? $stored[ $key ] : self::fallback_value( $field );
			}
		}
		return $out;
	}

	/**
	 * Settings for use on the site: empty texts replaced by their fallback, own texts translated.
	 *
	 * @return array<string,mixed>
	 */
	public static function get( string $slug ): array {
		$memo_key = $slug . '|' . determine_locale();
		if ( isset( self::$memo[ $memo_key ] ) ) {
			return self::$memo[ $memo_key ];
		}
		$module = Modules::get( $slug );
		$values = self::raw( $slug );
		foreach ( $module ? $module->options() : array() as $key => $field ) {
			if ( ! array_key_exists( $key, $values ) ) {
				continue;
			}
			if ( '' === $values[ $key ] && isset( $field['fallback'] ) ) {
				$values[ $key ] = (string) $field['fallback'];
			} elseif ( ! empty( $field['translatable'] ) && '' !== $values[ $key ] ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WPML (Polylang supports it too).
				$values[ $key ] = (string) apply_filters( 'wpml_translate_single_string', $values[ $key ], 'HexaAddOns', $slug . '_' . $key );
			}
		}
		self::$memo[ $memo_key ] = $values;
		return $values;
	}

	/** @param array<string,mixed> $field */
	private static function fallback_value( array $field ) {
		return $field['default'] ?? ( 'checkbox' === $field['type'] ? false : '' );
	}

	/**
	 * Clean submitted settings.
	 *
	 * @param array<string,array<string,mixed>> $fields Module::options().
	 * @param array<string,mixed>               $input  Unslashed input.
	 * @param array<string,mixed>               $old    Stored settings (secrets left empty keep their value).
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $fields, array $input, array $old = array() ): array {
		$out = array();
		foreach ( $fields as $key => $field ) {
			$type = $field['type'];
			if ( 'heading' === $type ) {
				continue;
			}
			$value = $input[ $key ] ?? '';
			if ( 'checkbox' === $type ) {
				$out[ $key ] = ! empty( $value );
				continue;
			}
			$value = is_scalar( $value ) ? trim( (string) $value ) : '';
			switch ( $type ) {
				case 'code':
					$value = current_user_can( 'unfiltered_html' ) ? str_replace( array( "\r\n", "\r", "\0" ), array( "\n", "\n", '' ), wp_check_invalid_utf8( $value ) ) : (string) ( $old[ $key ] ?? '' );
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $value );
					break;
				case 'select':
					$value = array_key_exists( $value, (array) $field['options'] ) ? $value : (string) self::fallback_value( $field );
					break;
				case 'number':
					$value = '' === $value || ! is_numeric( $value ) ? (string) self::fallback_value( $field ) : (string) min( $field['max'] ?? PHP_INT_MAX, max( $field['min'] ?? 0, (int) $value ) );
					break;
				case 'color':
					$value = (string) ( sanitize_hex_color( $value ) ?: self::fallback_value( $field ) );
					break;
				case 'url':
					$value = esc_url_raw( $value );
					break;
				case 'email':
					$value = (string) ( is_email( $value ) ?: '' );
					break;
				case 'page':
					$value = (string) absint( $value );
					$value = '0' !== $value && 'page' === get_post_type( (int) $value ) ? $value : '';
					break;
				case 'datetime':
					$value = 1 === preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) && false !== strtotime( $value ) ? $value : '';
					break;
				case 'secret':
					if ( ! empty( $input[ $key . '__clear' ] ) ) {
						$value = '';
					} elseif ( '' === $value ) {
						$value = (string) ( $old[ $key ] ?? '' );
					} else {
						$value = empty( $field['exact'] ) ? sanitize_text_field( $value ) : (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $value );
					}
					break;
				default:
					$value = sanitize_text_field( $value );
			}
			$out[ $key ] = $value;
		}
		return $out;
	}

	/** @param array<string,mixed> $input Unslashed input. */
	public static function save( Module $module, array $input ): void {
		$slug = $module->slug();
		$old  = self::raw( $slug );
		$new  = self::sanitize( $module->options(), $input, $old );
		update_option( self::name( $slug ), $new, true );
		self::reset();
		foreach ( $module->options() as $key => $field ) {
			if ( ! empty( $field['translatable'] ) && '' !== $new[ $key ] ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WPML (Polylang supports it too).
				do_action( 'wpml_register_single_string', 'HexaAddOns', $slug . '_' . $key, $new[ $key ] );
			}
		}
		$module->options_saved( $old, $new );
	}

	public static function reset(): void {
		self::$memo = array();
	}

	/** Rows of the settings form. */
	public static function render( Module $module ): void {
		$values = self::raw( $module->slug() );
		$open   = false;
		foreach ( $module->options() as $key => $field ) {
			if ( 'heading' === $field['type'] ) {
				echo $open ? '</tbody></table>' : '';
				$open = false;
				echo '<h2>' . esc_html( (string) $field['label'] ) . '</h2>';
				if ( ! empty( $field['help'] ) ) {
					echo '<p>' . esc_html( (string) $field['help'] ) . '</p>';
				}
				continue;
			}
			if ( ! $open ) {
				echo '<table class="form-table" role="presentation"><tbody>';
				$open = true;
			}
			$id = 'hxa-o-' . $key;
			echo '<tr><th scope="row">';
			echo 'checkbox' === $field['type'] ? esc_html( (string) $field['label'] ) : '<label for="' . esc_attr( $id ) . '">' . esc_html( (string) $field['label'] ) . '</label>';
			echo '</th><td>';
			self::control( $id, $key, $field, $values[ $key ] );
			if ( ! empty( $field['help'] ) && 'checkbox' !== $field['type'] ) {
				echo '<p class="description">' . esc_html( (string) $field['help'] ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo $open ? '</tbody></table>' : '';
	}

	/**
	 * @param array<string,mixed> $field
	 * @param mixed               $value
	 */
	private static function control( string $id, string $key, array $field, $value ): void {
		$name  = 'hxa[' . $key . ']';
		$ph    = (string) ( $field['placeholder'] ?? $field['fallback'] ?? '' );
		$value = is_scalar( $value ) ? $value : '';
		switch ( $field['type'] ) {
			case 'checkbox':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $value, true, false ) . '> ' . esc_html( (string) ( $field['help'] ?? '' ) ) . '</label>';
				break;
			case 'textarea':
				echo '<textarea class="large-text" rows="' . esc_attr( (string) ( $field['rows'] ?? 3 ) ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
				break;
			case 'code':
				echo '<textarea class="large-text code" spellcheck="false" rows="' . esc_attr( (string) ( $field['rows'] ?? 6 ) ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $ph ) . '"' . disabled( ! current_user_can( 'unfiltered_html' ), true, false ) . '>' . esc_textarea( (string) $value ) . '</textarea>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( (array) $field['options'] as $k => $label ) {
					echo '<option value="' . esc_attr( (string) $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( (string) $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'page':
				wp_dropdown_pages(
					array(
						'name'              => esc_attr( $name ),
						'id'                => esc_attr( $id ),
						'selected'          => absint( $value ),
						'show_option_none'  => esc_html( (string) ( $field['none'] ?? __( '- none -', 'hexaaddons' ) ) ),
						'option_none_value' => '',
					)
				);
				break;
			case 'secret':
				$saved = '' !== (string) $value;
				echo '<input type="password" class="regular-text" autocomplete="new-password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" placeholder="' . esc_attr( $saved ? __( 'Saved - type a new one to change it', 'hexaaddons' ) : $ph ) . '">';
				if ( $saved ) {
					echo ' <label><input type="checkbox" name="hxa[' . esc_attr( $key ) . '__clear]" value="1"> ' . esc_html__( 'Remove', 'hexaaddons' ) . '</label>';
				}
				break;
			default:
				$types = array( 'number' => 'number', 'color' => 'color', 'url' => 'url', 'email' => 'email', 'datetime' => 'datetime-local' );
				$type  = $types[ $field['type'] ] ?? 'text';
				$attrs = '';
				foreach ( array( 'min', 'max' ) as $a ) {
					$attrs .= isset( $field[ $a ] ) ? ' ' . $a . '="' . esc_attr( (string) $field[ $a ] ) . '"' : '';
				}
				echo '<input type="' . esc_attr( $type ) . '" class="' . ( 'text' === $type || 'url' === $type || 'email' === $type ? 'regular-text' : '' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $ph ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs escaped above.
		}
	}
}
