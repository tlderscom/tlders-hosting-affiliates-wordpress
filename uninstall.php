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
foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'tlders_host' ) ) as $tlders_id ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_delete_post( (int) $tlders_id, true );
}
delete_option( 'tlders_hosting' );
foreach ( array( 'tlders_host_type', 'tlders_host_feature' ) as $tlders_tax ) {
	// The taxonomy isn't registered while a plugin is being deleted, and WordPress won't list or delete its terms until it is.
	register_taxonomy( $tlders_tax, array() );
	$tlders_terms = get_terms( array( 'taxonomy' => $tlders_tax, 'hide_empty' => false, 'fields' => 'ids' ) );
	foreach ( is_array( $tlders_terms ) ? $tlders_terms : array() as $tlders_t ) {
		wp_delete_term( (int) $tlders_t, $tlders_tax );
	}
	delete_option( $tlders_tax . '_children' );
}
