<?php
namespace TLDers\Hosting;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end markup. All output is escaped here; data comes from Provider::get().
 */
final class Render {

	public function __construct( private Module $module ) {}

	public function cta_text( array $p ): string {
		/* translators: %s: provider name */
		$text = (string) ( $this->module->setting( 'cta_text' ) ?: __( 'Visit %s', 'tlders-hosting-affiliates' ) );
		return str_contains( $text, '%s' ) ? sprintf( $text, $p['name'] ) : $text;
	}

	public function button( array $p, string $text = '', string $class = '' ): string {
		if ( ! $p['visit_url'] ) {
			return '';
		}
		$post = get_post( $p['id'] );
		$rel  = array( 'noopener' );
		if ( $post && Provider::is_affiliate( $post ) ) {
			array_unshift( $rel, 'sponsored', 'nofollow' );
		}
		return sprintf(
			'<a class="%s" href="%s" rel="%s"%s data-tlders-host="%d">%s</a>',
			esc_attr( trim( 'tlders-btn tlders-host-btn ' . $class ) ),
			esc_url( $p['visit_url'] ),
			esc_attr( implode( ' ', $rel ) ),
			$this->module->setting( 'new_tab' ) ? ' target="_blank"' : '',
			(int) $p['id'],
			esc_html( $text ?: $this->cta_text( $p ) )
		);
	}

	public function price( array $p ): string {
		$price = Provider::format_price( $p['price_from'], $p['currency'], $p['billing'] );
		if ( '' === $price ) {
			return '';
		}
		/* translators: %s formatted price */
		return '<span class="tlders-host-price">' . esc_html( sprintf( __( 'from %s', 'tlders-hosting-affiliates' ), $price ) ) . '</span>';
	}

	public function rating( array $p ): string {
		if ( '' === $p['rating'] || null === $p['rating'] ) {
			return '';
		}
		$value = max( 0, min( 5, (float) $p['rating'] ) );
		$full  = (int) round( $value );
		/* translators: %s rating out of 5 */
		$label = sprintf( __( 'Rated %s out of 5', 'tlders-hosting-affiliates' ), number_format_i18n( $value, 1 ) );
		return sprintf(
			'<span class="tlders-host-rating" role="img" aria-label="%s"><span aria-hidden="true">%s%s</span> <span class="tlders-host-rating__num" aria-hidden="true">%s</span></span>',
			esc_attr( $label ),
			str_repeat( '★', $full ),
			str_repeat( '☆', 5 - $full ),
			esc_html( number_format_i18n( $value, 1 ) )
		);
	}

	/** Short perks list: free domain/SSL/migration and (optionally) money-back. */
	public function perks( array $p, bool $with_money_back = true ): array {
		$perks = array();
		if ( $p['free_domain'] ) {
			$perks[] = __( 'Free domain', 'tlders-hosting-affiliates' );
		}
		if ( $p['free_ssl'] ) {
			$perks[] = __( 'Free SSL', 'tlders-hosting-affiliates' );
		}
		if ( $p['free_migration'] ) {
			$perks[] = __( 'Free migration', 'tlders-hosting-affiliates' );
		}
		if ( $with_money_back && (int) $p['money_back_days'] > 0 ) {
			/* translators: %d days */
			$perks[] = sprintf( __( '%d-day money-back', 'tlders-hosting-affiliates' ), (int) $p['money_back_days'] );
		}
		return $perks;
	}

	public function coupon( array $p ): string {
		if ( ! $p['coupon'] ) {
			return '';
		}
		return sprintf(
			'<div class="tlders-host-coupon"><span class="tlders-host-coupon__text">%s</span> <code class="tlders-host-coupon__code">%s</code> <button type="button" class="tlders-host-coupon__copy" data-code="%s" data-done="%s">%s</button></div>',
			esc_html( $p['coupon_text'] ?: __( 'Coupon:', 'tlders-hosting-affiliates' ) ),
			esc_html( $p['coupon'] ),
			esc_attr( $p['coupon'] ),
			esc_attr__( 'Copied', 'tlders-hosting-affiliates' ),
			esc_html__( 'Copy', 'tlders-hosting-affiliates' )
		);
	}

	/** data-* attributes used by the client-side filter/sort. */
	private function data_attrs( array $p ): string {
		return sprintf(
			' data-name="%s" data-price="%s" data-rating="%s" data-types="%s"',
			esc_attr( strtolower( $p['name'] ) ),
			esc_attr( '' === $p['price_from'] ? '' : (string) (float) $p['price_from'] ),
			esc_attr( '' === $p['rating'] ? '' : (string) (float) $p['rating'] ),
			esc_attr( implode( ' ', $p['types'] ) )
		);
	}

	public function card( array $p, bool $show_review_link = true ): string {
		$logo = $p['logo']
			? sprintf( '<img class="tlders-host-card__logo" src="%s" alt="%s" loading="lazy">', esc_url( $p['logo'] ), esc_attr( $p['name'] ) )
			: '<span class="tlders-host-card__logo tlders-host-card__logo--text" aria-hidden="true">' . esc_html( mb_substr( $p['name'], 0, 1 ) ) . '</span>';

		$perks = $this->perks( $p );
		$html  = '<article class="tlders-host-card"' . $this->data_attrs( $p ) . '>';
		$html .= '<header class="tlders-host-card__head">' . $logo . '<div><h3 class="tlders-host-card__name"><a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></h3>' . $this->rating( $p ) . '</div></header>';
		$html .= $this->price( $p );
		if ( $perks ) {
			$html .= '<ul class="tlders-host-perks"><li>' . implode( '</li><li>', array_map( 'esc_html', $perks ) ) . '</li></ul>';
		}
		if ( $p['excerpt'] ) {
			$html .= '<p class="tlders-host-card__excerpt">' . esc_html( wp_trim_words( $p['excerpt'], 24 ) ) . '</p>';
		}
		$html .= $this->coupon( $p );
		$html .= '<footer class="tlders-host-card__actions">' . $this->button( $p );
		if ( $show_review_link ) {
			$html .= ' <a class="tlders-host-card__more" href="' . esc_url( $p['url'] ) . '">' . esc_html__( 'Details', 'tlders-hosting-affiliates' ) . '</a>';
		}
		return $html . '</footer></article>';
	}

	public function table( array $providers ): string {
		$yes  = '<span class="tlders-yes" aria-label="' . esc_attr__( 'Yes', 'tlders-hosting-affiliates' ) . '">✓</span>';
		$no   = '<span class="tlders-no" aria-label="' . esc_attr__( 'No', 'tlders-hosting-affiliates' ) . '">—</span>';
		$html = '<table class="tlders-table tlders-host-table"><thead><tr>'
			. '<th scope="col">' . esc_html__( 'Provider', 'tlders-hosting-affiliates' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'From', 'tlders-hosting-affiliates' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'Renews at', 'tlders-hosting-affiliates' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'Money-back', 'tlders-hosting-affiliates' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'Free domain', 'tlders-hosting-affiliates' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'Free SSL', 'tlders-hosting-affiliates' ) . '</th>'
			. '<th scope="col">' . esc_html__( 'Rating', 'tlders-hosting-affiliates' ) . '</th>'
			. '<th scope="col"><span class="screen-reader-text">' . esc_html__( 'Link', 'tlders-hosting-affiliates' ) . '</span></th>'
			. '</tr></thead><tbody>';

		foreach ( $providers as $p ) {
			$html .= '<tr class="tlders-host-row"' . $this->data_attrs( $p ) . '>'
				. '<th scope="row"><a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></th>'
				. '<td>' . esc_html( Provider::format_price( $p['price_from'], $p['currency'], $p['billing'] ) ) . '</td>'
				. '<td>' . esc_html( Provider::format_price( $p['price_renewal'], $p['currency'], $p['billing'] ) ) . '</td>'
				. '<td>' . ( (int) $p['money_back_days'] > 0 ? esc_html( sprintf( /* translators: %d days */ _n( '%d day', '%d days', (int) $p['money_back_days'], 'tlders-hosting-affiliates' ), (int) $p['money_back_days'] ) ) : $no ) . '</td>'
				. '<td>' . ( $p['free_domain'] ? $yes : $no ) . '</td>'
				. '<td>' . ( $p['free_ssl'] ? $yes : $no ) . '</td>'
				. '<td>' . $this->rating( $p ) . '</td>'
				. '<td>' . $this->button( $p, __( 'Visit', 'tlders-hosting-affiliates' ) ) . '</td>'
				. '</tr>';
		}
		return $html . '</tbody></table>';
	}

	public function filters( array $types ): string {
		$html  = '<div class="tlders-host-filters" role="search">';
		$html .= '<input type="search" class="tlders-host-filters__q" placeholder="' . esc_attr__( 'Search providers…', 'tlders-hosting-affiliates' ) . '" aria-label="' . esc_attr__( 'Search providers', 'tlders-hosting-affiliates' ) . '">';
		if ( $types ) {
			$html .= '<select class="tlders-host-filters__type" aria-label="' . esc_attr__( 'Hosting type', 'tlders-hosting-affiliates' ) . '"><option value="">' . esc_html__( 'All types', 'tlders-hosting-affiliates' ) . '</option>';
			foreach ( $types as $term ) {
				$html .= '<option value="' . esc_attr( $term->slug ) . '">' . esc_html( $term->name ) . '</option>';
			}
			$html .= '</select>';
		}
		$html .= '<select class="tlders-host-filters__sort" aria-label="' . esc_attr__( 'Sort by', 'tlders-hosting-affiliates' ) . '">'
			. '<option value="">' . esc_html__( 'Recommended', 'tlders-hosting-affiliates' ) . '</option>'
			. '<option value="price">' . esc_html__( 'Lowest price', 'tlders-hosting-affiliates' ) . '</option>'
			. '<option value="rating">' . esc_html__( 'Highest rated', 'tlders-hosting-affiliates' ) . '</option>'
			. '<option value="name">' . esc_html__( 'Name', 'tlders-hosting-affiliates' ) . '</option>'
			. '</select>';
		return $html . '</div>';
	}

	/** Key-facts box for a single provider page. */
	public function facts( array $p ): string {
		$rows = array(
			__( 'Starting price', 'tlders-hosting-affiliates' )   => Provider::format_price( $p['price_from'], $p['currency'], $p['billing'] ),
			__( 'Renewal price', 'tlders-hosting-affiliates' )    => Provider::format_price( $p['price_renewal'], $p['currency'], $p['billing'] ),
			__( 'Money-back', 'tlders-hosting-affiliates' )       => (int) $p['money_back_days'] > 0 ? sprintf( /* translators: %d days */ _n( '%d day', '%d days', (int) $p['money_back_days'], 'tlders-hosting-affiliates' ), (int) $p['money_back_days'] ) : '',
			__( 'Uptime guarantee', 'tlders-hosting-affiliates' ) => $p['uptime_guarantee'],
			__( 'Storage', 'tlders-hosting-affiliates' )          => $p['storage'],
			__( 'Included', 'tlders-hosting-affiliates' )         => implode( ', ', array_merge( $this->perks( $p, false ), $p['features'] ) ),
			__( 'Support', 'tlders-hosting-affiliates' )          => $p['support'],
			__( 'Data centers', 'tlders-hosting-affiliates' )     => implode( ', ', array_filter( array_map( 'trim', preg_split( '/\R/', (string) $p['data_centers'] ) ) ) ),
			__( 'Founded', 'tlders-hosting-affiliates' )          => $p['founded'],
			__( 'Headquarters', 'tlders-hosting-affiliates' )     => $p['headquarters'],
		);

		$html = '<aside class="tlders-host-facts" aria-label="' . esc_attr( sprintf( /* translators: %s provider */ __( '%s at a glance', 'tlders-hosting-affiliates' ), $p['name'] ) ) . '">';
		$html .= '<div class="tlders-host-facts__head">' . $this->rating( $p ) . $this->price( $p ) . '</div>';
		$html .= '<table class="tlders-table"><tbody>';
		foreach ( $rows as $label => $value ) {
			if ( '' !== (string) $value ) {
				$html .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
			}
		}
		$html .= '</tbody></table>' . $this->coupon( $p ) . '<p class="tlders-host-facts__cta">' . $this->button( $p ) . '</p></aside>';
		return $html;
	}
}
