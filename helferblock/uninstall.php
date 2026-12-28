<?php
/**
 * Beim Löschen des Plugins alle Anmeldungen und Einstellungen entfernen. WordPress weist vorher darauf hin.
 *
 * @package Helferblock
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Daten der aktuellen Website löschen.
 */
function helferblock_uninstall() {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- eigene Tabelle, fester Name.
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'helferblock' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_helferblock_limit_' ) . '%', $wpdb->esc_like( '_transient_timeout_helferblock_limit_' ) . '%' ) );
	// phpcs:enable
	delete_option( 'helferblock_settings' );
	delete_option( 'helferblock_export_token' );
	delete_option( 'helferblock_db_version' );
}

/**
 * Tabellen früher gelöschter Websites im Netzwerk entfernen. Sie bleiben stehen, wenn das Plugin beim Löschen der Website
 * nicht netzwerkweit aktiv war. Gelöscht ist eine Website, wenn auch ihre Optionen fehlen.
 */
function helferblock_drop_leftovers() {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- eigene Tabellen, Name per Muster geprüft.
	foreach ( $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->base_prefix ) . '%' . $wpdb->esc_like( '_helferblock' ) ) ) as $table ) {
		if ( preg_match( '/^(' . preg_quote( $wpdb->base_prefix, '/' ) . '\d+_)helferblock$/i', $table, $match )
			&& ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $match[1] . 'options' ) ) ) ) {
			$wpdb->query( "DROP TABLE IF EXISTS `$table`" );
		}
	}
	// phpcs:enable
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $helferblock_site ) {
		switch_to_blog( $helferblock_site );
		helferblock_uninstall();
		restore_current_blog();
	}
	helferblock_drop_leftovers();
} else {
	helferblock_uninstall();
}
