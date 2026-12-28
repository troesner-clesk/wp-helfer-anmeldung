<?php
/**
 * Anbindung an die Datenschutz-Werkzeuge von WordPress.
 *
 * @package Helferblock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Auskunft und Löschung über „Werkzeuge“, Textvorschlag für die Datenschutzerklärung.
 */
final class Helferblock_Privacy {

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	/**
	 * Auskunft anmelden.
	 *
	 * @param array $exporters Vorhandene Einträge.
	 * @return array
	 */
	public static function exporters( $exporters ) {
		$exporters['helferblock'] = array(
			'exporter_friendly_name' => __( 'Helfer-Anmeldungen', 'helferblock' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Löschung anmelden.
	 *
	 * @param array $erasers Vorhandene Einträge.
	 * @return array
	 */
	public static function erasers( $erasers ) {
		$erasers['helferblock'] = array(
			'eraser_friendly_name' => __( 'Helfer-Anmeldungen', 'helferblock' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Auskunft zu einer E-Mail-Adresse.
	 *
	 * @param string $email Adresse.
	 * @return array
	 */
	public static function export( $email ) {
		$data     = array();
		$services = Helferblock_Services::all();
		foreach ( Helferblock_Registrations::by_email( $email ) as $row ) {
			$labels = array(
				__( 'Dienst', 'helferblock' )        => isset( $services[ $row['service'] ] ) ? Helferblock_Services::label( $services[ $row['service'] ] ) : $row['label'],
				__( 'Name', 'helferblock' )          => $row['name'],
				__( 'E-Mail', 'helferblock' )        => $row['email'],
				__( 'Telefon', 'helferblock' )       => $row['phone'],
				__( 'Angemeldet am', 'helferblock' ) => get_date_from_gmt( $row['created_at'], 'd.m.Y H:i' ),
			);
			$item   = array();
			foreach ( $labels as $name => $value ) {
				// WordPress erwartet hier HTML.
				$item[] = array(
					'name'  => $name,
					'value' => esc_html( $value ),
				);
			}
			$data[] = array(
				'group_id'    => 'helferblock',
				'group_label' => __( 'Helfer-Anmeldungen', 'helferblock' ),
				'item_id'     => 'helferblock-' . $row['id'],
				'data'        => $item,
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Anmeldungen zu einer E-Mail-Adresse löschen.
	 *
	 * @param string $email Adresse.
	 * @return array
	 */
	public static function erase( $email ) {
		$removed = 0;
		foreach ( Helferblock_Registrations::by_email( $email ) as $row ) {
			$removed += (int) Helferblock_Registrations::delete( (int) $row['id'] );
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Textvorschlag unter Einstellungen > Datenschutz.
	 */
	public static function policy() {
		wp_add_privacy_policy_content(
			__( 'Helferblock', 'helferblock' ),
			wpautop( esc_html__( 'Wer sich als Helfer anmeldet, übermittelt Name, gewählte Dienste und den Zeitpunkt der Anmeldung, freiwillig auch E-Mail-Adresse und Telefonnummer. Diese Angaben verwenden wir nur, um die Veranstaltung zu organisieren. Sie werden auf dieser Website gespeichert, per E-Mail an die Organisation gesendet und nach der Veranstaltung gelöscht. Zum Schutz vor Missbrauch wird vorübergehend eine Prüfsumme der IP-Adresse gespeichert und spätestens nach etwa einem Tag gelöscht.', 'helferblock' ) )
		);
	}
}
