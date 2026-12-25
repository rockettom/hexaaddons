<?php
namespace HexaAddOns\Modules\Svg;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** Lets .svg into the media library, always through Cleaner, and gives such pictures a width and height. */
final class Files {

	private const TYPE     = 'image/svg+xml';
	private const MAX_SIZE = 2097152; // 2 MB

	public static function init(): void {
		add_filter( 'upload_mimes', array( self::class, 'allow' ), 10, 2 );
		add_filter( 'wp_check_filetype_and_ext', array( self::class, 'check' ), 10, 4 );
		// Every way into the library: the media screen, REST API, side-loading and wp_upload_bits() (XML-RPC, importers).
		add_filter( 'wp_handle_upload_prefilter', array( self::class, 'upload' ) );
		add_filter( 'wp_handle_sideload_prefilter', array( self::class, 'upload' ) );
		add_filter( 'wp_upload_bits', array( self::class, 'bits' ) );
		add_filter( 'wp_prevent_unsupported_mime_type_uploads', array( self::class, 'supported' ), 10, 2 );
		add_filter( 'wp_generate_attachment_metadata', array( self::class, 'metadata' ), 10, 2 );
		add_filter( 'wp_get_attachment_image_src', array( self::class, 'src' ), 10, 2 );
		add_action( 'admin_head', array( self::class, 'admin_css' ) );
	}

	/** @param int|\WP_User|null $user */
	private static function may( $user = null ): bool {
		$cap = 'all' === ( Options::stored( 'svg' )['who'] ?? '' ) ? 'upload_files' : 'manage_options';
		return $user ? user_can( $user, $cap ) : current_user_can( $cap );
	}

	private static function is_svg( string $name ): bool {
		return 'svg' === strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	}

	/** @param int|\WP_User|null $user */
	public static function allow( $types, $user = null ): array {
		$types = (array) $types;
		unset( $types['svg'], $types['svgz'], $types['svg|svgz'] ); // Another plugin may allow them without cleaning.
		return self::may( $user ) ? $types + array( 'svg' => self::TYPE ) : $types;
	}

	/**
	 * WordPress does not recognise SVG by its content, and may call it text/html or image/svg.
	 *
	 * @param array<string,mixed>       $found Result of WordPress.
	 * @param string                    $file  Path.
	 * @param string                    $name  File name.
	 * @param array<string,string>|null $mimes Allowed types.
	 */
	public static function check( $found, $file, $name, $mimes = null ): array {
		$found = (array) $found;
		if ( ! self::is_svg( (string) $name ) ) {
			return $found;
		}
		$ok = in_array( self::TYPE, (array) ( $mimes ?: get_allowed_mime_types() ), true );
		return array( 'ext' => $ok ? 'svg' : false, 'type' => $ok ? self::TYPE : false, 'proper_filename' => false );
	}

	/** Cleaned text of a file, or null when it cannot be used. */
	private static function clean( string $svg ): ?string {
		return strlen( $svg ) > self::MAX_SIZE ? null : Cleaner::clean( $svg );
	}

	private static function error(): string {
		return __( 'This SVG file could not be read or is larger than 2 MB. Save it again in your graphics program as plain SVG.', 'hexaaddons' );
	}

	/** @param array<string,mixed> $file One item of $_FILES. */
	public static function upload( $file ): array {
		$file = (array) $file;
		$path = (string) ( $file['tmp_name'] ?? '' );
		if ( ! empty( $file['error'] ) || ! self::is_svg( (string) ( $file['name'] ?? '' ) ) || ! is_file( $path ) ) {
			return $file;
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions -- the uploaded temporary file.
		$clean = filesize( $path ) > self::MAX_SIZE ? null : self::clean( (string) file_get_contents( $path ) );
		if ( null === $clean || false === file_put_contents( $path, $clean ) ) {
			$file['error'] = self::error();
			return $file;
		}
		// phpcs:enable
		clearstatcache( true, $path );
		$file['size'] = strlen( $clean );
		return $file;
	}

	/**
	 * @param array{name:string,bits:string,time:?string}|mixed $upload
	 * @return mixed An error text stops the upload.
	 */
	public static function bits( $upload ) {
		if ( ! is_array( $upload ) || ! self::is_svg( (string) ( $upload['name'] ?? '' ) ) ) {
			return $upload;
		}
		$clean = self::clean( (string) ( $upload['bits'] ?? '' ) );
		if ( null === $clean ) {
			return self::error();
		}
		$upload['bits'] = $clean;
		return $upload;
	}

	/** SVG needs no smaller copies, so an image library that cannot read it is no reason to refuse it. */
	public static function supported( $prevent, $type ): bool {
		return self::TYPE === $type ? false : (bool) $prevent;
	}

	public static function metadata( $meta, $id ): array {
		$meta = (array) $meta;
		$file = self::TYPE === get_post_mime_type( (int) $id ) ? (string) get_attached_file( (int) $id ) : '';
		if ( '' === $file || ! is_readable( $file ) ) {
			return $meta;
		}
		$size = Cleaner::size( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		return $size ? array( 'width' => $size[0], 'height' => $size[1], 'file' => _wp_relative_upload_path( $file ), 'filesize' => (int) filesize( $file ) ) + $meta : $meta;
	}

	/** Pictures without a known size get 1 × 1 from WordPress; browsers then draw a dot. */
	public static function src( $image, $id ) {
		if ( is_array( $image ) && (int) ( $image[1] ?? 0 ) <= 1 && self::TYPE === get_post_mime_type( (int) $id ) ) {
			$meta     = (array) wp_get_attachment_metadata( (int) $id );
			$image[1] = (int) ( $meta['width'] ?? 0 ) ?: 300;
			$image[2] = (int) ( $meta['height'] ?? 0 ) ?: 300;
		}
		return $image;
	}

	/** Thumbnails of the media library: SVG fills the box instead of being cut or tiny. */
	public static function admin_css(): void {
		echo '<style>.media-icon img[src$=".svg"],.attachment .thumbnail img[src$=".svg"],.editor-post-featured-image img[src$=".svg"]{width:100%;height:auto;max-height:100%}</style>';
	}
}
