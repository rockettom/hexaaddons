<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * Boot: register the enabled modules with HexaBuilder through its extension API.
 */
final class Plugin {

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		if ( is_admin() ) {
			add_action( 'admin_notices', array( self::class, 'dependency_notice' ) );
		}
		if ( ! Bridge::available() ) {
			return;
		}

		add_filter( 'hexa_register_widgets', array( self::class, 'register_widgets' ) );
		add_filter( 'hexa_can_edit_pack', array( self::class, 'can_edit_pack' ), 10, 2 );
		add_filter( 'hexa_pack_label', array( self::class, 'pack_label' ), 10, 2 );
		add_filter( 'hexa_widget_group', array( self::class, 'widget_group' ), 10, 2 );
		// A page's stylesheet includes the CSS of our widgets: rebuild it when HexaAddOns is updated.
		add_filter( 'hexa_css_stamp', array( self::class, 'css_stamp' ) );
		add_filter( 'hexa_products', array( self::class, 'product' ) );

		foreach ( Modules::enabled_modules() as $module ) {
			$module->init();
		}
		Admin\App_Menu::init(); // the HexaApp menu is in the top bar of the site too.
		if ( is_admin() ) {
			add_filter( 'hexa_widget_icon', array( Admin\Catalog::class, 'widget_icon' ), 10, 2 );
			add_filter( 'hexa_widget_is_pro', array( Admin\Catalog::class, 'widget_is_pro' ), 10, 2 );
			Admin\Screen::init();
			Admin\Media_Field::init();
		}
	}

	/**
	 * @param array<int,object> $widgets HexaBuilder widget instances.
	 * @return array<int,object>
	 */
	public static function register_widgets( $widgets ): array {
		$widgets = is_array( $widgets ) ? $widgets : array();
		foreach ( Modules::enabled_modules() as $module ) {
			foreach ( $module->widgets() as $widget ) {
				$widgets[] = $widget;
			}
		}
		return $widgets;
	}

	/**
	 * Our packs: free modules always editable, PRO modules only with an active HexaAddOns licence.
	 * Other packs are left as they are.
	 */
	public static function can_edit_pack( $can, $pack ): bool {
		$module = Modules::by_pack( (string) $pack );
		if ( null === $module ) {
			return (bool) $can;
		}
		return 'free' === $module->tier() || License::active();
	}

	public static function pack_label( $label, $pack ): string {
		$module = Modules::by_pack( (string) $pack );
		/* translators: %s: module name, e.g. Forms */
		return null === $module ? (string) $label : sprintf( __( 'HexaAddOns: %s', 'hexaaddons' ), $module->title() );
	}

	/** Groups of the Add panel of HexaBuilder (1.10.0+): modules not listed here are "content". */
	private const GROUPS = array(
		'forms'      => 'forms',
		'formspro'   => 'forms',
		'newsletter' => 'forms',
		'audio'      => 'media',
		'pdf'        => 'media',
		'flipbook'   => 'media',
		'gallery'    => 'media',
		'map'        => 'media',
		'lottie'     => 'media',
		'loop'       => 'site',
		'filters'    => 'site',
		'search'     => 'site',
		'templates'  => 'site',
		'header'     => 'site',
		'fields'     => 'site',
		'events'     => 'site',
		'darkmode'   => 'site',
		'woo'        => 'shop',
		'shoplists'  => 'shop',
		'sidecart'   => 'shop',
		'payments'   => 'shop',
		'calculator' => 'forms',
		'instagram'  => 'media',
		'euinfo'     => 'shop',
		'backstock'  => 'shop',
		'bundles'    => 'shop',
		'signup'     => 'site',
		'donations'  => 'shop',
		'locator'    => 'media',
		'youtube'    => 'media',
		'members'    => 'shop',
		'quote'      => 'shop',
		'jobs'       => 'site',
		'quiz'       => 'forms',
		'wholesale'  => 'shop',
		'kb'         => 'site',
		'courses'    => 'site',
		'toolbar'    => 'site',
		'rates'      => 'shop',
	);

	/**
	 * @param mixed $group  Group so far.
	 * @param mixed $widget HexaBuilder widget.
	 */
	public static function widget_group( $group, $widget ): string {
		$module = $widget instanceof \HexaBuilder\Widgets\Widget_Base ? Modules::by_pack( $widget->pack() ) : null;
		return null === $module ? (string) $group : ( self::GROUPS[ $module->slug() ] ?? 'content' );
	}

	/** Our line on HexaBuilder > Start. */
	public static function product( $list ): array {
		$list = is_array( $list ) ? $list : array();
		$pro  = License::is_pro_build();
		$on   = count( Modules::enabled_modules() );
		$list['hexaaddons'] = array(
			'name'    => 'HexaAddOns' . ( $pro ? ' PRO' : '' ),
			'version' => HEXAADDONS_VERSION,
			'licence' => $pro ? ( License::active() ? 'active' : 'none' ) : '',
			'url'     => $pro ? admin_url( 'admin.php?page=hexaaddons-license' ) : '',
			/* translators: 1: modules switched on, 2: all modules */
			'note'    => sprintf( __( 'Modules switched on: %1$d of %2$d.', 'hexaaddons' ), $on, count( Modules::all() ) ),
		);
		return $list;
	}

	public static function css_stamp( $stamp ): string {
		return (string) $stamp . '-hxa' . HEXAADDONS_VERSION;
	}

	public static function dependency_notice(): void {
		$problem = Bridge::problem();
		if ( '' === $problem || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>HexaAddOns:</strong> ' . esc_html( $problem ) . '</p></div>';
	}

	public static function activate(): void {
		Modules::start();
		foreach ( Modules::all() as $module ) {
			$module->activate();
		}
	}

	public static function deactivate(): void {
		foreach ( Modules::all() as $module ) {
			$module->deactivate();
		}
	}
}
