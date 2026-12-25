<?php
namespace HexaAddOns\Modules\Smtp;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** The last messages of the site: date, recipients, subject, result. Never their text. */
final class Log {

	private const OPTION = 'hexa_addons_mail_log';
	private const MAX    = 200;

	public static function init(): void {
		add_action( 'wp_mail_succeeded', array( self::class, 'sent' ) );
		add_action( 'wp_mail_failed', array( self::class, 'failed' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'erasers' ) );
	}

	/** @param mixed $data Data of wp_mail(). */
	public static function sent( $data ): void {
		self::add( (array) $data, '' );
	}

	/** @param mixed $error WP_Error of wp_mail(). */
	public static function failed( $error ): void {
		if ( $error instanceof \WP_Error ) {
			$message = $error->get_error_message();
			self::add( (array) $error->get_error_data(), '' !== $message ? $message : __( 'Unknown error', 'hexaaddons' ) );
		}
	}

	/** @param array<string,mixed> $data */
	private static function add( array $data, string $error ): void {
		$to   = is_array( $data['to'] ?? null ) ? $data['to'] : explode( ',', (string) ( $data['to'] ?? '' ) );
		$list = self::all();
		array_unshift(
			$list,
			array(
				'time'    => time(),
				'to'      => mb_substr( implode( ', ', array_filter( array_map( static fn( $a ): string => sanitize_text_field( str_replace( array( '<', '>' ), ' ', (string) $a ) ), $to ) ) ), 0, 300 ),
				'subject' => mb_substr( sanitize_text_field( (string) ( $data['subject'] ?? '' ) ), 0, 200 ),
				'error'   => mb_substr( sanitize_text_field( $error ), 0, 500 ),
			)
		);
		update_option( self::OPTION, array_slice( $list, 0, self::MAX ), false );
	}

	/** @return array<int,array{time:int,to:string,subject:string,error:string}> Newest first, without the expired ones. */
	public static function all(): array {
		$list = get_option( self::OPTION, array() );
		$from = time() - DAY_IN_SECONDS * max( 1, (int) ( Options::stored( 'smtp' )['days'] ?? 30 ) );
		return array_values( array_filter( is_array( $list ) ? $list : array(), static fn( $r ): bool => is_array( $r ) && (int) ( $r['time'] ?? 0 ) >= $from ) );
	}

	public static function clear(): void {
		delete_option( self::OPTION );
	}

	private static function has( array $row, string $email ): bool {
		return in_array( strtolower( $email ), preg_split( '/[\s,]+/', strtolower( $row['to'] ) ) ?: array(), true );
	}

	public static function exporters( $list ): array {
		$list = (array) $list;
		$list['hexaaddons-mail'] = array( 'exporter_friendly_name' => __( 'Log of sent e-mails', 'hexaaddons' ), 'callback' => array( self::class, 'export' ) );
		return $list;
	}

	public static function erasers( $list ): array {
		$list = (array) $list;
		$list['hexaaddons-mail'] = array( 'eraser_friendly_name' => __( 'Log of sent e-mails', 'hexaaddons' ), 'callback' => array( self::class, 'erase' ) );
		return $list;
	}

	public static function export( $email ): array {
		$out = array();
		foreach ( self::all() as $i => $row ) {
			if ( self::has( $row, (string) $email ) ) {
				$out[] = array(
					'group_id'    => 'hexaaddons-mail',
					'group_label' => __( 'Log of sent e-mails', 'hexaaddons' ),
					'item_id'     => 'mail-' . $row['time'] . '-' . $i,
					'data'        => array(
						array( 'name' => __( 'Date', 'hexaaddons' ), 'value' => wp_date( 'Y-m-d H:i', $row['time'] ) ),
						array( 'name' => __( 'Subject', 'hexaaddons' ), 'value' => $row['subject'] ),
					),
				);
			}
		}
		return array( 'data' => $out, 'done' => true );
	}

	public static function erase( $email ): array {
		$all  = self::all();
		$keep = array_values( array_filter( $all, static fn( array $row ): bool => ! self::has( $row, (string) $email ) ) );
		if ( count( $keep ) < count( $all ) ) {
			update_option( self::OPTION, $keep, false );
		}
		return array( 'items_removed' => count( $keep ) < count( $all ), 'items_retained' => false, 'messages' => array(), 'done' => true );
	}
}
