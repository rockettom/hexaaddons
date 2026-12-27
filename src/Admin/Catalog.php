<?php
namespace HexaAddOns\Admin;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Module;
use HexaAddOns\Modules;

/**
 * How modules and widgets are presented: groups of the Modules screen and icons (Lucide, a small file with only these).
 */
final class Catalog {

	/** Groups of the Modules screen; a module that is not listed goes to the last one. */
	private const GROUPS = array(
		'forms'   => array( 'forms', 'formspro', 'formlinks', 'newsletter', 'chat', 'payments', 'donations', 'booking', 'calculator', 'quiz' ),
		'look'    => array( 'headline', 'marquee', 'backgrounds', 'flip', 'lottie', 'darkmode', 'carousel', 'motion' ),
		'content' => array( 'gallery', 'map', 'locator', 'reviews', 'pricelist', 'pdf', 'flipbook', 'audio', 'events', 'signup', 'instagram', 'youtube', 'jobs', 'kb', 'courses', 'tables', 'svg', 'opinions' ),
		'site'    => array( 'header', 'templates', 'loop', 'filters', 'search', 'fields', 'types', 'popups', 'account', 'protect', 'members', 'transfer', 'duplicate', 'tidy', 'folders', 'brand', 'ai', 'agent' ),
		'shop'    => array( 'woo', 'shoplists', 'sidecart', 'swatches', 'labels', 'omnibus', 'wholesale', 'discounts', 'bundles', 'withdrawal', 'orderfields', 'orderpdf', 'tracking', 'extras', 'quote', 'giftcards', 'carts', 'backstock', 'feeds', 'euinfo' ),
		'tools'   => array( 'access', 'login', 'age', 'cookies', 'blocker', 'code', 'smtp', 'maintenance', 'notice', 'scroll', 'share' ),
	);

	private const MODULE_ICONS = array(
		'forms'       => 'mail',
		'formspro'    => 'clipboard-list',
		'formlinks'   => 'webhook',
		'newsletter'  => 'send',
		'chat'        => 'message-circle',
		'payments'    => 'credit-card',
		'booking'     => 'calendar-check',
		'headline'    => 'sparkles',
		'marquee'     => 'move-horizontal',
		'backgrounds' => 'paintbrush',
		'flip'        => 'rotate-3d',
		'lottie'      => 'clapperboard',
		'darkmode'    => 'moon',
		'carousel'    => 'gallery-horizontal',
		'gallery'     => 'layout-dashboard',
		'map'         => 'map-pin',
		'reviews'     => 'message-circle-heart',
		'pricelist'   => 'utensils',
		'pdf'         => 'file-type',
		'audio'       => 'headphones',
		'events'      => 'calendar-days',
		'header'      => 'panel-top',
		'templates'   => 'layout-template',
		'loop'        => 'repeat',
		'filters'     => 'list-filter',
		'search'      => 'text-search',
		'fields'      => 'braces',
		'popups'      => 'app-window',
		'account'     => 'circle-user',
		'transfer'    => 'copy',
		'duplicate'   => 'copy-plus',
		'woo'         => 'shopping-bag',
		'shoplists'   => 'heart',
		'sidecart'    => 'shopping-cart',
		'swatches'    => 'palette',
		'omnibus'     => 'badge-percent',
		'withdrawal'  => 'undo-2',
		'cookies'     => 'cookie',
		'blocker'     => 'shield',
		'code'        => 'code-xml',
		'smtp'        => 'mail-check',
		'maintenance' => 'construction',
		'notice'      => 'megaphone',
		'scroll'      => 'arrow-up',
		'share'       => 'share-2',
		'types'       => 'database',
		'motion'      => 'mouse-pointer-2',
		'protect'     => 'lock',
		'orderfields' => 'clipboard-pen',
		'carts'       => 'shopping-cart',
		'instagram'   => 'images',
		'tables'      => 'table',
		'calculator'  => 'calculator',
		'ai'          => 'wand-sparkles',
		'svg'         => 'shapes',
		'tidy'        => 'arrow-down-up',
		'euinfo'      => 'shield-check',
		'brand'       => 'briefcase-business',
		'backstock'   => 'bell-ring',
		'opinions'    => 'star',
		'access'      => 'person-arms-spread',
		'flipbook'    => 'book-open',
		'extras'      => 'list-plus',
		'feeds'       => 'rss',
		'agent'       => 'bot',
		'login'       => 'key-round',
		'discounts'   => 'percent',
		'bundles'     => 'package-plus',
		'signup'      => 'ticket',
		'orderpdf'    => 'printer',
		'labels'      => 'tag',
		'tracking'    => 'package-search',
		'donations'   => 'hand-heart',
		'folders'     => 'folder-tree',
		'locator'     => 'map-pinned',
		'members'     => 'id-card',
		'youtube'     => 'circle-play',
		'quote'       => 'file-pen-line',
		'jobs'        => 'briefcase-business',
		'giftcards'   => 'gift',
		'quiz'        => 'list-checks',
		'age'         => 'cake',
		'wholesale'   => 'warehouse',
		'kb'          => 'library',
		'courses'     => 'graduation-cap',
	);

	private const WIDGET_ICONS = array(
		'hxa/contact-form'       => 'mail',
		'hxa/headline'           => 'sparkles',
		'hxa/price-list'         => 'utensils',
		'hxa/share'              => 'share-2',
		'hxa/marquee'            => 'move-horizontal',
		'hxa/pdf'                => 'file-type',
		'hxa/audio'              => 'headphones',
		'hxa/form-pro'           => 'clipboard-list',
		'hxa/newsletter'         => 'send',
		'hxa/loop'               => 'repeat',
		'hxa/post-field'         => 'text-cursor-input',
		'hxa/filters'            => 'list-filter',
		'hxa/live-search'        => 'text-search',
		'hxa/archive-title'      => 'archive',
		'hxa/nav-menu'           => 'menu',
		'hxa/site-logo'          => 'hexagon',
		'hxa/products'           => 'shopping-bag',
		'hxa/product'            => 'shopping-basket',
		'hxa/product-categories' => 'tags',
		'hxa/mini-cart'          => 'shopping-cart',
		'hxa/product-gallery'    => 'gallery-thumbnails',
		'hxa/product-details'    => 'receipt-text',
		'hxa/shop-products'      => 'store',
		'hxa/cart'               => 'shopping-cart',
		'hxa/checkout'           => 'wallet',
		'hxa/purchase'           => 'package-check',
		'hxa/shop-notices'       => 'bell',
		'hxa/gallery'            => 'layout-dashboard',
		'hxa/map'                => 'map-pin',
		'hxa/reviews'            => 'message-circle-heart',
		'hxa/field'              => 'braces',
		'hxa/field-rows'         => 'rows-3',
		'hxa/wishlist'           => 'heart',
		'hxa/compare'            => 'scale',
		'hxa/shop-icon'          => 'badge-check',
		'hxa/product-actions'    => 'square-plus',
		'hxa/shipping-bar'       => 'truck',
		'hxa/flip'               => 'rotate-3d',
		'hxa/lottie'             => 'clapperboard',
		'hxa/events'             => 'calendar-days',
		'hxa/event-details'      => 'ticket',
		'hxa/pay'                => 'credit-card',
		'hxa/dark-switch'        => 'moon',
		'hxa/login'              => 'log-in',
		'hxa/account'            => 'circle-user',
		'hxa/account-link'       => 'user-round',
		'hxa/withdraw'           => 'undo-2',
		'hxa/booking'            => 'calendar-check',
		'hxa/instagram'          => 'images',
		'hxa/data-table'         => 'table',
		'hxa/calculator'         => 'calculator',
		'hxa/product-safety'     => 'shield-check',
		'hxa/stock-alert'        => 'bell-ring',
		'hxa/opinions'           => 'star',
		'hxa/opinion-form'       => 'message-square-plus',
		'hxa/flipbook'           => 'book-open',
		'hxa/bundle'             => 'package-plus',
		'hxa/event-signup'       => 'ticket-check',
		'hxa/fundraiser'         => 'hand-heart',
		'hxa/locator'            => 'map-pinned',
		'hxa/membership'         => 'id-card',
		'hxa/youtube'            => 'circle-play',
		'hxa/quote'              => 'file-pen-line',
		'hxa/jobs'               => 'briefcase-business',
		'hxa/job-form'           => 'briefcase-business',
		'hxa/quiz'               => 'list-checks',
		'hxa/quick-order'        => 'warehouse',
		'hxa/kb'                 => 'library',
		'hxa/courses'            => 'graduation-cap',
	);
	/* end of icons */

	/** @var array<string,string>|null Icon name => inner SVG markup. */
	private static ?array $icons = null;

	/** @return array<string,string> Group => label, in display order. */
	private static function labels(): array {
		return array(
			'forms'   => __( 'Forms and contact', 'hexaaddons' ),
			'look'    => __( 'Look and effects', 'hexaaddons' ),
			'content' => __( 'Content and media', 'hexaaddons' ),
			'site'    => __( 'Building the site', 'hexaaddons' ),
			'shop'    => __( 'Shop', 'hexaaddons' ),
			'tools'   => __( 'Consent and tools', 'hexaaddons' ),
		);
	}

	/** @return array<string,array{label:string,modules:array<string,Module>}> Modules of this build by group. */
	public static function groups(): array {
		$all = Modules::all();
		$out = array();
		foreach ( self::labels() as $group => $label ) {
			$modules = array();
			foreach ( self::GROUPS[ $group ] as $slug ) {
				if ( isset( $all[ $slug ] ) ) {
					$modules[ $slug ] = $all[ $slug ];
					unset( $all[ $slug ] );
				}
			}
			$out[ $group ] = array(
				'label'   => $label,
				'modules' => $modules,
			);
		}
		$out['tools']['modules'] += $all;
		return array_filter( $out, static fn( array $g ): bool => array() !== $g['modules'] );
	}

	private static function markup( string $name ): string {
		if ( null === self::$icons ) {
			$file        = HEXAADDONS_DIR . 'assets/admin/icons.php';
			$data        = is_readable( $file ) ? include $file : array();
			self::$icons = is_array( $data ) ? $data : array();
		}
		return (string) ( self::$icons[ $name ] ?? '' );
	}

	/** Inline SVG of a module's icon (bundled markup, no user input). */
	public static function module_svg( string $slug ): string {
		return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . self::markup( self::MODULE_ICONS[ $slug ] ?? 'sparkles' ) . '</svg>';
	}

	/**
	 * Icons of our widgets in HexaBuilder (1.11.0+).
	 *
	 * @param mixed $shapes Icon so far.
	 * @param mixed $widget HexaBuilder widget.
	 */
	public static function widget_icon( $shapes, $widget ): string {
		$own = $widget instanceof \HexaBuilder\Widgets\Widget_Base ? ( self::WIDGET_ICONS[ $widget->id() ] ?? '' ) : '';
		// HexaBuilder cleans the icon with wp_kses(), which drops the slash of "<path/>"; closing tags stay.
		return '' !== $own ? (string) preg_replace( '~<(\w+)([^<>]*?)\s*/>~', '<$1$2></$1>', self::markup( $own ) ) : (string) $shapes;
	}

	/**
	 * "PRO" label of our widgets on the Widgets screen of HexaBuilder (1.11.0+).
	 *
	 * @param mixed $pro    Label so far.
	 * @param mixed $widget HexaBuilder widget.
	 */
	public static function widget_is_pro( $pro, $widget ): bool {
		$module = $widget instanceof \HexaBuilder\Widgets\Widget_Base ? Modules::by_pack( $widget->pack() ) : null;
		return null === $module ? (bool) $pro : 'pro' === $module->tier();
	}
}
