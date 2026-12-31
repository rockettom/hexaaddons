<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * Known modules and which of them are switched on (option hexa_addons_modules).
 */
final class Modules {

	public const OPTION = 'hexa_addons_modules';

	/** Module classes. PRO module classes exist only in the PRO build. */
	private const CLASSES = array(
		'forms'       => Modules\Forms\Module::class,
		'cookies'     => Modules\Cookies\Module::class,
		'transfer'    => Modules\Transfer\Module::class,
		'chat'        => Modules\Chat\Module::class,
		'maintenance' => Modules\Maintenance\Module::class,
		'headline'    => Modules\Headline\Module::class,
		'pricelist'   => Modules\Pricelist\Module::class,
		'share'       => Modules\Share\Module::class,
		'marquee'     => Modules\Marquee\Module::class,
		'notice'      => Modules\Notice\Module::class,
		'scroll'      => Modules\Scroll\Module::class,
		'pdf'         => Modules\Pdf\Module::class,
		'audio'       => Modules\Audio\Module::class,
		'duplicate'   => Modules\Duplicate\Module::class,
		'code'        => Modules\Code\Module::class,
		'smtp'        => Modules\Smtp\Module::class,
		'omnibus'     => Modules\Omnibus\Module::class,
		'svg'         => Modules\Svg\Module::class,
		'tidy'        => Modules\Tidy\Module::class,
		'euinfo'      => Modules\Euinfo\Module::class,
		'access'      => Modules\Access\Module::class,
		'login'       => Modules\Login\Module::class,
		'labels'      => Modules\Labels\Module::class,
		'age'         => Modules\Age\Module::class,
		'captcha'     => Modules\Captcha\Module::class,
		'gsignin'     => Modules\Gsignin\Module::class,
		'activity'    => Modules\Activity\Module::class,
		'legal'       => Modules\Legal\Module::class,
		'toolbar'     => Modules\Toolbar\Module::class,
		'formspro'    => 'HexaAddOns\\Pro\\Formspro\\Module',
		'formlinks'   => 'HexaAddOns\\Pro\\Formlinks\\Module',
		'newsletter'  => 'HexaAddOns\\Pro\\Newsletter\\Module',
		'blocker'     => 'HexaAddOns\\Pro\\Blocker\\Module',
		'loop'        => 'HexaAddOns\\Pro\\Loop\\Module',
		'filters'     => 'HexaAddOns\\Pro\\Filters\\Module',
		'search'      => 'HexaAddOns\\Pro\\Search\\Module',
		'templates'   => 'HexaAddOns\\Pro\\Templates\\Module',
		'header'      => 'HexaAddOns\\Pro\\Header\\Module',
		'woo'         => 'HexaAddOns\\Pro\\Woo\\Module',
		'backgrounds' => 'HexaAddOns\\Pro\\Backgrounds\\Module',
		'gallery'     => 'HexaAddOns\\Pro\\Gallery\\Module',
		'carousel'    => 'HexaAddOns\\Pro\\Carousel\\Module',
		'map'         => 'HexaAddOns\\Pro\\Map\\Module',
		'reviews'     => 'HexaAddOns\\Pro\\Reviews\\Module',
		'fields'      => 'HexaAddOns\\Pro\\Fields\\Module',
		'shoplists'   => 'HexaAddOns\\Pro\\Shoplists\\Module',
		'sidecart'    => 'HexaAddOns\\Pro\\Sidecart\\Module',
		'flip'        => 'HexaAddOns\\Pro\\Flip\\Module',
		'lottie'      => 'HexaAddOns\\Pro\\Lottie\\Module',
		'events'      => 'HexaAddOns\\Pro\\Events\\Module',
		'payments'    => 'HexaAddOns\\Pro\\Payments\\Module',
		'darkmode'    => 'HexaAddOns\\Pro\\Darkmode\\Module',
		'popups'      => 'HexaAddOns\\Pro\\Popups\\Module',
		'swatches'    => 'HexaAddOns\\Pro\\Swatches\\Module',
		'account'     => 'HexaAddOns\\Pro\\Account\\Module',
		'withdrawal'  => 'HexaAddOns\\Pro\\Withdrawal\\Module',
		'booking'     => 'HexaAddOns\\Pro\\Booking\\Module',
		'types'       => 'HexaAddOns\\Pro\\Types\\Module',
		'motion'      => 'HexaAddOns\\Pro\\Motion\\Module',
		'protect'     => 'HexaAddOns\\Pro\\Protect\\Module',
		'orderfields' => 'HexaAddOns\\Pro\\Orderfields\\Module',
		'carts'       => 'HexaAddOns\\Pro\\Carts\\Module',
		'instagram'   => 'HexaAddOns\\Pro\\Instagram\\Module',
		'tables'      => 'HexaAddOns\\Pro\\Tables\\Module',
		'calculator'  => 'HexaAddOns\\Pro\\Calculator\\Module',
		'ai'          => 'HexaAddOns\\Pro\\Ai\\Module',
		'brand'       => 'HexaAddOns\\Pro\\Brand\\Module',
		'backstock'   => 'HexaAddOns\\Pro\\Backstock\\Module',
		'opinions'    => 'HexaAddOns\\Pro\\Opinions\\Module',
		'flipbook'    => 'HexaAddOns\\Pro\\Flipbook\\Module',
		'extras'      => 'HexaAddOns\\Pro\\Extras\\Module',
		'feeds'       => 'HexaAddOns\\Pro\\Feeds\\Module',
		'agent'       => 'HexaAddOns\\Pro\\Agent\\Module',
		'discounts'   => 'HexaAddOns\\Pro\\Discounts\\Module',
		'bundles'     => 'HexaAddOns\\Pro\\Bundles\\Module',
		'signup'      => 'HexaAddOns\\Pro\\Signup\\Module',
		'rates'       => 'HexaAddOns\\Pro\\Rates\\Module',
		'vies'        => 'HexaAddOns\\Pro\\Vies\\Module',
		'invoices'    => 'HexaAddOns\\Pro\\Invoices\\Module',
		'pickup'      => 'HexaAddOns\\Pro\\Pickup\\Module',
		'p24'         => 'HexaAddOns\\Pro\\P24\\Module',
		'orderpdf'    => 'HexaAddOns\\Pro\\Orderpdf\\Module',
		'tracking'    => 'HexaAddOns\\Pro\\Tracking\\Module',
		'donations'   => 'HexaAddOns\\Pro\\Donations\\Module',
		'folders'     => 'HexaAddOns\\Pro\\Folders\\Module',
		'locator'     => 'HexaAddOns\\Pro\\Locator\\Module',
		'members'     => 'HexaAddOns\\Pro\\Members\\Module',
		'youtube'     => 'HexaAddOns\\Pro\\Youtube\\Module',
		'quote'       => 'HexaAddOns\\Pro\\Quote\\Module',
		'jobs'        => 'HexaAddOns\\Pro\\Jobs\\Module',
		'giftcards'   => 'HexaAddOns\\Pro\\Giftcards\\Module',
		'quiz'        => 'HexaAddOns\\Pro\\Quiz\\Module',
		'wholesale'   => 'HexaAddOns\\Pro\\Wholesale\\Module',
		'kb'          => 'HexaAddOns\\Pro\\Kb\\Module',
		'courses'     => 'HexaAddOns\\Pro\\Courses\\Module',
	);

	/**
	 * Modules a new site starts with. The rest waits on the Modules screen, so the menu and the list of
	 * widgets stay short.
	 */
	public const BASIC = array( 'forms', 'cookies', 'chat', 'transfer', 'formspro', 'header', 'templates', 'loop', 'woo' );

	/** Key in the option: this site started with the basic set, so modules that are not listed are off. */
	private const STARTED = '_basic';

	/** @var array<string,Module>|null */
	private static ?array $all = null;

	/** @return array<string,Module> Modules present in this build. */
	public static function all(): array {
		if ( null === self::$all ) {
			self::$all = array();
			foreach ( self::CLASSES as $slug => $class ) {
				if ( class_exists( $class ) ) {
					$module = new $class();
					if ( $module instanceof Module && $slug === $module->slug() ) {
						self::$all[ $slug ] = $module;
					}
				}
			}
		}
		return self::$all;
	}

	public static function get( string $slug ): ?Module {
		return self::all()[ $slug ] ?? null;
	}

	/**
	 * Switched on by the user. Until the user decides: the basic set on sites that started with it,
	 * everything on older sites (their pages may use any module).
	 */
	public static function switched_on( string $slug ): bool {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		if ( array_key_exists( $slug, $stored ) ) {
			return (bool) $stored[ $slug ];
		}
		return empty( $stored[ self::STARTED ] ) || in_array( $slug, self::BASIC, true );
	}

	/** First activation on a site that has never used HexaAddOns: start with the basic set. */
	public static function start(): void {
		if ( self::is_new_site() ) {
			update_option( self::OPTION, array( self::STARTED => true ), true );
		}
	}

	/** No settings of ours, no templates and no page with one of our widgets. */
	private static function is_new_site(): bool {
		global $wpdb;
		if ( false !== get_option( self::OPTION ) ) {
			return false;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- once, on activation.
		$used = $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 1", $wpdb->esc_like( 'hexa_addons_' ) . '%' ) )
			?? $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( 'hexa_site_part', 'hexa_shop_template', 'hexa_site_template', 'hexa_card', 'hexa_form_entry', 'hexa_event', 'hexa_payment', 'hexa_popup', 'hexa_withdrawal', 'hexa_booking', 'hexa_service', 'hexa_staff', 'hexa_type', 'hexa_cart', 'hexa_backstock', 'hexa_opinion', 'hexa_extras', 'hexa_discount', 'hexa_bundle', 'hexa_signup', 'hexa_drive', 'hexa_spot', 'hexa_plan', 'hexa_quote', 'hexa_job', 'hexa_giftcard', 'hexa_quiz', 'hexa_quiz_lead', 'hexa_wholesale', 'hexa_doc', 'hexa_course', 'hexa_lesson' ) LIMIT 1" )
			?? $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key LIKE %s AND meta_value LIKE %s LIMIT 1", $wpdb->esc_like( '_hexa_' ) . '%', '%' . $wpdb->esc_like( 'hxa' ) . '%' ) );
		// phpcs:enable
		return null === $used;
	}

	/** Switched on and able to run here (requirements met). Licences do not matter: content must keep rendering. */
	public static function enabled( string $slug ): bool {
		$module = self::get( $slug );
		return null !== $module && self::switched_on( $slug ) && '' === $module->problem();
	}

	/** @return array<string,Module> */
	public static function enabled_modules(): array {
		return array_filter( self::all(), static fn( Module $m ): bool => self::enabled( $m->slug() ) );
	}

	/** Module that owns a pack ("hxa-forms" -> forms), or null for packs of other plugins. */
	public static function by_pack( string $pack ): ?Module {
		foreach ( self::all() as $module ) {
			if ( $module->pack() === $pack ) {
				return $module;
			}
		}
		return null;
	}

	/** @param array<string,bool> $states */
	public static function save( array $states ): void {
		$stored = get_option( self::OPTION, array() );
		$clean  = ! empty( $stored[ self::STARTED ] ) ? array( self::STARTED => true ) : array();
		foreach ( self::all() as $slug => $module ) {
			$clean[ $slug ] = ! empty( $states[ $slug ] );
		}
		update_option( self::OPTION, $clean, true );
	}

	/** For tests. */
	public static function reset(): void {
		self::$all = null;
	}
}
