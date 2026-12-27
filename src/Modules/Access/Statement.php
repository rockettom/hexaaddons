<?php
namespace HexaAddOns\Modules\Access;

defined( 'ABSPATH' ) || exit;

use HexaAddOns\Admin\Options;

/** A draft of the accessibility statement, made from the settings. What is missing is marked in the text. */
final class Statement {

	public const MADE = 'hexa_addons_statement';

	private static function page_id(): int {
		$id = (int) get_option( self::MADE );
		return $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ? $id : 0;
	}

	public static function panel( string $slug ): void {
		if ( 'access' !== $slug ) {
			return;
		}
		$id = self::page_id();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="hexa_addons_statement">';
		wp_nonce_field( 'hexa_addons_statement' );
		echo '<p><button type="submit" class="button">' . esc_html__( 'Create the accessibility statement (draft)', 'hexaaddons' ) . '</button>';
		if ( $id ) {
			echo ' <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Edit the last one', 'hexaaddons' ) . '</a>';
		}
		echo '</p></form>';
	}

	public static function create(): void {
		check_admin_referer( 'hexa_addons_statement' );
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexaaddons' ), 403 );
		}
		$other = switch_to_locale( get_locale() ); // The page is in the language of the site, not of the person.
		$id    = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => __( 'Accessibility statement', 'hexaaddons' ),
					'post_content' => self::content( Options::get( 'access' ) ),
				)
			)
		);
		if ( $other ) {
			restore_previous_locale();
		}
		if ( $id ) {
			update_option( self::MADE, $id, false );
		}
		wp_safe_redirect( $id ? (string) get_edit_post_link( $id, 'raw' ) : wp_get_referer() );
		exit;
	}

	/** @param array<string,mixed> $set Settings of the module. */
	public static function content( array $set ): string {
		$todo  = static fn( string $what ): string => '<mark>[' . $what . ']</mark>';
		$or    = static fn( string $value, string $what ): string => '' !== trim( $value ) ? nl2br( esc_html( trim( $value ) ) ) : $todo( esc_html( $what ) );
		$lines = static fn( string $text ): array => array_filter( array_map( 'trim', (array) preg_split( '/\R/', $text ) ), static fn( string $l ): bool => '' !== $l );
		$p     = static fn( string $html ): string => "<!-- wp:paragraph -->\n<p>$html</p>\n<!-- /wp:paragraph -->";
		$h     = static fn( string $text ): string => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->";
		$ul    = static fn( array $items ): string => "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( static fn( string $i ): string => "<!-- wp:list-item -->\n<li>" . esc_html( $i ) . "</li>\n<!-- /wp:list-item -->", $items ) ) . "</ul>\n<!-- /wp:list -->";
		$name  = $or( (string) $set['name'], __( 'name of the company', 'hexaaddons' ) );
		$site  = '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( (string) preg_replace( '~^https?://|/$~', '', home_url( '/' ) ) ) . '</a>';
		$state = array(
			'full' => __( 'The site meets the requirements of WCAG 2.2 at level AA.', 'hexaaddons' ),
			'part' => __( 'The site partly meets the requirements of WCAG 2.2 at level AA. The parts that do not are listed below.', 'hexaaddons' ),
			'none' => __( 'The site does not meet the requirements of WCAG 2.2 at level AA yet.', 'hexaaddons' ),
		);
		$today = wp_date( (string) get_option( 'date_format' ) );
		$out   = array(
			/* translators: 1: name of the company, 2: address of the site */
			$p( sprintf( esc_html__( '%1$s wants everybody to be able to use the site %2$s, also people with disabilities.', 'hexaaddons' ), $name, $site ) ),
			$h( __( 'State of the site', 'hexaaddons' ) ),
			$p( esc_html( $state[ $set['state'] ] ?? $state['part'] ) ),
		);
		if ( 'full' !== $set['state'] ) {
			$issues = $lines( (string) $set['issues'] );
			$out[]  = $h( __( 'What is not accessible yet', 'hexaaddons' ) );
			$out[]  = $issues ? $ul( $issues ) : $p( $todo( esc_html__( 'list of the parts that are not accessible, the reason and what can be used instead', 'hexaaddons' ) ) );
		}
		$helps = $lines( (string) $set['help'] );
		if ( $helps ) {
			$out[] = $h( __( 'What helps on the site', 'hexaaddons' ) );
			$out[] = $ul( $helps );
		}
		$out[] = $h( __( 'How this statement was made', 'hexaaddons' ) );
		$out[] = $p(
			esc_html( 'out' === $set['method'] ? __( 'The statement is based on an examination made by another company.', 'hexaaddons' ) : __( 'The statement is based on our own assessment.', 'hexaaddons' ) )
			/* translators: %s: date */
			. ' ' . esc_html( sprintf( __( 'Date of the statement: %s.', 'hexaaddons' ), $today ) )
		);
		$out[] = $h( __( 'Report a problem', 'hexaaddons' ) );
		$out[] = $p( esc_html__( 'If something on the site is hard to use, write to us or call. Say which page it is about and what the problem is. If you need the information in another form, tell us which one.', 'hexaaddons' ) );
		$ways  = array();
		$ways[] = esc_html__( 'E-mail', 'hexaaddons' ) . ': ' . ( '' !== $set['email'] ? '<a href="' . esc_url( 'mailto:' . $set['email'] ) . '">' . esc_html( (string) $set['email'] ) . '</a>' : $todo( esc_html__( 'e-mail address', 'hexaaddons' ) ) );
		if ( '' !== trim( (string) $set['phone'] ) ) {
			$ways[] = esc_html__( 'Phone', 'hexaaddons' ) . ': <a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $set['phone'] ) ) . '">' . esc_html( (string) $set['phone'] ) . '</a>';
		}
		$out[] = $p( implode( '<br>', $ways ) );
		$out[] = $h( __( 'Complaints', 'hexaaddons' ) );
		$out[] = $p( esc_html__( 'If our answer does not solve the problem, you can turn to:', 'hexaaddons' ) . '<br>' . $or( (string) $set['authority'], __( 'name and address of the authority that supervises accessibility', 'hexaaddons' ) ) );
		return implode( "\n\n", $out );
	}
}
