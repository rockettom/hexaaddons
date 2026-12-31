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
		'shop'    => array( 'woo', 'shoplists', 'sidecart', 'swatches', 'labels', 'omnibus', 'wholesale', 'discounts', 'bundles', 'withdrawal', 'orderfields', 'orderpdf', 'tracking', 'extras', 'quote', 'giftcards', 'carts', 'backstock', 'feeds', 'euinfo', 'rates', 'vies', 'invoices', 'pickup', 'p24' ),
		'tools'   => array( 'access', 'login', 'age', 'cookies', 'blocker', 'code', 'smtp', 'maintenance', 'notice', 'scroll', 'share', 'captcha', 'gsignin', 'activity', 'legal', 'toolbar' ),
	);

	/** Lists a module has in the dashboard: content types, or a page. Templates have a column of their own (Pro\Tabs). */
	public const LISTS = array(
		'forms'      => array( 'hexa_form_entry' ),
		'payments'   => array( 'hexa_payment' ),
		'donations'  => array( 'hexa_drive' ),
		'booking'    => array( 'hexa_booking', 'hexa_service', 'hexa_staff' ),
		'quiz'       => array( 'hexa_quiz', 'hexa_quiz_lead' ),
		'events'     => array( 'hexa_event' ),
		'signup'     => array( 'hexa_signup' ),
		'jobs'       => array( 'hexa_job' ),
		'kb'         => array( 'hexa_doc' ),
		'courses'    => array( 'hexa_course', 'hexa_lesson' ),
		'locator'    => array( 'hexa_spot' ),
		'opinions'   => array( 'hexa_opinion' ),
		'types'      => array( 'hexa_type' ),
		'members'    => array( 'hexa_plan', 'hexa-addons-members' ),
		'extras'     => array( 'hexa_extras' ),
		'discounts'  => array( 'hexa_discount' ),
		'bundles'    => array( 'hexa_bundle' ),
		'wholesale'  => array( 'hexa_wholesale' ),
		'giftcards'  => array( 'hexa_giftcard' ),
		'quote'      => array( 'hexa_quote' ),
		'carts'      => array( 'hexa_cart' ),
		'backstock'  => array( 'hexa_backstock' ),
		'withdrawal' => array( 'hexa_withdrawal' ),
		'activity'   => array( 'hexa-addons-activity' ),
	);

	/** Name of a screen of a module that is not a list of a content type. */
	public static function page_label( string $page ): string {
		$names = array(
			'hexa-addons-members'  => __( 'Members', 'hexaaddons' ),
			'hexa-addons-activity' => __( 'Activity log', 'hexaaddons' ),
		);
		return $names[ $page ] ?? $page;
	}

	/** Lists where "pending" means that somebody waits for an answer: the menu shows how many. */
	public const WAITING = array( 'hexa_booking', 'hexa_quote', 'hexa_withdrawal', 'hexa_opinion' );

	/** Related modules that share one item of the menu; their screens are its tabs. */
	private const HUBS = array(
		'forms'     => array( 'forms', 'formspro', 'formlinks', 'newsletter' ),
		'payments'  => array( 'payments', 'donations', 'p24' ),
		'prices'    => array( 'discounts', 'wholesale', 'omnibus', 'rates' ),
		'cart'      => array( 'sidecart', 'orderfields', 'carts', 'vies', 'pickup' ),
		'orders'    => array( 'withdrawal', 'orderpdf', 'tracking', 'invoices' ),
		'events'    => array( 'events', 'signup' ),
		'opinions'  => array( 'opinions', 'reviews' ),
		'social'    => array( 'instagram', 'youtube' ),
		'map'       => array( 'locator', 'map' ),
		'types'     => array( 'types', 'fields' ),
		'members'   => array( 'members', 'protect' ),
		'login'     => array( 'account', 'login', 'gsignin', 'captcha' ),
		'files'     => array( 'folders', 'svg', 'tidy' ),
		'ai'        => array( 'ai', 'agent' ),
		'cookies'   => array( 'cookies', 'blocker' ),
	);

	/** @return array{label:string,modules:string[]}|null Group of related modules a module belongs to. */
	public static function hub( string $slug ): ?array {
		$labels = array(
			'forms'    => __( 'Forms', 'hexaaddons' ),
			'payments' => __( 'Payments and fundraisers', 'hexaaddons' ),
			'prices'   => __( 'Prices and discounts', 'hexaaddons' ),
			'cart'     => __( 'Cart and checkout', 'hexaaddons' ),
			'orders'   => __( 'Orders', 'hexaaddons' ),
			'events'   => __( 'Events', 'hexaaddons' ),
			'opinions' => __( 'Reviews', 'hexaaddons' ),
			'social'   => __( 'Instagram and YouTube', 'hexaaddons' ),
			'map'      => __( 'Map and shop finder', 'hexaaddons' ),
			'types'    => __( 'Content types and fields', 'hexaaddons' ),
			'members'  => __( 'Access and membership', 'hexaaddons' ),
			'login'    => __( 'Login and account', 'hexaaddons' ),
			'files'    => __( 'Media and files', 'hexaaddons' ),
			'ai'       => __( 'AI', 'hexaaddons' ),
			'cookies'  => __( 'Cookie consent', 'hexaaddons' ),
		);
		foreach ( self::HUBS as $key => $slugs ) {
			if ( in_array( $slug, $slugs, true ) ) {
				$on = array_values( array_filter( $slugs, array( Modules::class, 'enabled' ) ) );
				return array( 'label' => $labels[ $key ], 'modules' => $on ? $on : array( $slug ) );
			}
		}
		return null;
	}

	/** What a widget is for, where the description of its module says too little. */
	public static function widget_text( string $id ): string {
		$texts = array(
			'hxa/access-toolbar'     => __( 'A panel for visitors: bigger text, high contrast, underlined links, a readable font and stopped animations.', 'hexaaddons' ),
			'hxa/rates'              => __( 'A table of exchange rates of the National Bank of Poland for the currencies you choose.', 'hexaaddons' ),
			'hxa/loop'               => __( 'A list, grid or strip of posts, products or your own content, with cards you design yourself.', 'hexaaddons' ),
			'hxa/post-field'         => __( 'One piece of data of the entry in a card or a template: title, date, picture, excerpt, price.', 'hexaaddons' ),
			'hxa/archive-title'      => __( 'The name of the category, tag or search in the template of a list.', 'hexaaddons' ),
			'hxa/nav-menu'           => __( 'The menu of the site, with submenus, mega menu panels and a button on phones.', 'hexaaddons' ),
			'hxa/site-logo'          => __( 'The logo of the site with a link to the home page.', 'hexaaddons' ),
			'hxa/products'           => __( 'A list of products: newest, on sale, bestsellers or from chosen categories.', 'hexaaddons' ),
			'hxa/product'            => __( 'One chosen product with its photo, price and button.', 'hexaaddons' ),
			'hxa/product-categories' => __( 'Categories of the shop as tiles with pictures.', 'hexaaddons' ),
			'hxa/mini-cart'          => __( 'The icon of the cart with the number of products. Good for the header.', 'hexaaddons' ),
			'hxa/product-gallery'    => __( 'Photos of the product in the template of a product page.', 'hexaaddons' ),
			'hxa/product-details'    => __( 'Price, description, stock, button and tabs in the template of a product page.', 'hexaaddons' ),
			'hxa/shop-products'      => __( 'The list of products in the template of the shop and its categories.', 'hexaaddons' ),
			'hxa/cart'               => __( 'The cart, for your own cart page.', 'hexaaddons' ),
			'hxa/checkout'           => __( 'The checkout form, for your own checkout page.', 'hexaaddons' ),
			'hxa/purchase'           => __( 'The summary of the order on the page after a purchase.', 'hexaaddons' ),
			'hxa/shop-notices'       => __( 'The place where the shop shows its messages, for example "Added to the cart".', 'hexaaddons' ),
			'hxa/field'              => __( 'One custom field from ACF, Meta Box or your own content types.', 'hexaaddons' ),
			'hxa/field-rows'         => __( 'Rows of a repeated field, shown as a list or a table.', 'hexaaddons' ),
			'hxa/wishlist'           => __( 'The list of products the customer has saved for later.', 'hexaaddons' ),
			'hxa/compare'            => __( 'A table that compares the products the customer has chosen.', 'hexaaddons' ),
			'hxa/shop-icon'          => __( 'An icon of the wish list or the comparison with a number. Good for the header.', 'hexaaddons' ),
			'hxa/product-actions'    => __( 'Buttons "Add to the wish list", "Compare" and "Quick view" next to a product.', 'hexaaddons' ),
			'hxa/shipping-bar'       => __( 'Shows how much is missing to free shipping.', 'hexaaddons' ),
			'hxa/events'             => __( 'Events as a calendar, a list or cards.', 'hexaaddons' ),
			'hxa/event-details'      => __( 'Date, place and price of the event on its page.', 'hexaaddons' ),
			'hxa/login'              => __( 'Forms for logging in, signing up and a forgotten password.', 'hexaaddons' ),
			'hxa/account'            => __( 'The account of a customer: details, orders, bookings and downloads.', 'hexaaddons' ),
			'hxa/account-link'       => __( 'A "Log in" link that changes to the name of the customer. Good for the header.', 'hexaaddons' ),
			'hxa/opinions'           => __( 'Shows the reviews you have approved.', 'hexaaddons' ),
			'hxa/opinion-form'       => __( 'A form in which a customer leaves a review.', 'hexaaddons' ),
			'hxa/jobs'               => __( 'The list of open job offers.', 'hexaaddons' ),
			'hxa/job-form'           => __( 'An application form for a job offer.', 'hexaaddons' ),
		);
		return $texts[ $id ] ?? '';
	}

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
		'rates'       => 'coins',
		'vies'        => 'badge-check',
		'invoices'    => 'receipt',
		'pickup'      => 'map-pin',
		'p24'         => 'landmark',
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
		'captcha'     => 'shield-check',
		'gsignin'     => 'user-round-check',
		'activity'    => 'scroll-text',
		'legal'       => 'scale',
		'toolbar'     => 'a-large-small',
		'wholesale'   => 'warehouse',
		'kb'          => 'library',
		'courses'     => 'graduation-cap',
	);

	private const WIDGET_ICONS = array(
		'hxa/contact-form'       => 'mail',
		'hxa/headline'           => 'sparkles',
		'hxa/price-list'         => 'utensils',
		'hxa/share'              => 'share-2',
		'hxa/rates'              => 'coins',
		'hxa/access-toolbar'     => 'a-large-small',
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
