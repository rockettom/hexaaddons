<?php
namespace HexaAddOns\Modules\Smtp;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Points the mailer of WordPress (PHPMailer) at the chosen server. */
final class Mailer {

	public static function init(): void {
		add_action( 'phpmailer_init', array( self::class, 'setup' ), 20 );
		add_filter( 'wp_mail_from', array( self::class, 'from' ), 20 );
		add_filter( 'wp_mail_from_name', array( self::class, 'from_name' ), 20 );
	}

	public static function password(): string {
		return defined( 'HEXAADDONS_SMTP_PASS' ) ? (string) constant( 'HEXAADDONS_SMTP_PASS' ) : (string) ( Options::stored( 'smtp' )['pass'] ?? '' );
	}

	/** @param \PHPMailer\PHPMailer\PHPMailer $mailer */
	public static function setup( $mailer ): void {
		$o      = Options::stored( 'smtp' );
		$secure = (string) ( $o['secure'] ?? 'tls' );
		$user   = (string) ( $o['user'] ?? '' );
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- names of PHPMailer.
		$mailer->isSMTP();
		$mailer->Host        = (string) ( $o['host'] ?? '' );
		$mailer->Port        = (int) ( $o['port'] ?? 587 );
		$mailer->SMTPSecure  = 'none' === $secure ? '' : $secure;
		$mailer->SMTPAutoTLS = 'none' !== $secure;
		$mailer->SMTPAuth    = '' !== $user;
		$mailer->Username    = $user;
		$mailer->Password    = '' !== $user ? self::password() : '';
		$mailer->Timeout     = 15;
		// phpcs:enable
	}

	/** The address WordPress uses when nobody sets one: wordpress@this-site. */
	private static function is_default( string $from ): bool {
		return str_starts_with( strtolower( $from ), 'wordpress@' );
	}

	public static function from( $from ): string {
		$o    = Options::stored( 'smtp' );
		$own  = (string) ( $o['from'] ?? '' );
		$own  = '' !== $own ? $own : (string) ( $o['user'] ?? '' );
		$from = (string) $from;
		return is_email( $own ) && ( ! empty( $o['force'] ) || self::is_default( $from ) ) ? $own : $from;
	}

	public static function from_name( $name ): string {
		$o    = Options::stored( 'smtp' );
		$name = (string) $name;
		if ( empty( $o['force'] ) && 'WordPress' !== $name ) {
			return $name;
		}
		$own = (string) ( $o['from_name'] ?? '' );
		return '' !== $own ? $own : wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
	}
}
