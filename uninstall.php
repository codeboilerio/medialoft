<?php
/**
 * Uninstall: removes folders and settings only when "Delete folders and settings" is on. Files are never touched.
 *
 * @package Medialoft
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$medialoft_settings = get_option( 'medialoft_settings', array() );
if ( ! is_array( $medialoft_settings ) || empty( $medialoft_settings['delete_data'] ) ) {
	return;
}

global $wpdb;
// Every Medialoft folder taxonomy (the media one, and any an add-on made). Not registered during uninstall,
// so the rows are removed directly.
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$medialoft_tt = $wpdb->get_results( $wpdb->prepare( "SELECT term_taxonomy_id, term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy LIKE %s", $wpdb->esc_like( 'medialoft_' ) . '%' ) );
foreach ( $medialoft_tt as $medialoft_row ) {
	$wpdb->delete( $wpdb->term_relationships, array( 'term_taxonomy_id' => (int) $medialoft_row->term_taxonomy_id ) );
	$wpdb->delete( $wpdb->term_taxonomy, array( 'term_taxonomy_id' => (int) $medialoft_row->term_taxonomy_id ) );
	$wpdb->delete( $wpdb->termmeta, array( 'term_id' => (int) $medialoft_row->term_id ) );
	$wpdb->delete( $wpdb->terms, array( 'term_id' => (int) $medialoft_row->term_id ) );
}
// phpcs:enable
delete_option( 'medialoft_settings' );
