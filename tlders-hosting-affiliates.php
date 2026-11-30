<?php
/**
 * Plugin Name:       TLDers Hosting Affiliates
 * Plugin URI:        https://tlders.com/
 * Description:       Hosting provider directory with plans, pricing, coupons and affiliate program management. Shortcodes: [tlders_hosts] [tlders_host]
 * Version:           0.2.2
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-hosting-affiliates
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'tlders_core_loaded',
	static function (): void {
		if ( version_compare( TLDERS_CORE_VERSION, '0.3.0', '<' ) ) {
			add_action( 'admin_notices', static fn() => print '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Hosting Affiliates needs TLDers Core 0.3.0 or newer. Please update TLDers Core.', 'tlders-hosting-affiliates' ) . '</p></div>' );
			return;
		}
		require_once __DIR__ . '/src/Provider.php';
		require_once __DIR__ . '/src/LinkSync.php';
		require_once __DIR__ . '/src/Render.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\Hosting\Module( __FILE__ ) )->boot();
	}
);

register_activation_hook(
	__FILE__,
	static function (): void {
		update_option( 'tlders_hosting_flush', 1 ); // Flushed on the next init, once the post type is registered.
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Hosting Affiliates requires the TLDers Core plugin.', 'tlders-hosting-affiliates' ) . '</p></div>';
		}
	}
);
