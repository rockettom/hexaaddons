<?php
namespace HexaAddOns\Modules\Login;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Limit;
use HexaAddOns\Visitor;

/**
 * Wrong passwords of one internet address. An attempt is counted before the password is checked and taken back when the
 * password was right, so requests sent at the same moment do not slip through.
 *
 * Accounts are not blocked, only addresses: otherwise anybody could lock the owner out.
 */
final class Attempts {

	public const LIST = 'hexa_addons_login_locks';
	private const KEY = 'wplogin|';

	/** @var array<string,mixed> */
	private static array $set = array();

	private static bool $stop    = false;
	private static bool $counted = false;

	/** @param array<string,mixed> $set */
	public static function init( array $set ): void {
		self::$set = $set;
		add_filter( 'authenticate', array( self::class, 'before' ), 1, 3 );
		add_filter( 'authenticate', array( self::class, 'after' ), 10000 );
	}

	private static function allowed( string $ip ): bool {
		foreach ( (array) preg_split( '/[\s,]+/', (string) self::$set['allow'], -1, PREG_SPLIT_NO_EMPTY ) as $one ) {
			if ( Visitor::network( (string) $one ) === $ip ) {
				return true;
			}
		}
		return false;
	}

	/** @param mixed $user @param mixed $name @param mixed $password */
	public static function before( $user, $name = '', $password = '' ) {
		self::$stop    = false;
		self::$counted = false;
		$ip            = Visitor::ip();
		if ( empty( self::$set['limit'] ) || '' === (string) $name || '' === (string) $password || '' === $ip || self::allowed( $ip ) ) {
			return $user;
		}
		if ( self::locked( $ip ) ) {
			self::$stop = true;
		} elseif ( Limit::hit( self::KEY . $ip, (int) self::$set['tries'], (int) self::$set['minutes'] * MINUTE_IN_SECONDS ) ) {
			self::lock( $ip, sanitize_text_field( (string) $name ) );
			self::$stop = true;
		} else {
			self::$counted = true;
		}
		return $user;
	}

	/** @param mixed $user */
	public static function after( $user ) {
		if ( self::$stop ) {
			return new \WP_Error( 'hxa_locked', esc_html__( 'Too many attempts to log in. Please try again later or set a new password.', 'hexaaddons' ) );
		}
		if ( $user instanceof \WP_User ) {
			if ( self::$counted ) {
				Limit::back( self::KEY . Visitor::ip() );
			}
		} elseif ( is_wp_error( $user ) && ! empty( self::$set['vague'] ) && in_array( $user->get_error_code(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ), true ) ) {
			return new \WP_Error( 'incorrect_password', esc_html__( 'The user name, e-mail address or password is wrong.', 'hexaaddons' ) . ' <a href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html__( 'Lost your password?', 'hexaaddons' ) . '</a>' );
		}
		self::$counted = false;
		return $user;
	}

	public static function locked( string $ip ): bool {
		return Limit::count( self::KEY . 'lock|' . $ip ) > 0;
	}

	private static function lock( string $ip, string $name ): void {
		$long = Limit::hit( self::KEY . 'day|' . $ip, 4, DAY_IN_SECONDS );
		$time = $long ? DAY_IN_SECONDS : (int) self::$set['minutes'] * MINUTE_IN_SECONDS;
		Limit::hit( self::KEY . 'lock|' . $ip, 1, $time );
		$list = self::recent();
		array_unshift( $list, array( 'time' => time(), 'until' => time() + $time, 'ip' => $ip, 'name' => mb_substr( $name, 0, 60 ) ) );
		update_option( self::LIST, array_slice( $list, 0, 50 ), false );
	}

	public static function unlock( string $ip ): void {
		foreach ( array( '', 'day|', 'lock|' ) as $what ) {
			Limit::clear( self::KEY . $what . $ip );
		}
		$list = array_map( static fn( array $l ): array => $l['ip'] === $ip ? array( 'until' => 0 ) + $l : $l, self::recent() );
		update_option( self::LIST, $list, false );
	}

	/** Blocks of the last 30 days. @return array<int,array{time:int,until:int,ip:string,name:string}> */
	public static function recent(): array {
		$list = get_option( self::LIST, array() );
		return array_values( array_filter( is_array( $list ) ? $list : array(), static fn( $l ): bool => is_array( $l ) && $l['time'] > time() - 30 * DAY_IN_SECONDS ) );
	}
}
