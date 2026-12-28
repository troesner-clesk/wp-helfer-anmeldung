<?php
/**
 * Anmeldungen in der Datenbank.
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Eigene Tabelle, eine Zeile je Person und Dienst.
 *
 * Die Spalte service hält die Kennung des Dienstes, label seine Beschreibung zum Zeitpunkt der Anmeldung. Sie wird nur
 * gebraucht, wenn der Dienst später aus den Einstellungen verschwindet.
 */
final class Helfer_Anmeldung_Registrations {

	const DB_VERSION        = '1';
	const DB_VERSION_OPTION = 'helfer_anmeldung_db_version';

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		// Ein Update per ZIP und neue Websites im Netzwerk lösen keinen Aktivierungs-Hook aus.
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 5 );
		add_filter( 'wpmu_drop_tables', array( __CLASS__, 'drop_with_site' ), 10, 2 );
	}

	/**
	 * Name der Tabelle.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'helfer_anmeldung';
	}

	/**
	 * Tabelle anlegen oder anpassen, falls die Version nicht stimmt.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( self::DB_VERSION_OPTION ) ) {
			self::install();
		}
	}

	/**
	 * Tabelle und Beispiel-Einstellungen anlegen.
	 */
	public static function install() {
		global $wpdb;
		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(
			"CREATE TABLE $table (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				service varchar(40) NOT NULL,
				label varchar(255) NOT NULL DEFAULT '',
				name varchar(150) NOT NULL,
				email varchar(150) NOT NULL DEFAULT '',
				phone varchar(50) NOT NULL DEFAULT '',
				attempt varchar(32) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY service (service),
				KEY email (email),
				KEY attempt (attempt)
			) $collate;"
		);

		Helfer_Anmeldung_Settings::install_example();

		// Erst als eingerichtet merken, wenn es die Tabelle wirklich gibt. Sonst versucht es der nächste Aufruf wieder.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- eigene Tabelle.
		if ( 0 === strcasecmp( $table, (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) ) {
			update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
		}
	}

	/**
	 * Wird eine Website im Netzwerk gelöscht, geht ihre Tabelle mit.
	 *
	 * @param string[] $tables  Tabellen, die WordPress löscht.
	 * @param int      $site_id Nummer der Website.
	 * @return string[]
	 */
	public static function drop_with_site( $tables, $site_id ) {
		global $wpdb;
		$tables[] = $wpdb->get_blog_prefix( $site_id ) . 'helfer_anmeldung';
		return $tables;
	}

	/**
	 * Alle Anmeldungen in der Reihenfolge der Dienste, darin nach Name. Entfernte Dienste stehen am Ende.
	 *
	 * @return array
	 */
	public static function all() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- eigene Tabelle, fester Name, keine Eingaben.
		$rows   = $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY service, name, id', ARRAY_A );
		$order  = array_flip( array_keys( Helfer_Anmeldung_Services::all() ) );
		$groups = array();
		foreach ( (array) $rows as $row ) {
			$groups[ $order[ $row['service'] ] ?? PHP_INT_MAX ][] = $row;
		}
		ksort( $groups );
		return $groups ? array_merge( ...array_values( $groups ) ) : array();
	}

	/**
	 * Zahl der Anmeldungen je Dienst, Kennung => Anzahl.
	 *
	 * @return int[]
	 */
	public static function counts() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- eigene Tabelle, fester Name, keine Eingaben.
		$rows = $wpdb->get_results( 'SELECT service, COUNT(*) AS total FROM ' . self::table() . ' GROUP BY service', ARRAY_A );
		return array_map( 'intval', array_column( (array) $rows, 'total', 'service' ) );
	}

	/**
	 * Eine Person für mehrere Dienste eintragen, ganz oder gar nicht. Gehört unter with_lock().
	 *
	 * Geht die Antwort unterwegs verloren, schickt das Formular denselben Versuch noch einmal. Dann gilt der letzte Stand,
	 * gespeichert wird nichts doppelt. Mit vorhandenen Namen wird bewusst nicht verglichen: Zwei Menschen können gleich
	 * heißen, und Fremde sollen nicht herausfinden, wer angemeldet ist.
	 *
	 * @param array  $person   Angaben: name, email, phone.
	 * @param array  $services Einträge aus Helfer_Anmeldung_Services::all().
	 * @param string $attempt  Zufällige Kennung des Versuchs, leer ohne Schutz vor Wiederholung.
	 * @return int[]|WP_Error Nummern der neuen Anmeldungen.
	 */
	public static function add( array $person, array $services, $attempt = '' ) {
		$stored = self::by_attempt( $attempt );
		if ( $stored && ! array_diff_key( $stored, $services ) && ! array_diff_key( $services, $stored ) && ! array_diff_assoc( $person, reset( $stored ) ) ) {
			return array();
		}
		array_map( array( __CLASS__, 'delete' ), array_column( $stored, 'id' ) );

		$counts = self::counts();
		foreach ( $services as $id => $service ) {
			if ( $service['limit'] && ( $counts[ $id ] ?? 0 ) >= $service['limit'] ) {
				return new WP_Error(
					'full',
					sprintf(
						/* translators: %s: Dienst, etwa „Empfang, 10:00 – 12:00 Uhr“ */
						__( 'Inzwischen voll besetzt: %s. Diese Anmeldung wurde nicht gespeichert, bitte die Auswahl anpassen.', 'wp-helfer-anmeldung' ),
						Helfer_Anmeldung_Services::label( $service )
					),
					409
				);
			}
		}

		$numbers = array();
		foreach ( $services as $id => $service ) {
			$number = self::insert( $person, $id, Helfer_Anmeldung_Services::label( $service ), $attempt );
			if ( ! $number ) {
				array_map( array( __CLASS__, 'delete' ), $numbers );
				return new WP_Error( 'database', __( 'Die Anmeldung ließ sich nicht speichern. Bitte später noch einmal versuchen.', 'wp-helfer-anmeldung' ), 503 );
			}
			$numbers[] = $number;
		}
		return $numbers;
	}

	/**
	 * Eine Zeile speichern.
	 *
	 * @param array  $person  Angaben zur Person.
	 * @param string $service Kennung des Dienstes.
	 * @param string $label   Beschreibung des Dienstes.
	 * @param string $attempt Kennung des Versuchs.
	 * @return int Nummer der Anmeldung, 0 bei einem Fehler.
	 */
	private static function insert( array $person, $service, $label, $attempt ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- eigene Tabelle.
		$done = $wpdb->insert(
			self::table(),
			array(
				'service'    => $service,
				'label'      => mb_substr( $label, 0, 255 ),
				'name'       => $person['name'],
				'email'      => $person['email'],
				'phone'      => $person['phone'],
				'attempt'    => $attempt,
				'created_at' => current_time( 'mysql', true ),
			)
		);
		return $done ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Was ein Versuch schon gespeichert hat, Kennung des Dienstes => Zeile.
	 *
	 * @param string $attempt Kennung des Versuchs.
	 * @return array
	 */
	private static function by_attempt( $attempt ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- eigene Tabelle, fester Name.
		$rows = '' === $attempt ? array() : $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE attempt = %s', $attempt ), ARRAY_A );
		return array_column( (array) $rows, null, 'service' );
	}

	/**
	 * Eine Anmeldung löschen.
	 *
	 * @param int $id Nummer.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- eigene Tabelle.
		return (bool) $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Alle Anmeldungen löschen.
	 *
	 * @return int Zahl der gelöschten Anmeldungen.
	 */
	public static function delete_all() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- eigene Tabelle, fester Name, keine Eingaben.
		return (int) $wpdb->query( 'DELETE FROM ' . self::table() );
	}

	/**
	 * Anmeldungen zu einer E-Mail-Adresse, für die Datenschutz-Werkzeuge von WordPress.
	 *
	 * @param string $email Adresse.
	 * @return array
	 */
	public static function by_email( $email ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- eigene Tabelle, fester Name.
		$rows = '' === $email ? array() : $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE email = %s ORDER BY id', $email ), ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Anmeldungen, bei denen derselbe Name zur selben Zeit noch einmal steht, Nummer => true.
	 *
	 * Das Formular verrät niemandem, ob ein Name schon eingetragen ist. Die Organisation bekommt den Hinweis hier.
	 *
	 * @param array $rows Anmeldungen.
	 * @return true[]
	 */
	public static function doubles( array $rows ) {
		$services = Helfer_Anmeldung_Services::all();
		$people   = array();
		foreach ( $rows as $row ) {
			$slot = $services[ $row['service'] ]['slot'] ?? '';
			$people[ strtolower( remove_accents( $row['name'] ) ) ][ '' !== $slot ? $slot : $row['service'] ][] = (int) $row['id'];
		}

		// Verglichen werden die verschiedenen Zeiten einer Person, nicht alle Zeilen. So bleibt es auch bei Tausenden schnell.
		$doubles = array();
		foreach ( $people as $times ) {
			foreach ( $times as $time => $ids ) {
				$total = count( $ids );
				foreach ( $times as $other => $others ) {
					$total += $other !== $time && Helfer_Anmeldung_Services::overlap( $time, $other ) ? count( $others ) : 0;
				}
				if ( $total > 1 ) {
					$doubles += array_fill_keys( $ids, true );
				}
			}
		}
		return $doubles;
	}

	/**
	 * Aufgabe allein ausführen: Prüfen und Speichern gehören zusammen, sonst bekommen zwei gleichzeitige Anmeldungen
	 * denselben Platz. Auch die Einstellungen werden so gespeichert.
	 *
	 * @param callable $callback Aufgabe.
	 * @return mixed Ergebnis der Aufgabe oder WP_Error.
	 */
	public static function with_lock( callable $callback ) {
		global $wpdb;
		$name = 'helfer_anmeldung_' . md5( DB_NAME . self::table() );

		// SQLite (etwa in WordPress Playground) kennt GET_LOCK nicht und liefert null, dort geht es ohne Sperre weiter.
		$quiet = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Sperre der Datenbank.
		$locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $name ) );
		$wpdb->suppress_errors( $quiet );

		if ( '0' === (string) $locked ) {
			return new WP_Error( 'busy', __( 'Gerade melden sich viele gleichzeitig an. Bitte noch einmal versuchen.', 'wp-helfer-anmeldung' ), 503 );
		}

		try {
			Helfer_Anmeldung_Settings::refresh();
			return $callback();
		} finally {
			if ( $locked ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Sperre der Datenbank.
				$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
			}
		}
	}
}
