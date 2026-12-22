<?php
namespace HexaAddOns\Modules\Audio;

defined( 'ABSPATH' ) || exit;

/**
 * Episodes of a podcast. They are kept in an option and refreshed in the background, so a page never waits for the
 * podcast's server (except the first time) and still shows the episodes when that server is down.
 */
final class Feed {

	public const OPTION = 'hexa_addons_audio_feeds'; // address => array{time:int,items:array}
	public const CRON   = 'hexa_addons_audio_feed';

	private const MAX_FEEDS = 20;
	private const MAX_ITEMS = 50;
	private const FRESH     = 3 * HOUR_IN_SECONDS;

	/** @return array<int,array{title:string,url:string,time:string,date:int,image:string}> */
	public static function items( string $url ): array {
		if ( 1 !== preg_match( '#^https?://#i', $url ) ) {
			return array();
		}
		$all  = get_option( self::OPTION );
		$feed = is_array( $all ) ? ( $all[ $url ] ?? null ) : null;
		if ( ! is_array( $feed ) ) {
			return self::refresh( $url );
		}
		if ( time() - (int) $feed['time'] > self::FRESH && ! wp_next_scheduled( self::CRON, array( $url ) ) ) {
			wp_schedule_single_event( time(), self::CRON, array( $url ) );
		}
		return (array) $feed['items'];
	}

	/** @return array<int,array{title:string,url:string,time:string,date:int,image:string}> */
	public static function refresh( $url ): array {
		require_once ABSPATH . WPINC . '/feed.php';
		$url   = (string) $url;
		$short = static fn(): int => HOUR_IN_SECONDS;
		add_filter( 'wp_feed_cache_transient_lifetime', $short, 99 );
		$feed = fetch_feed( $url );
		remove_filter( 'wp_feed_cache_transient_lifetime', $short, 99 );

		$all   = get_option( self::OPTION );
		$all   = is_array( $all ) ? $all : array();
		$items = array();
		if ( ! is_wp_error( $feed ) ) {
			$cover = (string) $feed->get_image_url();
			foreach ( (array) $feed->get_items( 0, self::MAX_ITEMS ) as $item ) {
				$file = $item->get_enclosure();
				$link = $file ? esc_url_raw( html_entity_decode( (string) $file->get_link() ), array( 'https', 'http' ) ) : '';
				if ( '' === $link || ! ( str_starts_with( (string) $file->get_type(), 'audio/' ) || 1 === preg_match( '/\.(mp3|m4a|ogg|oga|wav|aac|opus)(\?|$)/i', $link ) ) ) {
					continue;
				}
				$seconds = (int) $file->get_duration();
				$own     = $item->get_item_tags( 'http://www.itunes.com/dtds/podcast-1.0.dtd', 'image' );
				$items[] = array(
					'title' => sanitize_text_field( html_entity_decode( (string) $item->get_title(), ENT_QUOTES, 'UTF-8' ) ),
					'url'   => $link,
					'time'  => $seconds > 0 ? self::clock( $seconds ) : '',
					'date'  => (int) $item->get_date( 'U' ),
					'image' => esc_url_raw( (string) ( $own[0]['attribs']['']['href'] ?? $cover ), array( 'https' ) ),
				);
			}
		}
		if ( ! $items && ! empty( $all[ $url ]['items'] ) ) {
			$items = $all[ $url ]['items']; // The server is down: keep what we have.
		}
		unset( $all[ $url ] );
		$all[ $url ] = array( 'time' => time() - ( $items ? 0 : self::FRESH - 10 * MINUTE_IN_SECONDS ), 'items' => $items );
		update_option( self::OPTION, array_slice( $all, -self::MAX_FEEDS, null, true ), false );
		return $items;
	}

	public static function clock( int $seconds ): string {
		return $seconds >= 3600 ? sprintf( '%d:%02d:%02d', intdiv( $seconds, 3600 ), intdiv( $seconds, 60 ) % 60, $seconds % 60 ) : sprintf( '%d:%02d', intdiv( $seconds, 60 ), $seconds % 60 );
	}
}
