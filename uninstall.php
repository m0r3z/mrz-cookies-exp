<?php
/**
 * Nettoyage à la désinstallation : réglages, dernière analyse, journal de preuve
 * et sa purge planifiée.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mrzco_settings' );
delete_option( 'mrzco_scan' );
delete_option( 'mrzco_db_version' );
wp_clear_scheduled_hook( 'mrzco_purge_log' );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- suppression de la table propre au plugin.
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'mrzco_log' );
