<?php
namespace HexaAddOns\Modules\Audio;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Audio player (hxa/audio). Printed as the ordinary player of the browser with a list of links; audio.js replaces it
 * with the full player. Nothing is downloaded before the visitor presses play.
 */
final class Audio_Widget extends Widget_Base {

	public function id(): string {
		return 'hxa/audio';
	}

	public function title(): string {
		return __( 'Audio player', 'hexaaddons' );
	}

	public function pack(): string {
		return 'hxa-audio';
	}

	/** New episodes appear without saving the page again. */
	public function is_dynamic(): bool {
		return true;
	}

	public function assets(): array {
		return array( 'css' => 'audio.css', 'js' => 'audio.js' );
	}

	public function asset_base(): array {
		return array(
			'dir' => HEXAADDONS_DIR . 'assets/audio/',
			'url' => HEXAADDONS_URL . 'assets/audio/',
		);
	}

	public function asset_version(): string {
		return HEXAADDONS_VERSION;
	}

	public function fields(): array {
		return array(
			'source'   => array( 'type' => 'select', 'label' => __( 'What to play', 'hexaaddons' ), 'default' => 'file', 'options' => array( 'file' => __( 'One recording', 'hexaaddons' ), 'list' => __( 'List of recordings', 'hexaaddons' ), 'feed' => __( 'Podcast (RSS)', 'hexaaddons' ) ) ),
			'url'      => array( 'type' => 'url', 'media' => array( 'audio' ), 'label' => __( 'Audio file', 'hexaaddons' ), 'default' => '', 'show_if' => array( 'source' => 'file' ) ),
			'name'     => array( 'type' => 'text', 'label' => __( 'Title (empty: from the file)', 'hexaaddons' ), 'default' => '', 'translatable' => true, 'show_if' => array( 'source' => 'file' ) ),
			'items'    => array(
				'type'        => 'repeater',
				'label'       => __( 'Recordings', 'hexaaddons' ),
				'max_items'   => 50,
				'show_if'     => array( 'source' => 'list' ),
				'item_fields' => array(
					'name' => array( 'type' => 'text', 'label' => __( 'Title', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
					'url'  => array( 'type' => 'url', 'media' => array( 'audio' ), 'label' => __( 'File', 'hexaaddons' ), 'default' => '' ),
					'text' => array( 'type' => 'text', 'label' => __( 'Second line, e.g. the author (optional)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
				),
				'default'     => array(),
			),
			'feed'     => array( 'type' => 'url', 'label' => __( 'RSS address of the podcast', 'hexaaddons' ), 'default' => '', 'show_if' => array( 'source' => 'feed' ) ),
			'count'    => array( 'type' => 'select', 'label' => __( 'Number of episodes', 'hexaaddons' ), 'default' => '10', 'options' => array( '1' => '1', '3' => '3', '5' => '5', '10' => '10', '20' => '20', '50' => '50' ), 'show_if' => array( 'source' => 'feed' ) ),
			'author'   => array( 'type' => 'text', 'label' => __( 'Author or name of the podcast (optional)', 'hexaaddons' ), 'default' => '', 'translatable' => true ),
			'cover'    => array( 'type' => 'image', 'label' => __( 'Cover (optional)', 'hexaaddons' ), 'default' => '' ),
			'art'      => array( 'type' => 'checkbox', 'label' => __( 'Show covers from the podcast (loaded from its server)', 'hexaaddons' ), 'default' => false, 'show_if' => array( 'source' => 'feed' ) ),
			'look'     => array( 'type' => 'select', 'label' => __( 'Style', 'hexaaddons' ), 'default' => 'light', 'options' => array( 'light' => __( 'Light card', 'hexaaddons' ), 'dark' => __( 'Dark card', 'hexaaddons' ), 'plain' => __( 'Without background', 'hexaaddons' ) ) ),
			'download' => array( 'type' => 'checkbox', 'label' => __( 'Download button', 'hexaaddons' ), 'default' => false ),
			'remember' => array( 'type' => 'checkbox', 'label' => __( 'Continue where the listener stopped', 'hexaaddons' ), 'default' => true ),
		);
	}

	/** Recordings to play: title, second line, address, length, cover. */
	private static function tracks( array $data ): array {
		$author = trim( (string) ( $data['author'] ?? '' ) );
		$out    = array();
		switch ( $data['source'] ?? 'file' ) {
			case 'list':
				foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
					$url = trim( (string) ( $item['url'] ?? '' ) );
					if ( '' !== $url ) {
						$name  = trim( (string) ( $item['name'] ?? '' ) );
						$text  = trim( (string) ( $item['text'] ?? '' ) );
						$out[] = array( 'title' => '' !== $name ? $name : self::file_name( $url ), 'text' => $text, 'url' => $url, 'time' => '', 'image' => '' );
					}
				}
				break;
			case 'feed':
				foreach ( array_slice( Feed::items( (string) ( $data['feed'] ?? '' ) ), 0, max( 1, (int) ( $data['count'] ?? 10 ) ) ) as $item ) {
					$out[] = array( 'title' => $item['title'], 'text' => $item['date'] > 0 ? wp_date( (string) get_option( 'date_format' ), $item['date'] ) : '', 'url' => $item['url'], 'time' => $item['time'], 'image' => empty( $data['art'] ) ? '' : $item['image'] );
				}
				break;
			default:
				$url  = trim( (string) ( $data['url'] ?? '' ) );
				$id   = '' !== $url && str_contains( $url, '/uploads/' ) ? attachment_url_to_postid( $url ) : 0;
				$name = trim( (string) ( $data['name'] ?? '' ) );
				$meta = $id > 0 ? wp_get_attachment_metadata( $id ) : array();
				if ( '' !== $url ) {
					$out[] = array( 'title' => '' !== $name ? $name : ( $id > 0 ? wp_strip_all_tags( get_the_title( $id ) ) : self::file_name( $url ) ), 'text' => $author, 'url' => $url, 'time' => (string) ( $meta['length_formatted'] ?? '' ), 'image' => '' );
				}
		}
		return $out;
	}

	private static function file_name( string $url ): string {
		return (string) preg_replace( '/\.[a-z0-9]{2,4}$/i', '', urldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
	}

	public function render( array $data, string $class ): string {
		$tracks = self::tracks( $data );
		if ( ! $tracks ) {
			if ( ! str_contains( $class, 'hxb-preview' ) ) {
				return '';
			}
			$text = 'feed' === ( $data['source'] ?? '' ) && '' !== (string) ( $data['feed'] ?? '' ) ? __( 'No recordings found at this address. It should be the RSS address of a podcast.', 'hexaaddons' ) : __( 'Choose what to play.', 'hexaaddons' );
			return '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( $text ) . '</p></div>';
		}
		$first  = $tracks[0];
		$author = trim( (string) ( $data['author'] ?? '' ) );
		$cover  = absint( $data['cover'] ?? 0 );
		$image  = $cover > 0 ? wp_get_attachment_image( $cover, 'medium', false, array( 'class' => 'hxa-au__cover', 'alt' => '' ) ) : '';
		if ( '' === $image && '' !== $first['image'] ) {
			$image = '<img class="hxa-au__cover" src="' . esc_url( $first['image'] ) . '" alt="" loading="lazy">';
		}
		$text = array(
			'play'  => __( 'Play', 'hexaaddons' ),
			'pause' => __( 'Pause', 'hexaaddons' ),
			'back'  => __( 'Back 15 seconds', 'hexaaddons' ),
			'ahead' => __( 'Forward 30 seconds', 'hexaaddons' ),
			'seek'  => __( 'Position', 'hexaaddons' ),
			'speed' => __( 'Speed', 'hexaaddons' ),
			'mute'  => __( 'Sound on / off', 'hexaaddons' ),
			'save'  => __( 'Download', 'hexaaddons' ),
			'error' => __( 'This recording could not be played.', 'hexaaddons' ),
		);
		$list = '';
		if ( count( $tracks ) > 1 ) {
			foreach ( $tracks as $i => $t ) {
				$list .= '<li class="hxa-au__item' . ( 0 === $i ? ' is-now' : '' ) . '"><a href="' . esc_url( $t['url'] ) . '"' . ( '' !== $t['image'] && $cover < 1 ? ' data-image="' . esc_url( $t['image'] ) . '"' : '' ) . '><span class="hxa-au__name">' . esc_html( $t['title'] ) . '</span>'
					. ( '' !== $t['text'] ? '<span class="hxa-au__more">' . esc_html( $t['text'] ) . '</span>' : '' )
					. ( '' !== $t['time'] ? '<span class="hxa-au__len">' . esc_html( $t['time'] ) . '</span>' : '' ) . '</a></li>';
			}
			$list = '<ol class="hxa-au__list">' . $list . '</ol>';
		}
		$look = in_array( $data['look'] ?? '', array( 'dark', 'plain' ), true ) ? $data['look'] : 'light';
		$sub  = '' !== $author ? $author : $first['text'];
		return '<div class="' . esc_attr( $this->classes( 'hxa-au', 'hxa-au--' . $look, $class ) ) . '" data-hxa-au data-text="' . esc_attr( (string) wp_json_encode( $text ) ) . '"' . ( empty( $data['download'] ) ? '' : ' data-save' ) . ( empty( $data['remember'] ) ? '' : ' data-keep' ) . '>'
			. '<div class="hxa-au__main">' . $image . '<div class="hxa-au__body"><p class="hxa-au__title">' . esc_html( $first['title'] ) . '</p>'
			. ( '' !== $sub ? '<p class="hxa-au__sub">' . esc_html( $sub ) . '</p>' : '' )
			. '<audio controls preload="none" src="' . esc_url( $first['url'] ) . '"' . ( '' !== $first['time'] ? ' data-len="' . esc_attr( $first['time'] ) . '"' : '' ) . '></audio></div></div>' . $list . '</div>';
	}
}
