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
		load_plugin_textdomain( 'hexaaddons', false, dirname( plugin_basename( HEXAADDONS_FILE ) ) . '/languages' );

		if ( is_admin() ) {
			add_action( 'admin_notices', array( self::class, 'dependency_notice' ) );
		}
		if ( ! Bridge::available() ) {
			return;
		}

		add_filter( 'hexa_register_widgets', array( self::class, 'register_widgets' ) );
		add_filter( 'hexa_can_edit_pack', array( self::class, 'can_edit_pack' ), 10, 2 );
		add_filter( 'hexa_pack_label', array( self::class, 'pack_label' ), 10, 2 );
		// A page's stylesheet includes the CSS of our widgets: rebuild it when HexaAddOns is updated.
		add_filter( 'hexa_css_stamp', array( self::class, 'css_stamp' ) );

		foreach ( Modules::enabled_modules() as $module ) {
			$module->init();
		}
		if ( is_admin() ) {
			Admin\Screen::init();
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
