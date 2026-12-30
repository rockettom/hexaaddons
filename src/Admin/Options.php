<?php
namespace HexaAddOns\Admin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Module;
use HexaAddOns\Modules;
use HexaAddOns\Site;

/**
 * Settings of a module: one option per module (hexa_addons_set_<slug>), described by Module::options().
 *
 * Field: type => heading | text | textarea | checkbox | select | number | color | url | email | page | datetime | image | secret | code | rows,
 * label, help, default, options (select), min / max (number), placeholder,
 * fallback (text used while the field is empty; shown as the placeholder, follows the site language),
 * translatable (own text can be translated with WPML / Polylang).
 * shared (key of Site::get(): the field left empty takes this value of the whole site; 'shared_if' => only when that checkbox
 * of the module is on). A picture or page that should stay empty all the same is stored as "-".
 * An image is the ID of a picture (or, with 'mime', of another file) in the media library.
 * Secrets are never printed back into the page; 'exact' => true keeps every character of them (passwords).
 * Rows are a list: 'cols' => fields as above (text, textarea, checkbox, select, number, or 'auto': a key given once),
 * 'max' => how many, 'main' => the column without which a row is dropped.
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
				$out[ $key ] = array_key_exists( $key, $stored ) ? $stored[ $key ] : ( 'color' === $field['type'] && '' !== self::shared( $field ) ? '' : self::fallback_value( $field ) );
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
			if ( '' === $values[ $key ] && ( ! isset( $field['shared_if'] ) || ! empty( $values[ $field['shared_if'] ] ) ) ) {
				$values[ $key ] = self::shared( $field );
			}
			if ( '' === $values[ $key ] && 'color' === $field['type'] ) {
				$values[ $key ] = (string) self::fallback_value( $field );
			} elseif ( '' === $values[ $key ] && isset( $field['fallback'] ) ) {
				$values[ $key ] = (string) $field['fallback'];
			} elseif ( ! empty( $field['translatable'] ) && '' !== $values[ $key ] ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook of WPML (Polylang supports it too).
				$values[ $key ] = (string) apply_filters( 'wpml_translate_single_string', $values[ $key ], 'HexaAddOns', $slug . '_' . $key );
			}
		}
		self::$memo[ $memo_key ] = $values;
		return $values;
	}

	/** Value of the whole site for a field, or an empty string. @param array<string,mixed> $field */
	private static function shared( array $field ): string {
		return isset( $field['shared'] ) ? Site::get( (string) $field['shared'] ) : '';
	}

	/**
	 * Modules drop their own logo and colours ("brand") or their own contact details ("contact") where the site has a value.
	 *
	 * @param mixed $part brand or contact.
	 */
	public static function follow_site( $part ): void {
		\HexaBuilder\Core\Site_Data::reset();
		foreach ( Modules::all() as $slug => $module ) {
			$old = self::stored( $slug );
			$new = $old;
			foreach ( $old ? $module->options() : array() as $key => $field ) {
				if ( '' !== self::shared( $field ) && Site::part( (string) $field['shared'] ) === $part ) {
					$new[ $key ] = '';
					if ( isset( $field['shared_if'] ) ) {
						$new[ $field['shared_if'] ] = true;
					}
				}
			}
			if ( $new !== $old ) {
				update_option( self::name( $slug ), $new, true );
				self::reset();
				$module->options_saved( $old, $new );
			}
		}
	}

	/** @param array<string,mixed> $field */
	private static function fallback_value( array $field ) {
		return $field['default'] ?? ( 'checkbox' === $field['type'] ? false : ( 'rows' === $field['type'] ? array() : '' ) );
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
			if ( 'rows' === $type ) {
				$out[ $key ] = self::sanitize_rows( $field, $value );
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
					if ( isset( $field['shared'] ) && Site::available() && ( '' === $value || ! empty( $input[ $key . '__site' ] ) ) ) {
						$value = '';
						break;
					}
					$value = (string) ( sanitize_hex_color( $value ) ?: self::fallback_value( $field ) );
					break;
				case 'url':
					$value = esc_url_raw( $value );
					break;
				case 'email':
					$value = (string) ( is_email( $value ) ?: '' );
					break;
				case 'page':
					if ( '-' === $value && isset( $field['shared'] ) ) {
						break;
					}
					$value = (string) absint( $value );
					$value = '0' !== $value && 'page' === get_post_type( (int) $value ) ? $value : '';
					break;
				case 'image':
					if ( isset( $field['shared'] ) && ( '-' === $value || ! empty( $input[ $key . '__none' ] ) ) ) {
						$value = '-';
						break;
					}
					$value = (string) absint( $value );
					$value = 'attachment' === get_post_type( (int) $value ) ? $value : '';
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

	/**
	 * @param array<string,mixed> $field Field of the type "rows".
	 * @param mixed               $value Submitted rows.
	 * @return array<int,array<string,mixed>>
	 */
	private static function sanitize_rows( array $field, $value ): array {
		$out  = array();
		$used = array();
		foreach ( array_filter( is_array( $value ) ? $value : array(), 'is_array' ) as $row ) {
			$plain = array_filter( $field['cols'], static fn( array $c ): bool => 'auto' !== $c['type'] );
			$new   = self::sanitize( $plain, $row );
			if ( '' === (string) $new[ $field['main'] ] || count( $out ) >= (int) ( $field['max'] ?? 20 ) ) {
				continue;
			}
			foreach ( array_diff_key( $field['cols'], $plain ) as $key => $x ) {
				$auto = is_scalar( $row[ $key ] ?? '' ) ? (string) ( $row[ $key ] ?? '' ) : '';
				if ( 1 !== preg_match( '/^[a-z][a-z0-9]{5}$/', $auto ) || in_array( $auto, $used, true ) ) {
					$auto = 'k' . strtolower( wp_generate_password( 5, false ) );
				}
				$used[]      = $auto;
				$new[ $key ] = $auto;
			}
			$out[] = $new;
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
			if ( 'rows' === $field['type'] ) {
				echo '<tr><th scope="row">' . esc_html( (string) $field['label'] ) . '</th><td>';
				self::rows( $key, $field, is_array( $values[ $key ] ) ? $values[ $key ] : array() );
				echo ! empty( $field['help'] ) ? '<p class="description">' . esc_html( (string) $field['help'] ) . '</p></td></tr>' : '</td></tr>';
				continue;
			}
			echo '<tr><th scope="row">';
			echo 'checkbox' === $field['type'] ? esc_html( (string) $field['label'] ) : '<label for="' . esc_attr( $id ) . '">' . esc_html( (string) $field['label'] ) . '</label>';
			echo '</th><td>';
			self::control( $id, $key, $field, $values[ $key ] );
			$site = isset( $field['shared'] ) && Site::available() && in_array( $field['type'], array( 'text', 'textarea', 'email', 'page' ), true );
			$from = $site ? self::shared( $field ) : '';
			if ( ! empty( $field['help'] ) && 'checkbox' !== $field['type'] && '' === $from ) {
				echo '<p class="description">' . esc_html( (string) $field['help'] ) . '</p>';
			}
			if ( $site && ! isset( $field['shared_if'] ) ) {
				$url = \HexaBuilder\Admin\Site_Screen::url( 'contact' );
				echo '<p class="description">' . esc_html( '' !== $from ? __( 'Empty: the one for the whole site.', 'hexaaddons' ) : __( 'You can fill it in once for the whole site.', 'hexaaddons' ) ) . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Open "Texts and contact"', 'hexaaddons' ) . '</a></p>';
			}
			echo '</td></tr>';
		}
		echo $open ? '</tbody></table>' : '';
	}

	/**
	 * A list of rows; also used outside of the settings, on the edit screens of modules.
	 *
	 * @param array<string,mixed> $field Field of the type "rows".
	 * @param array<int,mixed>    $rows  Saved rows.
	 */
	public static function rows( string $key, array $field, array $rows ): void {
		$print = static function ( string $i, array $row ) use ( $key, $field ): void {
			echo '<div class="hxa-adm__row">';
			foreach ( $field['cols'] as $k => $col ) {
				$value = $row[ $k ] ?? self::fallback_value( $col + array( 'type' => 'text' ) );
				$name  = $key . '][' . $i . '][' . $k;
				if ( 'auto' === $col['type'] ) {
					echo '<input type="hidden" name="hxa[' . esc_attr( $name ) . ']" value="' . esc_attr( (string) $value ) . '">';
					continue;
				}
				$id = 'hxa-o-' . $key . '-' . $i . '-' . $k;
				echo '<div class="hxa-adm__cell hxa-adm__cell--' . esc_attr( $col['type'] ) . '">' . ( 'checkbox' === $col['type'] ? '' : '<label for="' . esc_attr( $id ) . '">' . esc_html( (string) $col['label'] ) . '</label>' );
				self::control( $id, $name, 'checkbox' === $col['type'] ? array( 'help' => $col['label'] ) + $col : $col, $value );
				echo '</div>';
			}
			echo '<button type="button" class="button-link button-link-delete" data-hxa-row-remove>' . esc_html__( 'Remove', 'hexaaddons' ) . '</button></div>';
		};
		echo '<div class="hxa-adm__rows" data-max="' . esc_attr( (string) ( $field['max'] ?? 20 ) ) . '">';
		foreach ( array_values( array_filter( $rows, 'is_array' ) ) as $i => $row ) {
			$print( (string) $i, $row );
		}
		echo '</div><template>';
		$print( '__i__', array() );
		echo '</template><p><button type="button" class="button" data-hxa-row-add>' . esc_html( (string) ( $field['add'] ?? __( 'Add', 'hexaaddons' ) ) ) . '</button></p>';
	}

	/**
	 * @param array<string,mixed> $field
	 * @param mixed               $value
	 */
	private static function control( string $id, string $key, array $field, $value ): void {
		$name  = 'hxa[' . $key . ']';
		$ph    = (string) ( $field['placeholder'] ?? $field['fallback'] ?? '' );
		$value = is_scalar( $value ) ? $value : '';
		$site  = isset( $field['shared'] ) && Site::available();
		$from  = $site ? self::shared( $field ) : '';
		$ph    = '' !== $from ? $from : $ph;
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
				$none = (string) ( $field['none'] ?? __( '- none -', 'hexaaddons' ) );
				$html = (string) wp_dropdown_pages(
					array(
						'name'              => esc_attr( $name ),
						'id'                => esc_attr( $id ),
						'selected'          => absint( $value ),
						/* translators: %s: title of a page */
						'show_option_none'  => esc_html( $site ? ( absint( $from ) ? sprintf( __( '- the one for the whole site: %s -', 'hexaaddons' ), get_the_title( absint( $from ) ) ) : __( '- the one for the whole site (not chosen yet) -', 'hexaaddons' ) ) : $none ),
						'option_none_value' => '',
						'echo'              => 0,
					)
				);
				echo $site ? (string) preg_replace( '~</option>~', '</option><option value="-"' . selected( $value, '-', false ) . '>' . esc_html( $none ) . '</option>', $html, 1 ) : $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress's own select with one more escaped option.
				break;
			case 'image':
				$src = (string) wp_get_attachment_image_url( absint( $value ), 'medium' );
				if ( $site ) {
					$logo = '' === (string) $value ? (string) wp_get_attachment_image_url( absint( $from ), 'medium' ) : '';
					echo '' !== $logo ? '<p><img alt="" src="' . esc_url( $logo ) . '" style="max-width:180px;max-height:80px"><br><span class="description">' . esc_html__( 'Now: the logo of the site.', 'hexaaddons' ) . '</span></p>' : '';
				}
				echo '<span data-hxa-image data-title="' . esc_attr( (string) ( $field['label'] ?? '' ) ) . '"><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '"><img alt="" src="' . esc_url( $src ) . '" style="display:' . ( '' === $src ? 'none' : 'block' ) . ';max-width:180px;max-height:180px;margin-bottom:8px"><button type="button" class="button" id="' . esc_attr( $id ) . '" data-choose>' . esc_html__( 'Choose a picture', 'hexaaddons' ) . '</button> <button type="button" class="button-link button-link-delete" data-remove' . ( '' === (string) $value ? ' hidden' : '' ) . '>' . esc_html__( 'Remove', 'hexaaddons' ) . '</button></span>';
				if ( $site ) {
					echo '<p><label><input type="checkbox" name="hxa[' . esc_attr( $key ) . '__none]" value="1"' . checked( $value, '-', false ) . '> ' . esc_html__( 'No picture, also not the logo of the site', 'hexaaddons' ) . '</label></p>';
				}
				break;
			case 'secret':
				$saved = '' !== (string) $value;
				echo '<input type="password" class="regular-text" autocomplete="new-password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" placeholder="' . esc_attr( $saved ? __( 'Saved - type a new one to change it', 'hexaaddons' ) : $ph ) . '">';
				if ( $saved ) {
					echo ' <label><input type="checkbox" name="hxa[' . esc_attr( $key ) . '__clear]" value="1"> ' . esc_html__( 'Remove', 'hexaaddons' ) . '</label>';
				}
				break;
			case 'color':
				$own = '' !== (string) $value ? (string) $value : ( '' !== $from ? $from : (string) self::fallback_value( $field ) );
				echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $own ) . '"' . ( $site ? ' data-hxa-own-colour' : '' ) . '>';
				if ( $site ) {
					echo ' <label><input type="checkbox" name="hxa[' . esc_attr( $key ) . '__site]" value="1"' . checked( '' === (string) $value, true, false ) . '> ' . esc_html__( 'Colour of the site', 'hexaaddons' ) . '</label>';
				}
				break;
			default:
				$types = array( 'number' => 'number', 'url' => 'url', 'email' => 'email', 'datetime' => 'datetime-local' );
				$type  = $types[ $field['type'] ] ?? 'text';
				$attrs = '';
				foreach ( array( 'min', 'max' ) as $a ) {
					$attrs .= isset( $field[ $a ] ) ? ' ' . $a . '="' . esc_attr( (string) $field[ $a ] ) . '"' : '';
				}
				echo '<input type="' . esc_attr( $type ) . '" class="' . ( 'text' === $type || 'url' === $type || 'email' === $type ? 'regular-text' : '' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $ph ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs escaped above.
		}
	}
}
