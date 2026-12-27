<?php
namespace HexaAddOns\Modules\Tidy;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Tidy dashboard (Free): own order of posts and pages, a new file under the old address, comments switched off. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'tidy';
	}

	public function title(): string {
		return __( 'Order, files and comments', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'Three everyday tools: put posts and pages in your own order by dragging them in the list, replace a picture or document without changing its address, and switch comments off on the whole site.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'The order is set in the list itself, for example under Pages: drag a row by the handle at its side, or focus the handle and use the up and down arrow keys. "Replace the file" is in the media library, in the details of a file.', 'hexaaddons' );
	}

	public function options(): array {
		$out = array( 'order' => array( 'type' => 'heading', 'label' => __( 'Own order', 'hexaaddons' ), 'help' => __( 'The site shows posts in this order in the blog, categories and archives, unless a widget has its own sorting. New ones are added at the top. The links to the previous and next post still follow the dates.', 'hexaaddons' ) ) );
		foreach ( Order::types() as $type => $label ) {
			$out[ 'o_' . $type ] = array( 'type' => 'checkbox', 'label' => $label, 'help' => __( 'Set the order by dragging', 'hexaaddons' ) );
		}
		return $out + array(
			'files'      => array( 'type' => 'heading', 'label' => __( 'Media and comments', 'hexaaddons' ) ),
			'replace'    => array( 'type' => 'checkbox', 'label' => __( 'Files', 'hexaaddons' ), 'default' => true, 'help' => __( 'Show "Replace the file" in the media library', 'hexaaddons' ) ),
			'nocomments' => array( 'type' => 'checkbox', 'label' => __( 'Comments', 'hexaaddons' ), 'help' => __( 'Switch comments off on the whole site and hide the existing ones. Nothing is deleted; product reviews in WooCommerce keep working.', 'hexaaddons' ) ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		$set = Options::stored( 'tidy' );
		Order::init();
		if ( is_admin() && ( $set['replace'] ?? true ) ) {
			Replace::init();
		}
		if ( ! empty( $set['nocomments'] ) ) {
			Comments::init();
		}
	}
}
