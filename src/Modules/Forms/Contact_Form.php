<?php
namespace HexaAddOns\Modules\Forms;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Contact form widget (hxa/contact-form).
 */
final class Contact_Form extends Widget_Base {

	public const TYPES     = array( 'text', 'email', 'tel', 'textarea', 'select', 'checkbox' );
	public const MAX_FIELD = 20;

	public function id(): string {
		return 'hxa/contact-form';
	}

	public function title(): string {
		return __( 'Contact form', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-forms';
	}

	public function assets(): array {
		return array( 'css' => 'form.css', 'js' => 'form.js' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/forms/',
			'url' => HEXAADDONS_URL . 'assets/forms/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		return array(
			'form_name'    => array( 'type' => 'text', 'label' => __( 'Form name (shown in the list of messages)', 'hexaaddons' ), 'default' => __( 'Contact form', 'hexaaddons' ) ),
			'fields'       => array(
				'type'        => 'repeater',
				'label'       => __( 'Fields', 'hexaaddons' ),
				'max_items'   => self::MAX_FIELD,
				'item_fields' => array(
					'label'       => array( 'type' => 'text', 'label' => __( 'Label', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'type'        => array(
						'type'    => 'select',
						'label'   => __( 'Type', 'hexaaddons' ),
						'default' => 'text',
						'options' => array(
							'text'     => __( 'Text', 'hexaaddons' ),
							'email'    => __( 'E-mail', 'hexaaddons' ),
							'tel'      => __( 'Phone', 'hexaaddons' ),
							'textarea' => __( 'Long text', 'hexaaddons' ),
							'select'   => __( 'Drop-down list', 'hexaaddons' ),
							'checkbox' => __( 'Checkbox', 'hexaaddons' ),
						),
					),
					// A select, not a checkbox: repeater items in the HexaBuilder editor take text, select and textarea fields.
					'required'    => array(
						'type'    => 'select',
						'label'   => __( 'Required', 'hexaaddons' ),
						'default' => 'no',
						'options' => array(
							'no'  => __( 'No', 'hexaaddons' ),
							'yes' => __( 'Yes', 'hexaaddons' ),
						),
					),
					'placeholder' => array( 'type' => 'text', 'label' => __( 'Placeholder', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'options'     => array( 'type' => 'textarea', 'label' => __( 'Options of a drop-down list (one per line)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'width'       => array(
						'type'    => 'select',
						'label'   => __( 'Width', 'hexaaddons' ),
						'default' => 'full',
						'options' => array(
							'full' => __( 'Full', 'hexaaddons' ),
							'half' => __( 'Half', 'hexaaddons' ),
						),
					),
				),
				'default'     => array(
					array( 'label' => __( 'Name', 'hexaaddons' ), 'type' => 'text', 'required' => 'yes', 'placeholder' => '', 'options' => '', 'width' => 'half' ),
					array( 'label' => __( 'E-mail', 'hexaaddons' ), 'type' => 'email', 'required' => 'yes', 'placeholder' => '', 'options' => '', 'width' => 'half' ),
					array( 'label' => __( 'Message', 'hexaaddons' ), 'type' => 'textarea', 'required' => 'yes', 'placeholder' => '', 'options' => '', 'width' => 'full' ),
				),
			),
			'consent'      => array( 'type' => 'checkbox', 'label' => __( 'Consent checkbox (with a link to the privacy policy)', 'hexaaddons' ), 'default' => true ),
			'consent_text' => array( 'type' => 'text', 'label' => __( 'Consent text', 'hexaaddons' ), 'default' => __( 'I agree to the processing of my data to answer my message.', 'hexaaddons' ), 'translatable' => true ),
			'submit_label' => array( 'type' => 'text', 'label' => __( 'Button text', 'hexaaddons' ), 'default' => __( 'Send message', 'hexaaddons' ), 'translatable' => true ),
			'success'      => array( 'type' => 'textarea', 'label' => __( 'Message after sending', 'hexaaddons' ), 'default' => __( 'Thank you! Your message has been sent.', 'hexaaddons' ), 'translatable' => true ),
			'recipient'    => array( 'type' => 'text', 'label' => __( 'Send to e-mail (empty: site admin e-mail). A new address works once an administrator has saved the page', 'hexaaddons' ), 'default' => '' ),
			'subject'      => array( 'type' => 'text', 'label' => __( 'E-mail subject', 'hexaaddons' ), 'default' => __( 'New message from the website', 'hexaaddons' ) ),
			'redirect'     => array( 'type' => 'url', 'label' => __( 'After sending go to (optional)', 'hexaaddons' ), 'default' => '' ),
			'save_entries' => array( 'type' => 'checkbox', 'label' => __( 'Save messages in the admin', 'hexaaddons' ), 'default' => true ),
		);
	}

	/**
	 * Settings used to check and deliver a message (kept on the server by Store).
	 *
	 * @param array<string,mixed> $data Sanitized widget data.
	 * @return array<string,mixed>
	 */
	public static function config( array $data ): array {
		$fields = array();
		foreach ( array_values( (array) ( $data['fields'] ?? array() ) ) as $i => $f ) {
			if ( $i >= self::MAX_FIELD || ! is_array( $f ) ) {
				break;
			}
			$label = trim( (string) ( $f['label'] ?? '' ) );
			$type  = in_array( $f['type'] ?? '', self::TYPES, true ) ? (string) $f['type'] : 'text';
			$opts  = array();
			if ( 'select' === $type ) {
				$opts = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) ( $f['options'] ?? '' ) ) ?: array() ), 'strlen' ) );
			}
			$fields[] = array(
				'name'        => 'f' . ( $i + 1 ),
				'label'       => '' !== $label ? $label : sprintf( /* translators: %d: field number */ __( 'Field %d', 'hexaaddons' ), $i + 1 ),
				'type'        => $type,
				'required'    => in_array( $f['required'] ?? '', array( 'yes', true, 1, '1' ), true ),
				'placeholder' => (string) ( $f['placeholder'] ?? '' ),
				'options'     => $opts,
				'width'       => 'half' === ( $f['width'] ?? '' ) ? 'half' : 'full',
			);
		}
		$recipient = trim( (string) ( $data['recipient'] ?? '' ) );
		return array(
			'name'      => trim( (string) ( $data['form_name'] ?? '' ) ),
			'fields'    => $fields,
			'consent'   => ! empty( $data['consent'] ),
			'recipient' => is_email( $recipient ) ? $recipient : '',
			'subject'   => trim( (string) ( $data['subject'] ?? '' ) ),
			'success'   => (string) ( $data['success'] ?? '' ),
			'redirect'  => (string) ( $data['redirect'] ?? '' ),
			'save'      => ! empty( $data['save_entries'] ),
		);
	}

	public function render( array $data, string $class ): string {
		$config  = self::config( $data );
		$preview = str_contains( $class, 'hxb-preview' );
		if ( array() === $config['fields'] ) {
			return $preview ? '<div class="hxa-form hxa-form--empty"><p>' . esc_html__( 'Add at least one field.', 'hexaaddons' ) . '</p></div>' : '';
		}
		$key = $preview ? str_repeat( '0', 20 ) : Store::remember( $config );
		$uid = 'hxa-' . substr( $key, 0, 6 ) . '-' . sanitize_html_class( str_replace( 'hxb-', '', $class ) );

		$out  = '<div class="' . esc_attr( $this->classes( 'hxa-form', $class ) ) . '">';
		$out .= self::open_html( $key );
		$out .= '<div class="hxa-form__grid">';
		foreach ( $config['fields'] as $f ) {
			$out .= self::field_html( $f, $uid );
		}
		if ( $config['consent'] ) {
			$out .= self::consent_html( trim( (string) ( $data['consent_text'] ?? '' ) ), $uid );
		}
		$out .= '</div>';
		$label = trim( (string) ( $data['submit_label'] ?? '' ) );
		/**
		 * Something to show above the button of every form, for example a captcha.
		 *
		 * @param string $html Markup, empty at first.
		 */
		$out  .= (string) apply_filters( 'hexa_addons_form_extra_html', '' );
		$out  .= '<div class="hxa-form__actions"><button type="submit" class="hxa-form__submit">' . esc_html( '' !== $label ? $label : __( 'Send message', 'hexaaddons' ) ) . '</button></div>';
		$out  .= self::close_html( $key, (string) $config['success'] );
		return $out . '</div>';
	}

	/** Consent checkbox with a link to the privacy policy. */
	public static function consent_html( string $text, string $uid ): string {
		$privacy = get_privacy_policy_url();
		$out     = '<div class="hxa-form__field hxa-form__field--full hxa-form__field--checkbox"><label for="' . esc_attr( $uid . '-consent' ) . '">';
		$out    .= '<input type="checkbox" id="' . esc_attr( $uid . '-consent' ) . '" name="hxa_consent" value="1" required> ';
		$out    .= '<span>' . esc_html( '' !== $text ? $text : __( 'I agree to the processing of my data to answer my message.', 'hexaaddons' ) ) . '</span>';
		if ( '' !== $privacy ) {
			$out .= ' <a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'hexaaddons' ) . '</a>';
		}
		return $out . ' <span class="hxa-form__req" aria-hidden="true">*</span></label></div>';
	}

	/** Start of a form: opening tag, hidden fields and the honeypot. $attrs is escaped HTML. */
	public static function open_html( string $key, string $attrs = '' ): string {
		$out  = '<form class="hxa-form__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-hxa-form data-hxa-error="' . esc_attr__( 'The message could not be sent. Please try again.', 'hexaaddons' ) . '"' . $attrs . '>';
		$out .= '<input type="hidden" name="action" value="hexa_addons_form">';
		$out .= '<input type="hidden" name="hxa_key" value="' . esc_attr( $key ) . '">';
		$out .= '<input type="hidden" name="hxa_e" value="">';
		// Honeypot: hidden from people (and screen readers), filled in by many bots.
		return $out . '<div class="hxa-form__hp" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'hexaaddons' ) . ' <input type="text" name="hxa_website" value="" tabindex="-1" autocomplete="off"></label></div>';
	}

	/** End of a form: status line, note for browsers without JavaScript, results shown after a submission without it. */
	public static function close_html( string $key, string $success ): string {
		$success = trim( $success );
		$out     = '<div class="hxa-form__status" role="status" aria-live="polite"></div>';
		$out    .= '<noscript><p class="hxa-form__noscript">' . esc_html__( 'Please enable JavaScript to send this form.', 'hexaaddons' ) . '</p></noscript>';
		$out    .= '</form>';
		// Result after a submission without JavaScript (the page comes back with #hxa-sent-<key> / #hxa-error-<key>).
		$out .= '<p class="hxa-form__result hxa-form__result--ok" id="hxa-sent-' . esc_attr( $key ) . '">' . esc_html( '' !== $success ? $success : __( 'Thank you! Your message has been sent.', 'hexaaddons' ) ) . '</p>';
		return $out . '<p class="hxa-form__result hxa-form__result--error" id="hxa-error-' . esc_attr( $key ) . '">' . esc_html__( 'The message could not be sent. Please try again.', 'hexaaddons' ) . '</p>';
	}

	/** @param array<string,mixed> $f Field from config(). */
	public static function field_html( array $f, string $uid ): string {
		$id   = $uid . '-' . $f['name'];
		$name = 'hxa_f[' . $f['name'] . ']';
		$req  = $f['required'] ? ' required' : '';
		$star = $f['required'] ? ' <span class="hxa-form__req" aria-hidden="true">*</span>' : '';
		$ph   = '' !== $f['placeholder'] ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
		$cls  = 'hxa-form__field hxa-form__field--' . $f['width'] . ' hxa-form__field--' . $f['type'];

		if ( 'checkbox' === $f['type'] ) {
			return '<div class="' . esc_attr( $cls ) . '" data-hxa-field="' . esc_attr( $f['name'] ) . '"><label for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . $req . '> <span>' . esc_html( $f['label'] ) . '</span>' . $star . '</label></div>';
		}
		$html = '<div class="' . esc_attr( $cls ) . '" data-hxa-field="' . esc_attr( $f['name'] ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . $star . '</label>';
		if ( 'textarea' === $f['type'] ) {
			$html .= '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="5" maxlength="5000"' . $req . $ph . '></textarea>';
		} elseif ( 'select' === $f['type'] ) {
			$html .= '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req . '>';
			$html .= '<option value="">' . esc_html( '' !== $f['placeholder'] ? $f['placeholder'] : __( '- choose -', 'hexaaddons' ) ) . '</option>';
			foreach ( $f['options'] as $o ) {
				$html .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
			}
			$html .= '</select>';
		} else {
			$auto  = array( 'email' => 'email', 'tel' => 'tel' )[ $f['type'] ] ?? '';
			$html .= '<input type="' . esc_attr( $f['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" maxlength="500"' . ( '' !== $auto ? ' autocomplete="' . $auto . '"' : '' ) . $req . $ph . '>';
		}
		return $html . '</div>';
	}
}
