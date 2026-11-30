<?php
namespace TLDers\Hosting;

use TLDers\Core\Plugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Hosting provider data model. This is the public API other TLDers hosting plugins
 * (deals, comparison, reviews, server finder) read from.
 */
final class Provider {

	public const CPT          = 'tlders_host';
	public const TAX_TYPE     = 'tlders_host_type';
	public const TAX_FEATURE  = 'tlders_host_feature';
	public const META_PREFIX  = '_tlders_host_';
	public const META_LINK_ID = '_tlders_host_link_id';

	/**
	 * Field schema. "public" fields are exposed in the REST API and on the front end;
	 * affiliate program details stay private to editors.
	 */
	public static function fields(): array {
		return apply_filters(
			'tlders_host_fields',
			array(
				// Plans & pricing.
				'price_from'       => array( 'group' => 'plan', 'type' => 'number', 'label' => __( 'Starting price', 'tlders-hosting-affiliates' ), 'public' => true, 'help' => __( 'Promotional price of the cheapest plan, e.g. 2.99', 'tlders-hosting-affiliates' ) ),
				'price_renewal'    => array( 'group' => 'plan', 'type' => 'number', 'label' => __( 'Renewal price', 'tlders-hosting-affiliates' ), 'public' => true ),
				'currency'         => array( 'group' => 'plan', 'type' => 'string', 'label' => __( 'Currency', 'tlders-hosting-affiliates' ), 'public' => true, 'help' => __( 'ISO code, e.g. USD. Empty = site default.', 'tlders-hosting-affiliates' ) ),
				'billing'          => array( 'group' => 'plan', 'type' => 'select', 'label' => __( 'Price per', 'tlders-hosting-affiliates' ), 'public' => true, 'options' => array( 'mo' => __( 'month', 'tlders-hosting-affiliates' ), 'yr' => __( 'year', 'tlders-hosting-affiliates' ) ) ),
				'money_back_days'  => array( 'group' => 'plan', 'type' => 'integer', 'label' => __( 'Money-back guarantee (days)', 'tlders-hosting-affiliates' ), 'public' => true ),
				'uptime_guarantee' => array( 'group' => 'plan', 'type' => 'string', 'label' => __( 'Uptime guarantee', 'tlders-hosting-affiliates' ), 'public' => true, 'help' => __( 'e.g. 99.9%', 'tlders-hosting-affiliates' ) ),
				'storage'          => array( 'group' => 'plan', 'type' => 'string', 'label' => __( 'Storage', 'tlders-hosting-affiliates' ), 'public' => true, 'help' => __( 'e.g. 10 GB NVMe', 'tlders-hosting-affiliates' ) ),
				'free_domain'      => array( 'group' => 'plan', 'type' => 'boolean', 'label' => __( 'Free domain', 'tlders-hosting-affiliates' ), 'public' => true ),
				'free_ssl'         => array( 'group' => 'plan', 'type' => 'boolean', 'label' => __( 'Free SSL', 'tlders-hosting-affiliates' ), 'public' => true ),
				'free_migration'   => array( 'group' => 'plan', 'type' => 'boolean', 'label' => __( 'Free migration', 'tlders-hosting-affiliates' ), 'public' => true ),
				'coupon'           => array( 'group' => 'plan', 'type' => 'string', 'label' => __( 'Coupon code', 'tlders-hosting-affiliates' ), 'public' => true ),
				'coupon_text'      => array( 'group' => 'plan', 'type' => 'string', 'label' => __( 'Coupon offer', 'tlders-hosting-affiliates' ), 'public' => true, 'help' => __( 'e.g. Extra 20% off the first year', 'tlders-hosting-affiliates' ) ),

				// Company.
				'website'          => array( 'group' => 'company', 'type' => 'url', 'label' => __( 'Website', 'tlders-hosting-affiliates' ), 'public' => true ),
				'rating'           => array( 'group' => 'company', 'type' => 'number', 'label' => __( 'Editorial rating (0–5)', 'tlders-hosting-affiliates' ), 'public' => true ),
				'founded'          => array( 'group' => 'company', 'type' => 'integer', 'label' => __( 'Founded (year)', 'tlders-hosting-affiliates' ), 'public' => true ),
				'headquarters'     => array( 'group' => 'company', 'type' => 'string', 'label' => __( 'Headquarters', 'tlders-hosting-affiliates' ), 'public' => true ),
				'data_centers'     => array( 'group' => 'company', 'type' => 'textarea', 'label' => __( 'Data center locations', 'tlders-hosting-affiliates' ), 'public' => true, 'help' => __( 'One per line.', 'tlders-hosting-affiliates' ) ),
				'support'          => array( 'group' => 'company', 'type' => 'string', 'label' => __( 'Support channels', 'tlders-hosting-affiliates' ), 'public' => true, 'help' => __( 'e.g. 24/7 live chat, phone, tickets', 'tlders-hosting-affiliates' ) ),

				// Affiliate program (private).
				'affiliate_url'    => array( 'group' => 'affiliate', 'type' => 'url', 'label' => __( 'Affiliate URL', 'tlders-hosting-affiliates' ), 'public' => false ),
				'network'          => array( 'group' => 'affiliate', 'type' => 'string', 'label' => __( 'Network', 'tlders-hosting-affiliates' ), 'public' => false, 'help' => __( 'e.g. Impact, ShareASale, in-house', 'tlders-hosting-affiliates' ) ),
				'commission'       => array( 'group' => 'affiliate', 'type' => 'string', 'label' => __( 'Commission', 'tlders-hosting-affiliates' ), 'public' => false, 'help' => __( 'e.g. $65 per sale, 50% recurring', 'tlders-hosting-affiliates' ) ),
				'cookie_days'      => array( 'group' => 'affiliate', 'type' => 'integer', 'label' => __( 'Cookie length (days)', 'tlders-hosting-affiliates' ), 'public' => false ),
				'affiliate_notes'  => array( 'group' => 'affiliate', 'type' => 'textarea', 'label' => __( 'Notes', 'tlders-hosting-affiliates' ), 'public' => false, 'help' => __( 'Account, payout threshold, contact… never shown publicly.', 'tlders-hosting-affiliates' ) ),
			)
		);
	}

	public static function groups(): array {
		return array(
			'plan'      => __( 'Plans & pricing', 'tlders-hosting-affiliates' ),
			'company'   => __( 'Company', 'tlders-hosting-affiliates' ),
			'affiliate' => __( 'Affiliate program (private)', 'tlders-hosting-affiliates' ),
		);
	}

	public static function register_meta(): void {
		foreach ( self::fields() as $key => $field ) {
			$type = match ( $field['type'] ) {
				'number'  => 'number',
				'integer' => 'integer',
				'boolean' => 'boolean',
				default   => 'string',
			};
			register_post_meta(
				self::CPT,
				self::META_PREFIX . $key,
				array(
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => (bool) $field['public'],
					'sanitize_callback' => static fn( $v ) => self::sanitize( $field, $v ),
					'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	}

	/** @return mixed */
	public static function sanitize( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'number':
				return '' === $value || null === $value ? '' : round( max( 0, (float) str_replace( ',', '.', (string) $value ) ), 2 );
			case 'integer':
				return '' === $value || null === $value ? '' : max( 0, (int) $value );
			case 'boolean':
				return (bool) $value;
			case 'url':
				return esc_url_raw( (string) $value, array( 'http', 'https' ) );
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
			case 'select':
				return array_key_exists( (string) $value, $field['options'] ) ? (string) $value : (string) array_key_first( $field['options'] );
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Normalised provider data.
	 *
	 * @param int|WP_Post $post
	 * @param bool        $include_private Include affiliate program fields.
	 */
	public static function get( $post, bool $include_private = false ): ?array {
		$post = get_post( $post );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}

		$data = array(
			'id'        => $post->ID,
			'name'      => get_the_title( $post ),
			'slug'      => $post->post_name,
			'url'       => get_permalink( $post ),
			// Without a hand-written excerpt, get_the_excerpt() runs the_content, whose filters call this method again.
			'excerpt'   => has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 55 ),
			'logo'      => get_the_post_thumbnail_url( $post, 'medium' ) ?: '',
			'types'     => wp_get_post_terms( $post->ID, self::TAX_TYPE, array( 'fields' => 'slugs' ) ),
			'features'  => wp_get_post_terms( $post->ID, self::TAX_FEATURE, array( 'fields' => 'names' ) ),
			'visit_url' => self::visit_url( $post ),
		);
		foreach ( self::fields() as $key => $field ) {
			if ( $field['public'] || $include_private ) {
				$data[ $key ] = get_post_meta( $post->ID, self::META_PREFIX . $key, true );
			}
		}
		if ( ! $data['currency'] ) {
			$data['currency'] = self::default_currency();
		}
		if ( ! $data['billing'] ) {
			$data['billing'] = 'mo';
		}
		if ( $include_private ) {
			$data['link_id'] = (int) get_post_meta( $post->ID, self::META_LINK_ID, true );
		}
		return apply_filters( 'tlders_host_data', $data, $post, $include_private );
	}

	/**
	 * Query providers.
	 *
	 * @param array $args { type, feature, limit, orderby (price|rating|title|menu_order), ids[] }
	 * @return array[]
	 */
	public static function query( array $args = array() ): array {
		$args = wp_parse_args( $args, array( 'type' => '', 'feature' => '', 'limit' => 20, 'orderby' => 'rating', 'ids' => array() ) );

		$q = array(
			'post_type'      => self::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 100, (int) $args['limit'] ) ),
			'no_found_rows'  => true,
		);
		if ( $args['ids'] ) {
			$q['post__in'] = array_map( 'intval', (array) $args['ids'] );
			$q['orderby']  = 'post__in';
		} else {
			switch ( $args['orderby'] ) {
				case 'price':
					$q['meta_key'] = self::META_PREFIX . 'price_from'; // phpcs:ignore WordPress.DB.SlowDBQuery
					$q['orderby']  = array( 'meta_value_num' => 'ASC', 'title' => 'ASC' );
					break;
				case 'title':
					$q['orderby'] = 'title';
					$q['order']   = 'ASC';
					break;
				case 'menu_order':
					$q['orderby'] = array( 'menu_order' => 'ASC', 'title' => 'ASC' );
					break;
				default:
					// Rating is sorted in PHP below: a meta_query that also keeps unrated providers
					// (OR … NOT EXISTS) makes SQL sort those rows on an arbitrary other meta value.
					$by_rating               = true;
					$limit                   = $q['posts_per_page'];
					$q['posts_per_page']     = 200;
					$q['orderby']            = 'title';
					$q['order']              = 'ASC';
			}
		}

		$tax = array();
		foreach ( array( self::TAX_TYPE => $args['type'], self::TAX_FEATURE => $args['feature'] ) as $taxonomy => $terms ) {
			$terms = array_filter( array_map( 'sanitize_title', explode( ',', (string) $terms ) ) );
			if ( $terms ) {
				$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $terms );
			}
		}
		if ( $tax ) {
			$q['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery
		}

		$providers = array_values( array_filter( array_map( array( self::class, 'get' ), get_posts( $q ) ) ) );

		if ( ! empty( $by_rating ) ) {
			// Highest rating first; unrated providers last; ties keep alphabetical order (usort is stable in PHP 8).
			usort(
				$providers,
				static fn( $a, $b ) => ( '' === $b['rating'] ? -1 : (float) $b['rating'] ) <=> ( '' === $a['rating'] ? -1 : (float) $a['rating'] )
			);
			$providers = array_slice( $providers, 0, $limit );
		}
		return $providers;
	}

	public static function find( string $slug_or_id ): ?array {
		if ( ctype_digit( $slug_or_id ) ) {
			return self::get( (int) $slug_or_id );
		}
		$post = get_page_by_path( sanitize_title( $slug_or_id ), OBJECT, self::CPT );
		return $post && 'publish' === $post->post_status ? self::get( $post ) : null;
	}

	/**
	 * Where "Visit" buttons go: the tracked Link Manager URL when available,
	 * otherwise the raw affiliate URL, otherwise the provider's website.
	 */
	public static function visit_url( WP_Post $post ): string {
		$links   = Plugin::instance()->module( 'links' );
		$link_id = (int) get_post_meta( $post->ID, self::META_LINK_ID, true );
		if ( $links && $link_id && method_exists( $links, 'short_url' ) ) {
			$link = get_post( $link_id );
			if ( $link && 'publish' === $link->post_status ) {
				return $links->short_url( $link );
			}
		}
		$aff = (string) get_post_meta( $post->ID, self::META_PREFIX . 'affiliate_url', true );
		return $aff ?: (string) get_post_meta( $post->ID, self::META_PREFIX . 'website', true );
	}

	public static function is_affiliate( WP_Post $post ): bool {
		return '' !== (string) get_post_meta( $post->ID, self::META_PREFIX . 'affiliate_url', true );
	}

	public static function default_currency(): string {
		$module = Plugin::instance()->module( 'hosting' );
		return strtoupper( (string) ( $module ? $module->setting( 'currency' ) : 'USD' ) ) ?: 'USD';
	}

	public static function format_price( $amount, string $currency, string $billing = '' ): string {
		if ( '' === $amount || null === $amount ) {
			return '';
		}
		$symbols = apply_filters( 'tlders_currency_symbols', array( 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹', 'JPY' => '¥', 'CAD' => 'CA$', 'AUD' => 'A$', 'BRL' => 'R$' ) );
		$code    = strtoupper( $currency );
		$number  = number_format_i18n( (float) $amount, 'JPY' === $code ? 0 : 2 );
		$price   = isset( $symbols[ $code ] ) ? $symbols[ $code ] . $number : $number . ' ' . $code;
		if ( 'mo' === $billing ) {
			/* translators: %s price */
			return sprintf( __( '%s/mo', 'tlders-hosting-affiliates' ), $price );
		}
		if ( 'yr' === $billing ) {
			/* translators: %s price */
			return sprintf( __( '%s/yr', 'tlders-hosting-affiliates' ), $price );
		}
		return $price;
	}
}
