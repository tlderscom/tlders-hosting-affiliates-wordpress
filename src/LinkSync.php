<?php
namespace TLDers\Hosting;

use TLDers\Core\Plugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps one TLDers Affiliate Link Manager link per provider, so every "Visit" click is tracked.
 * Does nothing when the Link Manager plugin is not active.
 */
final class LinkSync {

	public const LINK_CPT = 'tlders_link';

	public static function available(): bool {
		return null !== Plugin::instance()->module( 'links' ) && post_type_exists( self::LINK_CPT );
	}

	/** Create or update the provider's tracked link. Returns the link post ID (0 when not possible). */
	public static function sync( WP_Post $provider ): int {
		if ( ! self::available() ) {
			return 0;
		}
		$affiliate_url = (string) get_post_meta( $provider->ID, Provider::META_PREFIX . 'affiliate_url', true );
		$link_id       = (int) get_post_meta( $provider->ID, Provider::META_LINK_ID, true );
		$link          = $link_id ? get_post( $link_id ) : null;

		if ( $link && self::LINK_CPT !== $link->post_type ) {
			$link = null;
		}

		if ( '' === $affiliate_url ) {
			return $link ? $link->ID : 0; // Keep an existing link (and its stats) if the URL is cleared.
		}

		if ( ! $link ) {
			$links = Plugin::instance()->module( 'links' );
			$slug  = wp_unique_post_slug( $provider->post_name ?: sanitize_title( $provider->post_title ), 0, 'publish', self::LINK_CPT, 0 );

			$link_id = wp_insert_post(
				array(
					'post_type'   => self::LINK_CPT,
					'post_status' => 'publish',
					'post_title'  => $provider->post_title,
					'post_name'   => $slug,
				),
				true
			);
			if ( is_wp_error( $link_id ) ) {
				return 0;
			}
			foreach ( array( 'nofollow', 'sponsored', 'newtab' ) as $flag ) {
				update_post_meta( $link_id, '_tlders_' . $flag, $links->setting( $flag ) ? 1 : 0 );
			}
			update_post_meta( $provider->ID, Provider::META_LINK_ID, $link_id );
			$link = get_post( $link_id );
		}

		if ( get_post_meta( $link->ID, '_tlders_url', true ) !== $affiliate_url ) {
			update_post_meta( $link->ID, '_tlders_url', $affiliate_url );
		}
		return $link->ID;
	}

	public static function clicks( int $provider_id ): ?int {
		$link_id = (int) get_post_meta( $provider_id, Provider::META_LINK_ID, true );
		return $link_id ? (int) get_post_meta( $link_id, '_tlders_clicks', true ) : null;
	}
}
