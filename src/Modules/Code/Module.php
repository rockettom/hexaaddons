<?php
namespace HexaAddOns\Modules\Code;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Code in the header and footer (Free): tags, scripts and CSS of the whole site; some can wait for the cookie consent. */
final class Module extends \HexaAddOns\Module {

	public function slug(): string {
		return 'code';
	}

	public function title(): string {
		return __( 'Code in the header and footer', 'hexaaddons' );
	}

	public function description(): string {
		return __( 'A place for Google Analytics, Meta Pixel, verification tags, chat scripts and your own CSS. Statistics and marketing code can wait for the consent given in the cookie banner. PHP is never run.', 'hexaaddons' );
	}

	public function options_help(): string {
		return __( 'Paste the code exactly as you got it, with its <script> or <meta> tags. Only people who may use unfiltered HTML (administrators) can change it. The code runs on the whole site, so paste only code you trust.', 'hexaaddons' );
	}

	public function options(): array {
		return array(
			'h_wait'      => array( 'type' => 'heading', 'label' => __( 'After consent', 'hexaaddons' ), 'help' => __( 'Runs only after the visitor agrees to this category in the cookie banner.', 'hexaaddons' ) ),
			'stats'       => array( 'type' => 'code', 'label' => __( 'Statistics', 'hexaaddons' ), 'placeholder' => '<script>...</script>', 'help' => __( 'Google Analytics, Clarity, Hotjar...', 'hexaaddons' ) ),
			'marketing'   => array( 'type' => 'code', 'label' => __( 'Marketing', 'hexaaddons' ), 'placeholder' => '<script>...</script>', 'help' => __( 'Meta Pixel, Google Ads, TikTok...', 'hexaaddons' ) ),
			'h_always'    => array( 'type' => 'heading', 'label' => __( 'Always', 'hexaaddons' ), 'help' => __( 'Runs for every visitor. Do not put tracking code here.', 'hexaaddons' ) ),
			'head'        => array( 'type' => 'code', 'label' => __( 'In the header (before </head>)', 'hexaaddons' ), 'placeholder' => '<meta name="google-site-verification" content="...">' ),
			'body'        => array( 'type' => 'code', 'label' => __( 'At the start of the page (after <body>)', 'hexaaddons' ), 'rows' => 4 ),
			'footer'      => array( 'type' => 'code', 'label' => __( 'In the footer (before </body>)', 'hexaaddons' ) ),
			'h_css'       => array( 'type' => 'heading', 'label' => __( 'Own CSS', 'hexaaddons' ) ),
			'css'         => array( 'type' => 'code', 'label' => 'CSS', 'placeholder' => '.my-class { color: #1d4ed8; }', 'help' => __( 'Without <style> tags.', 'hexaaddons' ), 'rows' => 8 ),
			'h_who'       => array( 'type' => 'heading', 'label' => __( 'For whom', 'hexaaddons' ) ),
			'skip_staff'  => array( 'type' => 'checkbox', 'label' => __( 'Your own visits', 'hexaaddons' ), 'help' => __( 'Do not run the statistics and marketing code for logged-in people who edit the site', 'hexaaddons' ), 'default' => true ),
		);
	}

	public function options_saved( array $old, array $new ): void {
		\HexaAddOns\Page_Cache::purge();
	}

	public function init(): void {
		add_action( 'hexa_addons_options_top', array( Output::class, 'status' ) );
		if ( ! is_admin() && array_filter( array_diff_key( Options::stored( 'code' ), array( 'skip_staff' => 1 ) ) ) ) {
			Output::init();
		}
	}
}
