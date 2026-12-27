<?php
namespace HexaAddOns\Modules\Tidy;

defined( 'ABSPATH' ) || exit;

/** "Replace the file" in the media library: the new file gets the name, and so the address, of the old one. */
final class Replace {

	private const PAGE = 'hexa-replace-file';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_filter( 'attachment_fields_to_edit', array( self::class, 'field' ), 20, 2 );
		add_filter( 'media_row_actions', array( self::class, 'action' ), 10, 2 );
		add_action( 'admin_post_hexa_addons_replace', array( self::class, 'save' ) );
	}

	public static function allowed( int $id ): bool {
		return 'attachment' === get_post_type( $id ) && current_user_can( 'upload_files' ) && current_user_can( 'edit_post', $id );
	}

	private static function url( int $id, array $more = array() ): string {
		return add_query_arg( array( 'page' => self::PAGE, 'file' => $id ) + $more, admin_url( 'upload.php' ) );
	}

	public static function menu(): void {
		add_submenu_page( 'upload.php', __( 'Replace the file', 'hexaaddons' ), __( 'Replace the file', 'hexaaddons' ), 'upload_files', self::PAGE, array( self::class, 'page' ) );
		add_action( 'admin_head', array( self::class, 'hide' ) );
	}

	/** The screen is opened only from a file. */
	public static function hide(): void {
		remove_submenu_page( 'upload.php', self::PAGE );
	}

	public static function field( $fields, $post ): array {
		$fields = (array) $fields;
		if ( self::allowed( (int) $post->ID ) ) {
			$fields['hxa_replace'] = array(
				'label' => __( 'File', 'hexaaddons' ),
				'input' => 'html',
				'html'  => '<a class="button button-small" href="' . esc_url( self::url( (int) $post->ID ) ) . '">' . esc_html__( 'Replace the file', 'hexaaddons' ) . '</a>',
				'helps' => __( 'The address stays the same.', 'hexaaddons' ),
			);
		}
		return $fields;
	}

	public static function action( $actions, $post ): array {
		$actions = (array) $actions;
		if ( self::allowed( (int) $post->ID ) ) {
			$actions['hxa_replace'] = '<a href="' . esc_url( self::url( (int) $post->ID ) ) . '">' . esc_html__( 'Replace the file', 'hexaaddons' ) . '</a>';
		}
		return $actions;
	}

	public static function page(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- which file and which message are shown.
		$id   = absint( $_GET['file'] ?? 0 );
		$done = isset( $_GET['hxa_done'] );
		$bad  = isset( $_GET['hxa_bad'] );
		// phpcs:enable
		echo '<div class="wrap"><h1>' . esc_html__( 'Replace the file', 'hexaaddons' ) . '</h1>';
		if ( ! self::allowed( $id ) ) {
			echo '<p>' . esc_html__( 'Open a file in the media library and choose "Replace the file" there.', 'hexaaddons' ) . '</p></div>';
			return;
		}
		$file = (string) get_attached_file( $id );
		$ext  = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		$note = $bad ? (string) get_transient( 'hxa_replace_' . get_current_user_id() ) : '';
		if ( $done ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'The file has been replaced. If you still see the old one, refresh the page without the browser cache (Ctrl + F5).', 'hexaaddons' ) . '</p></div>';
		} elseif ( '' !== $note ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $note ) . '</p></div>';
		}
		echo '<h2>' . esc_html( get_the_title( $id ) ) . '</h2>';
		if ( wp_attachment_is_image( $id ) ) {
			echo '<p><img alt="" style="max-width:320px;max-height:320px;height:auto" src="' . esc_url( add_query_arg( 'v', file_exists( $file ) ? (string) filemtime( $file ) : '1', (string) wp_get_attachment_image_url( $id, 'medium' ) ) ) . '"></p>';
		}
		echo '<p><code>' . esc_html( (string) wp_get_attachment_url( $id ) ) . '</code></p>'
			/* translators: %s: file extension, for example JPG */
			. '<p>' . esc_html( sprintf( __( 'Choose a new file of the same kind (%s). It will appear everywhere the old one is used. The old file is deleted for good.', 'hexaaddons' ), strtoupper( $ext ) ) ) . '</p>'
			. '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexa_addons_replace"><input type="hidden" name="file" value="' . esc_attr( (string) $id ) . '">';
		wp_nonce_field( 'hexa_addons_replace_' . $id );
		echo '<p><label for="hxa-new-file" class="screen-reader-text">' . esc_html__( 'New file', 'hexaaddons' ) . '</label><input type="file" id="hxa-new-file" name="hxa_file" required accept=".' . esc_attr( $ext ) . ',' . esc_attr( (string) get_post_mime_type( $id ) ) . '"></p>';
		submit_button( __( 'Replace the file', 'hexaaddons' ) );
		echo '</form><p><a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Details of the file', 'hexaaddons' ) . '</a></p></div>';
	}

	public static function save(): void {
		$id = absint( $_POST['file'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- needed to check the nonce below.
		check_admin_referer( 'hexa_addons_replace_' . $id );
		if ( ! self::allowed( $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		$file  = isset( $_FILES['hxa_file'] ) && is_array( $_FILES['hxa_file'] ) ? $_FILES['hxa_file'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- checked by wp_handle_upload().
		$new   = wp_handle_upload( $file, array( 'test_form' => false ) );
		$error = isset( $new['error'] ) ? (string) $new['error'] : self::swap( $id, (string) $new['file'], (string) $new['type'] );
		if ( '' !== $error ) {
			set_transient( 'hxa_replace_' . get_current_user_id(), $error, 5 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( self::url( $id, '' === $error ? array( 'hxa_done' => 1 ) : array( 'hxa_bad' => 1 ) ) );
		exit;
	}

	/** Puts the uploaded file in the place of the old one. Returns an error or an empty string. */
	public static function swap( int $id, string $new, string $type ): string {
		$shown = (string) get_attached_file( $id ); // For big pictures "name-scaled.jpg"; the original is next to it.
		$main  = wp_attachment_is_image( $id ) ? (string) ( wp_get_original_image_path( $id ) ?: $shown ) : $shown;
		if ( $type !== get_post_mime_type( $id ) ) {
			wp_delete_file( $new );
			/* translators: %s: file extension, for example JPG */
			return sprintf( __( 'This file is of another kind. The address can stay the same only for the same kind: %s.', 'hexaaddons' ), strtoupper( pathinfo( $shown, PATHINFO_EXTENSION ) ) );
		}
		if ( '' === $shown || ! wp_is_writable( dirname( $shown ) ) ) {
			wp_delete_file( $new );
			return __( 'The server does not allow writing in the folder of this file.', 'hexaaddons' );
		}
		$old = wp_get_attachment_metadata( $id );
		$old = is_array( $old ) ? $old : array();
		$dir = trailingslashit( dirname( $main ) );
		if ( ! copy( $new, $main ) ) {
			wp_delete_file( $new );
			return __( 'The new file could not be saved.', 'hexaaddons' );
		}
		wp_delete_file( $new );
		$sizes = array();
		foreach ( (array) ( $old['sizes'] ?? array() ) as $size ) {
			if ( ! empty( $size['file'] ) && wp_basename( $size['file'] ) !== wp_basename( $main ) && wp_basename( $size['file'] ) !== wp_basename( $shown ) ) {
				$sizes[ wp_basename( $size['file'] ) ] = $size;
				wp_delete_file( $dir . wp_basename( $size['file'] ) );
			}
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		// Edited copies made by WordPress belong to the old picture.
		delete_post_meta( $id, '_wp_attachment_backup_sizes' );
		$raster = 'image/svg+xml' !== $type && str_starts_with( $type, 'image/' );
		$meta   = $raster ? self::pictures( $id, $main, $shown, $sizes ) : wp_generate_attachment_metadata( $id, $main );
		wp_update_attachment_metadata( $id, $meta );
		wp_update_post( array( 'ID' => $id ) );
		\HexaAddOns\Page_Cache::purge();
		return '';
	}

	/** All sizes of the new picture. A size whose name has other dimensions now is made too, because pages may use its address. */
	private static function pictures( int $id, string $main, string $shown, array $sizes ): array {
		$dir   = trailingslashit( dirname( $main ) );
		$limit = (int) apply_filters( 'big_image_size_threshold', 2560, array( 0, 0 ), $main, $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- filter of WordPress.
		self::fit( $main, $shown, $limit );
		add_filter( 'big_image_size_threshold', '__return_false', 9999 );
		$meta = (array) wp_generate_attachment_metadata( $id, $main );
		remove_filter( 'big_image_size_threshold', '__return_false', 9999 );
		if ( $shown !== $main ) {
			$box = wp_getimagesize( $shown );
			$meta = array( 'file' => _wp_relative_upload_path( $shown ), 'width' => (int) ( $box[0] ?? 0 ), 'height' => (int) ( $box[1] ?? 0 ), 'filesize' => (int) wp_filesize( $shown ), 'original_image' => wp_basename( $main ) ) + $meta;
		}
		update_attached_file( $id, $shown );
		foreach ( $sizes as $name => $size ) {
			if ( ! file_exists( $dir . $name ) ) {
				$w      = (int) ( $size['width'] ?? 0 );
				$h      = (int) ( $size['height'] ?? 0 );
				$editor = wp_get_image_editor( $main );
				$done   = ! is_wp_error( $editor ) && $w > 0 && $h > 0 && true === $editor->resize( $w, $h, true ) && ! is_wp_error( $editor->save( $dir . $name ) );
				if ( ! $done ) {
					copy( $main, $dir . $name );
				}
				$meta['sizes'][ 'hxa-' . $w . 'x' . $h ] = array( 'file' => $name, 'filesize' => (int) wp_filesize( $dir . $name ) ) + $size; // So the file is deleted together with the picture.
			}
		}
		return $meta;
	}

	/** The file shown to visitors is not bigger than the limit of WordPress. */
	private static function fit( string $main, string $shown, int $limit ): void {
		$box = wp_getimagesize( $main );
		if ( $limit > 0 && $box && max( $box[0], $box[1] ) > $limit ) {
			$editor = wp_get_image_editor( $main );
			if ( ! is_wp_error( $editor ) && true === $editor->resize( $limit, $limit ) && ! is_wp_error( $editor->save( $shown ) ) ) {
				return;
			}
		}
		if ( $shown !== $main ) {
			copy( $main, $shown );
		}
	}
}
