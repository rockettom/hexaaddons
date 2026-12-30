<?php
namespace HexaAddOns\Modules\Forms;

defined( 'ABSPATH' ) || exit;

/**
 * Addresses that forms may send to: the site's own address for notifications (or the admin e-mail) and the addresses an administrator used in a form.
 * Without this, anyone who may edit a page (e.g. a contributor) could make the site send mail to any address.
 */
final class Recipients {

	public const OPTION = 'hexa_addons_form_recipients';

	public static function init(): void {
		add_action( 'hexa_post_saved', array( self::class, 'learn' ) );
		add_action( 'init', array( self::class, 'seed' ), 20 );
	}

	/**
	 * Where a form's message goes.
	 *
	 * @param string $wanted Address set in the form ('' = the site's admin e-mail).
	 */
	public static function resolve( string $wanted ): string {
		return '' !== $wanted && self::allowed( $wanted ) ? $wanted : \HexaAddOns\Site::notify();
	}

	public static function allowed( string $email ): bool {
		$email = strtolower( $email );
		$ok    = in_array( $email, array( strtolower( (string) get_option( 'admin_email' ) ), strtolower( \HexaAddOns\Site::notify() ) ), true ) || in_array( $email, self::all(), true );
		/**
		 * May forms send messages to this address?
		 *
		 * @param bool   $ok    Used by an administrator, or the site's admin e-mail.
		 * @param string $email Address (lower case).
		 */
		return (bool) apply_filters( 'hexa_addons_form_recipient_allowed', $ok, $email );
	}

	/** An administrator saved a layout: the addresses in its forms are approved. */
	public static function learn( $post_id ): void {
		if ( current_user_can( 'manage_options' ) ) {
			self::add( self::in_layout( (int) $post_id ) );
		}
	}

	/** Once: addresses of the forms that were already published keep working. */
	public static function seed(): void {
		if ( false !== get_option( self::OPTION, false ) ) {
			return;
		}
		update_option( self::OPTION, array() );
		$found = Store::recipients();
		$posts = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-time.
					array( 'key' => \HexaBuilder\Builder\Storage::META_DATA, 'value' => '"recipient":"', 'compare' => 'LIKE' ),
				),
			)
		);
		foreach ( $posts as $id ) {
			$found = array_merge( $found, self::in_layout( (int) $id ) );
		}
		self::add( $found );
	}

	/** @return string[] */
	private static function all(): array {
		return array_map( 'strval', (array) get_option( self::OPTION, array() ) );
	}

	/** @param string[] $emails Addresses. */
	private static function add( array $emails ): void {
		$emails = array_map( 'strtolower', array_filter( $emails, 'is_email' ) );
		$old    = self::all();
		$new    = array_values( array_unique( array_merge( $old, $emails ) ) );
		if ( $new !== $old ) {
			update_option( self::OPTION, $new );
		}
	}

	/** @return string[] Addresses set in the forms of a layout. */
	private static function in_layout( int $post_id ): array {
		$tree = \HexaBuilder\Builder\Storage::load( $post_id );
		$out  = array();
		if ( $tree ) {
			array_walk_recursive(
				$tree,
				static function ( $v, $k ) use ( &$out ): void {
					if ( 'recipient' === $k && is_string( $v ) && '' !== trim( $v ) ) {
						$out[] = trim( $v );
					}
				}
			);
		}
		return $out;
	}
}
