<?php
namespace HexaAddOns\Modules\Euinfo;

defined( 'ABSPATH' ) || exit;

/** Product data > EU information. */
final class Editor {

	public static function init(): void {
		add_filter( 'woocommerce_product_data_tabs', array( self::class, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( self::class, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function tab( $tabs ): array {
		return (array) $tabs + array( 'hxa_euinfo' => array( 'label' => __( 'EU information', 'hexaaddons' ), 'target' => 'hxa_euinfo_data', 'class' => array(), 'priority' => 75 ) );
	}

	public static function assets(): void {
		$screen = get_current_screen();
		if ( $screen && 'product' === $screen->id ) {
			wp_enqueue_media();
			wp_enqueue_script( 'hexaaddons-admin', HEXAADDONS_URL . 'assets/admin/admin.js', array(), HEXAADDONS_VERSION, true ); // Choosing a picture.
		}
	}

	public static function panel(): void {
		global $product_object;
		$own = Info::own( $product_object instanceof \WC_Product ? $product_object->get_id() : 0 );
		echo '<div id="hxa_euinfo_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		woocommerce_wp_select( array( 'id' => 'hxa_eu_maker', 'label' => __( 'Producer', 'hexaaddons' ), 'value' => $own['maker'], 'options' => Module::choices( __( 'By the brand, or the default one', 'hexaaddons' ) ) + array( Info::NONE => __( 'Show no producer', 'hexaaddons' ) ), 'desc_tip' => true, 'description' => __( 'The list is in HexaAddOns > Modules > Product information required in the EU.', 'hexaaddons' ) ) );
		woocommerce_wp_text_input( array( 'id' => 'hxa_eu_model', 'label' => __( 'Product identifier', 'hexaaddons' ), 'value' => $own['model'], 'desc_tip' => true, 'description' => __( 'Type, model, batch or serial number. Empty: the SKU.', 'hexaaddons' ) ) );
		woocommerce_wp_textarea_input( array( 'id' => 'hxa_eu_warnings', 'label' => __( 'Warnings', 'hexaaddons' ), 'value' => $own['warnings'], 'rows' => 4, 'style' => 'height:auto', 'desc_tip' => true, 'description' => __( 'Warnings and safety information from the packaging or the manual, in the language of the customer.', 'hexaaddons' ) ) );
		woocommerce_wp_text_input( array( 'id' => 'hxa_eu_file', 'label' => __( 'Address of a file', 'hexaaddons' ), 'value' => $own['file'], 'placeholder' => 'https://', 'desc_tip' => true, 'description' => __( 'For example a PDF with the manual or the safety information.', 'hexaaddons' ) ) );
		echo '</div><div class="options_group">';
		$src = (string) wp_get_attachment_image_url( (int) $own['label'], 'medium' );
		echo '<p class="form-field"><label for="hxa_eu_label">' . esc_html__( 'GARAN label', 'hexaaddons' ) . '</label><span data-hxa-image data-title="' . esc_attr__( 'GARAN label', 'hexaaddons' ) . '"><input type="hidden" name="hxa_eu_label" value="' . esc_attr( (string) ( $own['label'] ?: '' ) ) . '"><img alt="" src="' . esc_url( $src ) . '" style="display:' . ( '' === $src ? 'none' : 'block' ) . ';max-width:160px;margin-bottom:8px"><button type="button" class="button" id="hxa_eu_label" data-choose>' . esc_html__( 'Choose a picture', 'hexaaddons' ) . '</button> <button type="button" class="button-link button-link-delete" data-remove' . ( $own['label'] ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'hexaaddons' ) . '</button></span></p>';
		woocommerce_wp_text_input( array( 'id' => 'hxa_eu_years', 'label' => __( 'Years of the guarantee', 'hexaaddons' ), 'value' => $own['years'] ?: '', 'type' => 'number', 'custom_attributes' => array( 'min' => 0, 'max' => 99 ), 'desc_tip' => true, 'description' => __( 'The number on the label, read aloud to people who do not see the picture.', 'hexaaddons' ) ) );
		echo '</div></div>';
	}

	/** @param \WC_Product $product */
	public static function save( $product ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce before this hook.
		if ( ! isset( $_POST['hxa_eu_maker'] ) ) {
			return;
		}
		$text  = static fn( string $k ): string => isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) ) : '';
		$label = absint( $_POST['hxa_eu_label'] ?? 0 );
		// phpcs:enable
		$own = array_filter(
			array(
				'maker'    => array_key_exists( $text( 'hxa_eu_maker' ), Module::choices( '' ) + array( Info::NONE => '' ) ) ? $text( 'hxa_eu_maker' ) : '',
				'model'    => sanitize_text_field( $text( 'hxa_eu_model' ) ),
				'warnings' => $text( 'hxa_eu_warnings' ),
				'file'     => esc_url_raw( $text( 'hxa_eu_file' ), array( 'http', 'https' ) ),
				'label'    => 'attachment' === get_post_type( $label ) ? $label : 0,
				'years'    => min( 99, absint( $text( 'hxa_eu_years' ) ) ),
			)
		);
		$own ? $product->update_meta_data( Info::META, $own ) : $product->delete_meta_data( Info::META );
	}
}
