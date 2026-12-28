<?php
/**
 * Öffentliche Schnittstelle des Formulars: Belegung abfragen und anmelden.
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Läuft über admin-ajax.php, weil manche Websites die REST-API für Gäste sperren.
 */
final class Helfer_Anmeldung_Signup {

	const NONCE = 'helfer_anmeldung_signup';

	/**
	 * Zeitfenster der Begrenzung je Anschluss in Sekunden.
	 */
	const WINDOW = 600;

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
			add_action( $prefix . 'helfer_anmeldung_status', array( __CLASS__, 'ajax_status' ) );
			add_action( $prefix . 'helfer_anmeldung_signup', array( __CLASS__, 'ajax_signup' ) );
		}
	}

	/**
	 * Belegung ausgeben.
	 */
	public static function ajax_status() {
		wp_send_json_success( self::status() );
	}

	/**
	 * Alles, was das Formular braucht: künftige Dienste mit ihrer Belegung, nur Zahlen, keine Namen.
	 *
	 * Die Prüfsumme (Nonce) kommt hier mit statt im HTML der Seite, damit das Formular auch auf Seiten funktioniert, die ein
	 * Cache-Plugin tagelang vorhält.
	 *
	 * @return array
	 */
	private static function status() {
		$settings = Helfer_Anmeldung_Settings::get();
		$services = Helfer_Anmeldung_Services::all();
		$counts   = Helfer_Anmeldung_Registrations::counts();
		$status   = array(
			'nonce'  => wp_create_nonce( self::NONCE ),
			'open'   => false,
			'aufbau' => array(),
			'abbau'  => array(),
			'date'   => '' !== $settings['event_date'] ? Helfer_Anmeldung_Services::day_label( $settings['event_date'], get_option( 'date_format' ) ) : '',
			'slots'  => array(),
			'areas'  => array(),
		);

		$cells = array();
		foreach ( $services as $id => $service ) {
			if ( $service['past'] ) {
				continue;
			}
			$status['open'] = $settings['open'];
			$entry          = array(
				'id'    => $service['offer'],
				'label' => Helfer_Anmeldung_Services::label( $service ),
			);
			if ( 'event' === $service['type'] ) {
				$cells[ $id ] = $entry + array(
					'slot'  => $service['slot'],
					'count' => $counts[ $id ] ?? 0,
					'limit' => $service['limit'],
				);
			} else {
				$status[ $service['type'] ][] = $entry + array(
					'day'  => Helfer_Anmeldung_Services::day_label( $service['date'] ),
					'hint' => $service['hint'],
				);
			}
		}

		if ( $cells ) {
			foreach ( $settings['time_slots'] as $slot ) {
				$status['slots'][] = Helfer_Anmeldung_Services::slot_label( $slot['start'] . '-' . $slot['end'] );
			}
			foreach ( $settings['areas'] as $area ) {
				$row = array(
					'name'        => $area['name'],
					'description' => $area['description'],
					'highlight'   => $area['highlight'],
					'text'        => '' !== $area['highlight'] ? Helfer_Anmeldung_Settings::text_color( $area['highlight'] ) : '',
					'cells'       => array(),
				);
				foreach ( $settings['time_slots'] as $slot ) {
					$row['cells'][] = $cells[ Helfer_Anmeldung_Services::id( 'event', $slot['id'], $area['id'] ) ];
				}
				$status['areas'][] = $row;
			}
		}
		return $status;
	}

	/**
	 * Anmeldung prüfen und speichern.
	 */
	public static function ajax_signup() {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			self::fail( 'nonce', __( 'Die Seite war zu lange offen. Bitte neu laden und noch einmal versuchen.', 'wp-helfer-anmeldung' ), 403 );
		}
		if ( self::too_many() ) {
			self::fail( 'limit', __( 'Von diesem Anschluss kamen gerade sehr viele Anmeldungen. Bitte in zehn Minuten noch einmal versuchen.', 'wp-helfer-anmeldung' ), 429 );
		}

		$input = wp_unslash( $_POST );

		// Unsichtbares Feld: Nur Programme füllen es aus. Eine klare Meldung, falls es doch einmal ein Browser war.
		if ( '' !== Helfer_Anmeldung_Settings::line( $input['helfer_anmeldung_leer'] ?? '' ) ) {
			self::fail( 'spam', __( 'Nicht gespeichert: Ein unsichtbares Feld war ausgefüllt. Bitte die Seite neu laden und das Formular ohne automatisches Ausfüllen absenden.', 'wp-helfer-anmeldung' ), 400 );
		}

		$person  = self::person( $input );
		$attempt = Helfer_Anmeldung_Settings::line( $input['attempt'] ?? '' );
		$attempt = preg_match( '/^[0-9a-f]{32}$/', $attempt ) ? $attempt : '';

		$result = Helfer_Anmeldung_Registrations::with_lock(
			static function () use ( $person, $attempt, $input ) {
				$services = self::services( $input['services'] ?? array() );
				$numbers  = is_wp_error( $services ) ? $services : Helfer_Anmeldung_Registrations::add( $person, $services, $attempt );
				return is_wp_error( $numbers ) ? $numbers : compact( 'services', 'numbers' );
			}
		);
		if ( is_wp_error( $result ) ) {
			self::fail( $result->get_error_code(), $result->get_error_message(), $result->get_error_data() );
		}

		if ( $result['numbers'] ) {
			$doubles = Helfer_Anmeldung_Registrations::doubles( Helfer_Anmeldung_Registrations::all() );
			Helfer_Anmeldung_Mail::notify( $person, $result['services'], (bool) array_intersect_key( $doubles, array_flip( $result['numbers'] ) ) );
		}

		wp_send_json_success( array( 'booked' => array_values( array_map( array( 'Helfer_Anmeldung_Services', 'label' ), $result['services'] ) ) ) + self::status() );
	}

	/**
	 * Angaben zur Person prüfen.
	 *
	 * @param array $input Eingaben ohne Schrägstriche.
	 * @return array
	 */
	private static function person( array $input ) {
		$name  = Helfer_Anmeldung_Settings::line( $input['name'] ?? '' );
		$email = Helfer_Anmeldung_Settings::line( $input['email'] ?? '', 255 );
		$phone = Helfer_Anmeldung_Settings::line( $input['phone'] ?? '' );

		if ( ! preg_match( '/\p{L}/u', $name ) ) {
			self::fail( 'name', __( 'Bitte Vor- und Nachnamen eintragen.', 'wp-helfer-anmeldung' ), 400 );
		}
		// Der Name landet in Mails an die Organisation: keine Adressen und kein HTML annehmen, siehe auch Helfer_Anmeldung_Mail::body().
		if ( preg_match( '~://|www\.|[<>@]~i', $name ) ) {
			self::fail( 'name', __( 'Bitte nur den Namen eintragen, ohne Internet- oder E-Mail-Adresse.', 'wp-helfer-anmeldung' ), 400 );
		}
		if ( '' !== $email && ( strlen( $email ) > 150 || ! is_email( $email ) ) ) {
			self::fail( 'email', __( 'Bitte die E-Mail-Adresse prüfen.', 'wp-helfer-anmeldung' ), 400 );
		}
		if ( '' !== $phone && ! preg_match( '~^[0-9+()/. \-]{4,40}$~', $phone ) ) {
			self::fail( 'phone', __( 'Bitte die Telefonnummer prüfen.', 'wp-helfer-anmeldung' ), 400 );
		}
		return compact( 'name', 'email', 'phone' );
	}

	/**
	 * Gewählte Dienste prüfen. Gültig ist nur, was es laut Einstellungen genau so noch gibt.
	 *
	 * @param mixed $offers Eingabe.
	 * @return array|WP_Error Einträge aus Helfer_Anmeldung_Services::all().
	 */
	private static function services( $offers ) {
		$all    = Helfer_Anmeldung_Services::all();
		$ids    = array_flip( wp_list_pluck( $all, 'offer' ) );
		$chosen = array();

		if ( ! Helfer_Anmeldung_Settings::get()['open'] ) {
			return new WP_Error( 'closed', Helfer_Anmeldung_Settings::text( 'closed' ), 409 );
		}
		foreach ( is_array( $offers ) ? $offers : array() as $offer ) {
			$id = is_string( $offer ) ? ( $ids[ $offer ] ?? '' ) : '';
			if ( '' === $id || $all[ $id ]['past'] ) {
				return new WP_Error( 'changed', __( 'Das Angebot hat sich inzwischen geändert. Bitte die Auswahl prüfen.', 'wp-helfer-anmeldung' ), 409 );
			}
			foreach ( $chosen as $other_id => $other ) {
				if ( $other_id !== $id && Helfer_Anmeldung_Services::overlap( $other['slot'], $all[ $id ]['slot'] ) ) {
					return new WP_Error( 'overlap', __( 'Zwei der gewählten Dienste überschneiden sich.', 'wp-helfer-anmeldung' ), 409 );
				}
			}
			$chosen[ $id ] = $all[ $id ];
		}
		if ( ! $chosen ) {
			return new WP_Error( 'services', __( 'Bitte mindestens einen Dienst auswählen.', 'wp-helfer-anmeldung' ), 400 );
		}
		return $chosen;
	}

	/**
	 * Fehler melden, immer mit aktueller Belegung.
	 *
	 * @param string $code    Kurzname für das Formular.
	 * @param string $message Meldung.
	 * @param int    $status  HTTP-Status.
	 */
	private static function fail( $code, $message, $status ) {
		wp_send_json_error( compact( 'code', 'message' ) + self::status(), $status );
	}

	/**
	 * Zu viele Versuche von einem Anschluss? Bremst Skripte, die Formular und Postfach fluten.
	 *
	 * Gespeichert wird nur eine Prüfsumme der IP-Adresse. Sie zählt zehn Minuten, danach räumt WordPress sie beim täglichen
	 * Aufräumen weg.
	 *
	 * @return bool
	 */
	private static function too_many() {
		/**
		 * Höchstzahl der Versuche je Anschluss in zehn Minuten, 0 schaltet die Begrenzung ab.
		 *
		 * Großzügig gewählt, weil in Firmen und Schulen viele Menschen hinter derselben Adresse sitzen.
		 *
		 * @param int $limit Höchstzahl.
		 */
		$limit = (int) apply_filters( 'helfer_anmeldung_rate_limit', 30 );

		/**
		 * IP-Adresse des Besuchers. Hinter einem Proxy steht hier dessen Adresse, dann per Filter die echte liefern.
		 *
		 * @param string $ip Adresse.
		 */
		$ip = (string) apply_filters( 'helfer_anmeldung_client_ip', sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );

		if ( $limit < 1 || '' === $ip ) {
			return false;
		}
		if ( false !== strpos( $ip, ':' ) ) {
			// Ein IPv6-Anschluss hat ein ganzes /64-Netz, einzelne Adressen zu zählen brächte nichts.
			$ip = wp_privacy_anonymize_ip( $ip );
		}

		$key   = 'helfer_anmeldung_limit_' . substr( wp_hash( $ip . '|' . intdiv( time(), self::WINDOW ) ), 0, 20 );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return true;
		}
		set_transient( $key, $count + 1, self::WINDOW );
		return false;
	}
}
