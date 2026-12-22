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
		'formspro'    => 'HexaAddOns\\Pro\\Formspro\\Module',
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
	);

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

	/** Switched on by the user (free modules are on until switched off). */
	public static function switched_on( string $slug ): bool {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array_key_exists( $slug, $stored ) ? (bool) $stored[ $slug ] : true;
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
		$clean = array();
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
