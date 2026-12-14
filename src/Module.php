<?php
namespace TLDers\Hosting;

use TLDers\Core\Features;
use TLDers\Core\Module as Base;
use TLDers\Core\Plugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	private ?Render $render = null;

	public function slug(): string {
		return 'hosting';
	}

	public function name(): string {
		return 'TLDers Hosting Affiliates';
	}

	public function version(): string {
		return '0.2.4';
	}

	public function description(): string {
		return __( 'Hosting provider directory and affiliate program management.', 'tlders-hosting-affiliates' );
	}

	public function shortcodes(): array {
		return array( 'tlders_hosts', 'tlders_host' );
	}

	protected function menu_title(): string {
		return __( 'Hosting Settings', 'tlders-hosting-affiliates' );
	}

	public function render(): Render {
		return $this->render ??= new Render( $this );
	}

	public function free_features(): array {
		return array(
			__( 'Hosting provider directory with plans, prices, coupons and company facts', 'tlders-hosting-affiliates' ),
			__( 'Private affiliate program data and tracked /go/ links', 'tlders-hosting-affiliates' ),
			__( 'Cards and comparison table shortcodes with filters and sorting', 'tlders-hosting-affiliates' ),
			__( 'Key facts box, single-provider outputs and blocks', 'tlders-hosting-affiliates' ),
		);
	}

	public function pro_features(): array {
		return array(
			'hosting.plans' => array( 'label' => __( 'Several plans per provider', 'tlders-hosting-affiliates' ), 'description' => __( 'A plan table per provider (price, renewal, storage, sites…), shown with [tlders_host show="plans"].', 'tlders-hosting-affiliates' ) ),
			'hosting.csv' => array( 'label' => __( 'CSV import and export of providers', 'tlders-hosting-affiliates' ), 'description' => __( 'Edit your whole directory in a spreadsheet and import it back.', 'tlders-hosting-affiliates' ) ),
			'hosting.linkcheck' => array( 'label' => __( 'Affiliate link checker', 'tlders-hosting-affiliates' ), 'description' => __( 'Every affiliate link is tested weekly; you get an email when one is broken.', 'tlders-hosting-affiliates' ) ),
			'hosting.templates' => array( 'label' => __( 'Extra layouts', 'tlders-hosting-affiliates' ), 'description' => __( 'Compact list and spotlight layouts for the provider directory.', 'tlders-hosting-affiliates' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'archive_slug' => array( 'type' => 'text', 'label' => __( 'Directory URL slug', 'tlders-hosting-affiliates' ), 'default' => 'hosting', 'description' => __( 'Providers live at /hosting/provider-name/. Changing this changes their URLs.', 'tlders-hosting-affiliates' ) ),
			'currency'     => array( 'type' => 'text', 'label' => __( 'Default currency', 'tlders-hosting-affiliates' ), 'default' => 'USD' ),
			/* translators: %s: provider name */
			'cta_text'     => array( 'type' => 'text', 'label' => __( 'Button text', 'tlders-hosting-affiliates' ), 'default' => __( 'Visit %s', 'tlders-hosting-affiliates' ), 'description' => __( '%s is replaced with the provider name.', 'tlders-hosting-affiliates' ) ),
			'new_tab'      => array( 'type' => 'checkbox', 'label' => __( 'Open in new tab', 'tlders-hosting-affiliates' ), 'default' => true ),
			'auto_link'    => array( 'type' => 'checkbox', 'label' => __( 'Tracked links', 'tlders-hosting-affiliates' ), 'default' => true, 'description' => __( 'Create a TLDers Affiliate Link Manager link (/go/provider) for each provider so clicks are counted. Requires that plugin.', 'tlders-hosting-affiliates' ) ),
			'single_box'   => array(
				'type'    => 'select',
				'label'   => __( 'Key facts box on provider pages', 'tlders-hosting-affiliates' ),
				'default' => 'top',
				'options' => array(
					'top'    => __( 'Above the content', 'tlders-hosting-affiliates' ),
					'bottom' => __( 'Below the content', 'tlders-hosting-affiliates' ),
					'off'    => __( 'Off (use [tlders_host show="facts"])', 'tlders-hosting-affiliates' ),
				),
			),
		);
	}

	protected function after_sanitize( array $clean ): array {
		$clean['archive_slug'] = sanitize_title( $clean['archive_slug'] ) ?: 'hosting';
		$clean['currency']     = strtoupper( preg_replace( '/[^A-Za-z]/', '', $clean['currency'] ) ) ?: 'USD';
		if ( $clean['archive_slug'] !== $this->setting( 'archive_slug' ) ) {
			update_option( 'tlders_hosting_flush', 1 );
		}
		return $clean;
	}

	protected function hooks(): void {
		add_action( 'add_meta_boxes_' . Provider::CPT, array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . Provider::CPT, array( $this, 'save_meta' ), 10, 2 );
		add_filter( 'manage_' . Provider::CPT . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . Provider::CPT . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'the_content', array( $this, 'single_content' ), 15 );
		add_filter( 'enter_title_here', static fn( $t, $post ) => Provider::CPT === $post->post_type ? __( 'Provider name', 'tlders-hosting-affiliates' ) : $t, 10, 2 );
	}

	public function init(): void {
		$slug = (string) ( $this->setting( 'archive_slug' ) ?: 'hosting' );

		register_post_type(
			Provider::CPT,
			array(
				'labels'        => array(
					'name'               => __( 'Hosting Providers', 'tlders-hosting-affiliates' ),
					'singular_name'      => __( 'Hosting Provider', 'tlders-hosting-affiliates' ),
					'add_new_item'       => __( 'Add Hosting Provider', 'tlders-hosting-affiliates' ),
					'edit_item'          => __( 'Edit Hosting Provider', 'tlders-hosting-affiliates' ),
					'all_items'          => __( 'Hosting Providers', 'tlders-hosting-affiliates' ),
					'search_items'       => __( 'Search providers', 'tlders-hosting-affiliates' ),
					'not_found'          => __( 'No providers found.', 'tlders-hosting-affiliates' ),
					'featured_image'     => __( 'Logo', 'tlders-hosting-affiliates' ),
					'set_featured_image' => __( 'Set logo', 'tlders-hosting-affiliates' ),
				),
				'public'        => true,
				'show_in_rest'  => true,
				'show_in_menu'  => Plugin::MENU_SLUG,
				'has_archive'   => $slug,
				'rewrite'       => array( 'slug' => $slug, 'with_front' => false ),
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
				'menu_icon'     => 'dashicons-cloud',
			)
		);

		register_taxonomy(
			Provider::TAX_TYPE,
			Provider::CPT,
			array(
				'labels'            => array( 'name' => __( 'Hosting Types', 'tlders-hosting-affiliates' ), 'singular_name' => __( 'Hosting Type', 'tlders-hosting-affiliates' ) ),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => $slug . '-type', 'with_front' => false ),
			)
		);
		register_taxonomy(
			Provider::TAX_FEATURE,
			Provider::CPT,
			array(
				'labels'       => array( 'name' => __( 'Hosting Features', 'tlders-hosting-affiliates' ), 'singular_name' => __( 'Hosting Feature', 'tlders-hosting-affiliates' ) ),
				'hierarchical' => false,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => $slug . '-feature', 'with_front' => false ),
			)
		);

		Provider::register_meta();

		if ( get_option( 'tlders_hosting_flush' ) ) {
			$this->seed_terms();
			flush_rewrite_rules( false );
			delete_option( 'tlders_hosting_flush' );
		}

		add_shortcode( 'tlders_hosts', array( $this, 'shortcode_hosts' ) );
		add_shortcode( 'tlders_host', array( $this, 'shortcode_host' ) );
	}

	private function seed_terms(): void {
		if ( wp_count_terms( array( 'taxonomy' => Provider::TAX_TYPE, 'hide_empty' => false ) ) ) {
			return;
		}
		foreach ( array( 'Shared', 'WordPress', 'VPS', 'Cloud', 'Dedicated', 'Reseller' ) as $name ) {
			wp_insert_term( $name, Provider::TAX_TYPE );
		}
	}

	/* ------------------------------------------------------------- Admin UI */

	public function add_meta_box(): void {
		add_meta_box( 'tlders_host_details', __( 'Provider details', 'tlders-hosting-affiliates' ), array( $this, 'render_meta_box' ), Provider::CPT, 'normal', 'high' );
	}

	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'tlders_host_save', 'tlders_host_nonce' );
		$fields = Provider::fields();

		foreach ( Provider::groups() as $group => $title ) {
			echo '<h3 style="margin:1.5em 0 .5em">' . esc_html( $title ) . '</h3><table class="form-table" role="presentation">';
			foreach ( $fields as $key => $field ) {
				if ( $field['group'] !== $group ) {
					continue;
				}
				$id    = 'tlders_host_' . $key;
				$name  = 'tlders_host[' . $key . ']';
				$value = get_post_meta( $post->ID, Provider::META_PREFIX . $key, true );

				echo '<tr><th><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
				switch ( $field['type'] ) {
					case 'boolean':
						printf( '<input type="checkbox" id="%s" name="%s" value="1" %s>', esc_attr( $id ), esc_attr( $name ), checked( (bool) $value, true, false ) );
						break;
					case 'textarea':
						printf( '<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
						break;
					case 'select':
						printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
						foreach ( $field['options'] as $opt => $label ) {
							printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( (string) $value, (string) $opt, false ), esc_html( $label ) );
						}
						echo '</select>';
						break;
					default:
						$type = array( 'number' => 'number', 'integer' => 'number', 'url' => 'url' )[ $field['type'] ] ?? 'text';
						$step = 'number' === $field['type'] ? ' step="0.01" min="0"' : ( 'integer' === $field['type'] ? ' step="1" min="0"' : '' );
						echo wp_kses( sprintf( '<input type="%s" id="%s" name="%s" value="%s" class="%s"%s>', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( 'text' === $type || 'url' === $type ? 'regular-text' : 'small-text' ), $step ), array( 'input' => array( 'type' => true, 'id' => true, 'name' => true, 'value' => true, 'class' => true, 'step' => true, 'min' => true ) ) );
				}
				if ( ! empty( $field['help'] ) ) {
					echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
				}
				echo '</td></tr>';
			}
			echo '</table>';
		}

		$link_id = (int) get_post_meta( $post->ID, Provider::META_LINK_ID, true );
		if ( $link_id && get_post( $link_id ) ) {
			$clicks = LinkSync::clicks( $post->ID );
			printf(
				'<p><strong>%s</strong> <a href="%s">%s</a> · %s</p>',
				esc_html__( 'Tracked link:', 'tlders-hosting-affiliates' ),
				esc_url( (string) get_edit_post_link( $link_id ) ),
				esc_html( Provider::visit_url( $post ) ),
				esc_html( sprintf( /* translators: %d clicks */ _n( '%d click', '%d clicks', (int) $clicks, 'tlders-hosting-affiliates' ), (int) $clicks ) )
			);
		} elseif ( $this->setting( 'auto_link' ) && ! LinkSync::available() ) {
			echo '<p class="description">' . esc_html__( 'Activate TLDers Affiliate Link Manager to get tracked /go/ links and click counts for this provider.', 'tlders-hosting-affiliates' ) . '</p>';
		}
		/** Extra provider settings (TLDers Pro adds the plan table). */
		do_action( 'tlders_host_meta_box', $post );
	}

	public function save_meta( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['tlders_host_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tlders_host_nonce'] ), 'tlders_host_save' ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$input = isset( $_POST['tlders_host'] ) && is_array( $_POST['tlders_host'] ) ? wp_unslash( $_POST['tlders_host'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
		foreach ( Provider::fields() as $key => $field ) {
			$value = Provider::sanitize( $field, $input[ $key ] ?? ( 'boolean' === $field['type'] ? false : '' ) );
			if ( '' === $value || false === $value ) {
				delete_post_meta( $post_id, Provider::META_PREFIX . $key );
			} else {
				update_post_meta( $post_id, Provider::META_PREFIX . $key, $value );
			}
		}

		if ( $this->setting( 'auto_link' ) && 'publish' === $post->post_status ) {
			LinkSync::sync( $post );
		}
		/** After a provider is saved (nonce and capability already checked). */
		do_action( 'tlders_host_saved', $post_id );
	}

	public function columns( array $cols ): array {
		$new = array();
		foreach ( $cols as $key => $label ) {
			if ( 'title' === $key ) {
				$new['tlders_logo'] = '<span class="screen-reader-text">' . esc_html__( 'Logo', 'tlders-hosting-affiliates' ) . '</span>';
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['tlders_price']     = __( 'From', 'tlders-hosting-affiliates' );
				$new['tlders_rating']    = __( 'Rating', 'tlders-hosting-affiliates' );
				$new['tlders_affiliate'] = __( 'Affiliate', 'tlders-hosting-affiliates' );
				$new['tlders_clicks']    = __( 'Clicks', 'tlders-hosting-affiliates' );
			}
		}
		return $new;
	}

	public function column( string $col, int $post_id ): void {
		$p = Provider::get( $post_id, true );
		switch ( $col ) {
			case 'tlders_logo':
				echo get_the_post_thumbnail( $post_id, array( 40, 40 ), array( 'style' => 'width:40px;height:auto' ) );
				break;
			case 'tlders_price':
				echo esc_html( Provider::format_price( $p['price_from'], $p['currency'], $p['billing'] ) ?: '—' );
				break;
			case 'tlders_rating':
				echo esc_html( '' === $p['rating'] ? '—' : number_format_i18n( (float) $p['rating'], 1 ) );
				break;
			case 'tlders_affiliate':
				echo $p['affiliate_url'] ? '<span style="color:#00a32a">✔</span> ' . esc_html( $p['network'] ) : '<span style="color:#b32d2e">✖</span>';
				break;
			case 'tlders_clicks':
				$clicks = LinkSync::clicks( $post_id );
				echo null === $clicks ? '—' : (int) $clicks;
				break;
		}
	}

	/** Affiliate programs overview on the settings page. */
	protected function render_settings_extra(): void {
		/** TLDers Pro adds its tools for this plugin here. */
		do_action( 'tlders_hosting_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo wp_kses( Features::locked( $id ), \TLDers\Core\Module::allowed_html() );
			}
		}
		$providers = get_posts( array( 'post_type' => Provider::CPT, 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );

		echo '<h2>' . esc_html__( 'Affiliate programs', 'tlders-hosting-affiliates' ) . '</h2>';
		if ( ! $providers ) {
			printf( '<p>%s <a href="%s">%s</a></p>', esc_html__( 'No providers yet.', 'tlders-hosting-affiliates' ), esc_url( admin_url( 'post-new.php?post_type=' . Provider::CPT ) ), esc_html__( 'Add the first one', 'tlders-hosting-affiliates' ) );
			return;
		}

		$missing = 0;
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Provider', 'tlders-hosting-affiliates' ) . '</th><th>' . esc_html__( 'Network', 'tlders-hosting-affiliates' ) . '</th><th>' . esc_html__( 'Commission', 'tlders-hosting-affiliates' ) . '</th><th>' . esc_html__( 'Cookie', 'tlders-hosting-affiliates' ) . '</th><th>' . esc_html__( 'Affiliate URL', 'tlders-hosting-affiliates' ) . '</th><th>' . esc_html__( 'Clicks', 'tlders-hosting-affiliates' ) . '</th><th>' . esc_html__( 'Status', 'tlders-hosting-affiliates' ) . '</th></tr></thead><tbody>';
		foreach ( $providers as $post ) {
			$p      = Provider::get( $post, true );
			$clicks = LinkSync::clicks( $post->ID );
			if ( ! $p['affiliate_url'] ) {
				++$missing;
			}
			printf(
				'<tr><td><a href="%s"><strong>%s</strong></a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
				esc_url( (string) get_edit_post_link( $post ) ),
				esc_html( $p['name'] ),
				esc_html( $p['network'] ?: '—' ),
				esc_html( $p['commission'] ?: '—' ),
				esc_html( $p['cookie_days'] ? sprintf( /* translators: %d days */ _n( '%d day', '%d days', (int) $p['cookie_days'], 'tlders-hosting-affiliates' ), (int) $p['cookie_days'] ) : '—' ),
				$p['affiliate_url'] ? '<span style="color:#00a32a">✔</span>' : '<span style="color:#b32d2e">' . esc_html__( 'Missing', 'tlders-hosting-affiliates' ) . '</span>',
				null === $clicks ? '—' : (int) $clicks,
				esc_html( get_post_status_object( $post->post_status )->label ?? $post->post_status )
			);
		}
		echo '</tbody></table>';
		if ( $missing ) {
			/* translators: %d number of providers */
			echo '<p class="description">' . esc_html( sprintf( _n( '%d provider has no affiliate URL; its buttons link to the website directly.', '%d providers have no affiliate URL; their buttons link to the website directly.', $missing, 'tlders-hosting-affiliates' ), $missing ) ) . '</p>';
		}
	}

	/* ------------------------------------------------------------ Front end */

	public function single_content( string $content ): string {
		$position = (string) $this->setting( 'single_box' );
		if ( 'off' === $position || ! is_singular( Provider::CPT ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$p = Provider::get( get_the_ID() );
		if ( ! $p ) {
			return $content;
		}
		$this->enqueue_assets();
		$box = self::kses( '<div class="tlders-tool">' . $this->render()->facts( $p ) . '</div>' );
		return 'bottom' === $position ? $content . $box : $box . $content;
	}

	public function shortcode_hosts( $atts ): string {
		$atts = shortcode_atts(
			array( 'type' => '', 'feature' => '', 'limit' => 12, 'orderby' => 'rating', 'layout' => 'cards', 'filters' => 'yes', 'ids' => '' ),
			$atts,
			'tlders_hosts'
		);

		$providers = Provider::query(
			array(
				'type'    => $atts['type'],
				'feature' => $atts['feature'],
				'limit'   => (int) $atts['limit'],
				'orderby' => $atts['orderby'],
				'ids'     => array_filter( array_map( 'intval', explode( ',', (string) $atts['ids'] ) ) ),
			)
		);
		if ( ! $providers ) {
			return current_user_can( 'edit_posts' ) ? '<p class="tlders-host-empty">' . esc_html__( 'No hosting providers match this shortcode yet.', 'tlders-hosting-affiliates' ) . '</p>' : '';
		}

		$this->enqueue_assets();
		/** Render the list another way (TLDers Pro adds more layouts). Return null for the standard ones. */
		$custom = apply_filters( 'tlders_hosts_render', null, $providers, $atts, $this );
		if ( is_string( $custom ) && '' !== $custom ) {
			return self::kses( $custom );
		}
		$render = $this->render();
		$html   = '<div class="tlders-tool tlders-hosts tlders-hosts--' . esc_attr( 'table' === $atts['layout'] ? 'table' : 'cards' ) . '">';

		if ( 'yes' === $atts['filters'] && count( $providers ) > 1 ) {
			// Only offer the types that are actually present in this list.
			$present = array_unique( array_merge( ...array_map( static fn( $p ) => $p['types'], $providers ) ) );
			$types   = $present ? get_terms( array( 'taxonomy' => Provider::TAX_TYPE, 'slug' => $present, 'hide_empty' => false ) ) : array();
			$html   .= $render->filters( is_array( $types ) ? $types : array() );
		}

		if ( 'table' === $atts['layout'] ) {
			$html .= '<div class="tlders-hosts__scroll">' . $render->table( $providers ) . '</div>';
		} else {
			$html .= '<div class="tlders-hosts__grid">' . implode( '', array_map( array( $render, 'card' ), $providers ) ) . '</div>';
		}
		$html .= '<p class="tlders-hosts__none" hidden>' . esc_html__( 'No providers match your filters.', 'tlders-hosting-affiliates' ) . '</p>';
		return self::kses( $html . '</div>' );
	}

	public function shortcode_host( $atts ): string {
		$atts = shortcode_atts( array( 'slug' => '', 'id' => '', 'show' => 'card', 'text' => '' ), $atts, 'tlders_host' );
		$p    = Provider::find( (string) ( $atts['id'] ?: $atts['slug'] ) );
		if ( ! $p ) {
			return '';
		}
		$this->enqueue_assets();
		$render = $this->render();

		// Inline outputs get an inline wrapper so they still pick up the shared --tlders-* styles.
		$inline = static fn( string $html ): string => '' === $html ? '' : '<span class="tlders-tool tlders-inline">' . $html . '</span>';

		/** Other show= outputs (TLDers Pro adds show="plans"). Return null to fall back to the card. */
		$custom = apply_filters( 'tlders_host_show', null, (string) $atts['show'], $p, $atts );
		if ( is_string( $custom ) && '' !== $custom ) {
			return self::kses( $custom );
		}

		switch ( $atts['show'] ) {
			case 'button':
				return self::kses( $inline( $render->button( $p, (string) $atts['text'] ) ) );
			case 'price':
				return self::kses( $inline( $render->price( $p ) ) );
			case 'rating':
				return self::kses( $inline( $render->rating( $p ) ) );
			case 'coupon':
				return self::kses( '<div class="tlders-tool">' . $render->coupon( $p ) . '</div>' );
			case 'facts':
				return self::kses( '<div class="tlders-tool">' . $render->facts( $p ) . '</div>' );
			default:
				return self::kses( '<div class="tlders-tool tlders-hosts">' . $render->card( $p ) . '</div>' );
		}
	}
}
