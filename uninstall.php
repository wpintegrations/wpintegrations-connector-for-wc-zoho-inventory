<?php
/**
 * Removes tables, options and cron events when the plugin is deleted.
 *
 * @package WPIntegrations\WcZohoInventory
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Both editions share this data. Bail on an installed Pro copy, not just an
 * active one: a bulk delete can remove this plugin while Pro is momentarily
 * deactivated, taking Pro's tokens and integrations with it.
 */
$wpi_wczi_pro = 'wpintegrations-connector-for-wc-zoho-inventory-pro/wpintegrations-connector-for-wc-zoho-inventory-pro.php';

$wpi_wczi_active = (array) get_option( 'active_plugins', array() );
$wpi_wczi_shared = in_array( $wpi_wczi_pro, $wpi_wczi_active, true )
	|| ( is_multisite() && array_key_exists( $wpi_wczi_pro, (array) get_site_option( 'active_sitewide_plugins', array() ) ) )
	|| file_exists( WP_PLUGIN_DIR . '/' . $wpi_wczi_pro );

if ( $wpi_wczi_shared ) {
	return;
}

global $wpdb;

// Plugin tables. Names are constants, not user input.
foreach ( array( 'wpi_wczi_flows', 'wpi_wczi_logs', 'wpi_wczi_jobs' ) as $wpi_wczi_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall cleanup of plugin-owned tables.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $wpi_wczi_table ) );
}

// Options.
delete_option( 'wpi_wczi_settings' );
delete_option( 'wpi_wczi_version' );
delete_option( 'wpi_wczi_migrations' );
delete_option( 'wpi_wczi_recent_shapes' );
delete_option( 'wpi_wczi_review_dismissed' );

// Transients: the order-field cache, plus cached Zoho lookups swept by prefix.
delete_transient( 'wpi_wczi_wc_fields' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall cleanup.
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '\_transient\_wpi\_wczi\_api\_%'
	    OR option_name LIKE '\_transient\_timeout\_wpi\_wczi\_api\_%'"
);

// Cron events.
wp_clear_scheduled_hook( 'wpi_wczi_queue_tick' );
wp_clear_scheduled_hook( 'wpi_wczi_daily_purge' );
