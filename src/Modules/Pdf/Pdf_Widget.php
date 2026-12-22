<?php
namespace HexaAddOns\Modules\Pdf;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * PDF viewer (hxa/pdf). The page holds a link to the file; pdf.js in the plugin draws the pages when the visitor
 * gets to them. Without the script the link stays.
 */
final class Pdf_Widget extends Widget_Base {

	public function id(): string {
		return 'hxa/pdf';
	}

	public function title(): string {
		return __( 'PDF file', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-pdf';
	}

	public function assets(): array {
		return array( 'css' => 'pdf.css', 'js' => 'pdf.js' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/pdf/',
			'url' => HEXAADDONS_URL . 'assets/pdf/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		return array(
			'url'      => array( 'type' => 'url', 'media' => array( 'application/pdf' ), 'label' => __( 'PDF file', 'hexaaddons' ), 'default' => '' ),
			'name'     => array( 'type' => 'text', 'label' => __( 'Title (empty: from the file)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
			'view'     => array( 'type' => 'select', 'label' => __( 'Show', 'hexaaddons' ), 'default' => 'scroll', 'options' => array( 'scroll' => __( 'All pages, scrolled in a box', 'hexaaddons' ), 'page' => __( 'One page at a time', 'hexaaddons' ), 'full' => __( 'All pages one below another', 'hexaaddons' ), 'link' => __( 'Only a button that opens the file full screen', 'hexaaddons' ) ) ),
			'height'   => array( 'type' => 'select', 'label' => __( 'Height of the box', 'hexaaddons' ), 'default' => '640', 'options' => array( '400' => '400 px', '520' => '520 px', '640' => '640 px', '800' => '800 px', '90vh' => __( 'Height of the screen', 'hexaaddons' ) ), 'show_if' => array( 'view' => 'scroll' ) ),
			'start'    => array( 'type' => 'text', 'label' => __( 'First page to show', 'hexaaddons' ), 'default' => '1', 'show_if' => array( 'view' => array( 'scroll', 'page' ) ) ),
			'load'     => array( 'type' => 'select', 'label' => __( 'Load the file', 'hexaaddons' ), 'default' => 'view', 'options' => array( 'view' => __( 'When the visitor gets to it', 'hexaaddons' ), 'click' => __( 'After a click (saves data)', 'hexaaddons' ) ), 'show_if' => array( 'view' => array( 'scroll', 'page', 'full' ) ) ),
			'download' => array( 'type' => 'checkbox', 'label' => __( 'Download button', 'hexaaddons' ), 'default' => true ),
		);
	}

	private static function pick( array $data, string $key, array $allowed ): string {
		$value = (string) ( $data[ $key ] ?? '' );
		return in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}

	public function render( array $data, string $class ): string {
		$url  = trim( (string) ( $data['url'] ?? '' ) );
		$id   = '' !== $url && str_starts_with( (string) preg_replace( '#^https?:#', '', $url ), (string) preg_replace( '#^https?:#', '', (string) wp_upload_dir()['baseurl'] ) ) ? attachment_url_to_postid( $url ) : 0;
		$edit = str_contains( $class, 'hxb-preview' );
		if ( '' === $url ) {
			return $edit ? '<div class="' . esc_attr( $class ) . '"><p>' . esc_html__( 'Choose a PDF file.', 'hexaaddons' ) . '</p></div>' : '';
		}
		$name = trim( (string) ( $data['name'] ?? '' ) );
		if ( '' === $name ) {
			$name = $id > 0 ? wp_strip_all_tags( get_the_title( $id ) ) : urldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		}
		$view = self::pick( $data, 'view', array( 'scroll', 'page', 'full', 'link' ) );
		$file = $id > 0 ? (string) get_attached_file( $id ) : '';
		$size = '' !== $file && is_file( $file ) ? ' <span class="hxa-pdf__size">(PDF, ' . esc_html( (string) size_format( (int) filesize( $file ) ) ) . ')</span>' : ' <span class="hxa-pdf__size">(PDF)</span>';
		$text = array(
			'prev'   => __( 'Previous page', 'hexaaddons' ),
			'next'   => __( 'Next page', 'hexaaddons' ),
			/* translators: %s: number of pages */
			'of'     => __( 'of %s', 'hexaaddons' ),
			'page'   => __( 'Page', 'hexaaddons' ),
			'in'     => __( 'Zoom in', 'hexaaddons' ),
			'out'    => __( 'Zoom out', 'hexaaddons' ),
			'full'   => __( 'Full screen', 'hexaaddons' ),
			'exit'   => __( 'Close', 'hexaaddons' ),
			'save'   => __( 'Download', 'hexaaddons' ),
			'wait'   => __( 'Loading...', 'hexaaddons' ),
			'error'  => __( 'The file could not be shown here. Open it with the link.', 'hexaaddons' ),
			'secret' => __( 'This file is protected with a password. Open it with the link.', 'hexaaddons' ),
		);
		$height = self::pick( $data, 'height', array( '640', '400', '520', '800', '90vh' ) );
		$attrs  = ' data-hxa-pdf="' . $view . '" data-lib="' . esc_url( HEXAADDONS_URL . 'assets/pdf/pdfjs/' ) . '" data-ver="' . esc_attr( HEXAADDONS_VERSION ) . '" data-start="' . max( 1, (int) ( $data['start'] ?? 1 ) ) . '" data-load="' . self::pick( $data, 'load', array( 'view', 'click' ) ) . '"' . ( empty( $data['download'] ) ? '' : ' data-save' ) . ' data-text="' . esc_attr( (string) wp_json_encode( $text ) ) . '"';
		$icon   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M6 2.5h8l5 5v14H6zM14 2.5v5h5M9 13h7M9 16.5h5"/></svg>';
		return '<div class="' . esc_attr( $this->classes( 'hxa-pdf', 'hxa-pdf--' . $view, $class ) ) . '" style="--hxa-pdf-h:' . ( '90vh' === $height ? '90vh' : $height . 'px' ) . '"' . $attrs . '>'
			. '<p class="hxa-pdf__open"><a href="' . esc_url( $url ) . '"' . ( $edit ? ' onclick="return false"' : '' ) . '>' . $icon . '<span>' . esc_html( $name ) . $size . '</span></a></p></div>';
	}
}
