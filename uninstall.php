<?php
/**
 * TLDers Hosting Affiliates uninstall.
 *
 * Providers, their terms and settings are kept unless "Delete a TLDers plugin's data when the plugin is deleted" is ticked on the TLDers dashboard. Tracked /go/ links stay in the Link Manager.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;


if ( ! get_option( 'tlders_delete_data' ) ) {
	return;
}

global $wpdb;
foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'tlders_host' ) ) as $id ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_delete_post( (int) $id, true );
}
delete_option( 'tlders_hosting' );
foreach ( array( 'tlders_host_type', 'tlders_host_feature' ) as $tax ) {
	foreach ( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'ids' ) ) ?: array() as $t ) {
		wp_delete_term( (int) $t, $tax );
	}
}
