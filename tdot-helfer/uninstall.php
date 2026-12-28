<?php
/**
 * Beim Löschen des Plugins alle Anmeldungen und Einstellungen entfernen. WordPress weist vorher darauf hin.
 *
 * @package TDOT_Helfer
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Daten der aktuellen Website löschen.
 */
function tdot_helfer_uninstall() {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- eigene Tabelle, fester Name.
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'tdot_helfer' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_tdot_limit_' ) . '%', $wpdb->esc_like( '_transient_timeout_tdot_limit_' ) . '%' ) );
	// phpcs:enable
	delete_option( 'tdot_helfer_settings' );
	delete_option( 'tdot_helfer_export_token' );
	delete_option( 'tdot_helfer_db_version' );
}

/**
 * Tabellen früher gelöschter Websites im Netzwerk entfernen. Sie bleiben stehen, wenn das Plugin beim Löschen der Website
 * nicht netzwerkweit aktiv war. Gelöscht ist eine Website, wenn auch ihre Optionen fehlen.
 */
function tdot_helfer_drop_leftovers() {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- eigene Tabellen, Name per Muster geprüft.
	foreach ( $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->base_prefix ) . '%' . $wpdb->esc_like( '_tdot_helfer' ) ) ) as $table ) {
		if ( preg_match( '/^(' . preg_quote( $wpdb->base_prefix, '/' ) . '\d+_)tdot_helfer$/i', $table, $match )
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
	) as $tdot_helfer_site ) {
		switch_to_blog( $tdot_helfer_site );
		tdot_helfer_uninstall();
		restore_current_blog();
	}
	tdot_helfer_drop_leftovers();
} else {
	tdot_helfer_uninstall();
}
