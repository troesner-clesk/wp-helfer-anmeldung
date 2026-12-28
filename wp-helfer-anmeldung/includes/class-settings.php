<?php
/**
 * Einstellungen: Vorgaben, Lesen, Bereinigen.
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Alle Einstellungen liegen in einer Option, der Schlüssel für den Excel-Link in einer zweiten.
 *
 * Zeitslots, Bereiche und Tage haben eine feste Kennung (id). Daran hängen die Anmeldungen, deshalb lassen sich Namen,
 * Uhrzeiten und Tage jederzeit ändern. Gespeichert wird reiner Text, maskiert wird erst bei der Ausgabe.
 */
final class Helfer_Anmeldung_Settings {

	const OPTION = 'helfer_anmeldung_settings';

	/**
	 * Schlüssel für den geheimen Excel-Link. Fehlt er, gibt es den Link nicht.
	 */
	const TOKEN_OPTION = 'helfer_anmeldung_export_token';

	const ACCENT = '#0f766e';

	/**
	 * Leere Grundstruktur, ergänzt fehlende Angaben beim Lesen.
	 *
	 * @return array
	 */
	private static function defaults() {
		return array(
			'open'       => false,
			'event_date' => '',
			'time_slots' => array(),
			'areas'      => array(),
			'aufbau'     => array(),
			'abbau'      => array(),
			'recipients' => '',
			'pages'      => array(),
			'accent'     => self::ACCENT,
			'texts'      => array(),
		);
	}

	/**
	 * Beispiel für die erste Aktivierung, damit die Einstellungsseite nicht leer beginnt. Die Anmeldung bleibt geschlossen,
	 * bis die Organisation sie öffnet.
	 */
	public static function install_example() {
		if ( false !== get_option( self::OPTION ) ) {
			return;
		}
		$slot = static function ( ...$values ) {
			return array_combine( array( 'start', 'end' ), $values );
		};
		$area = static function ( ...$values ) {
			return array_combine( array( 'name', 'helpers', 'unlimited' ), $values );
		};

		self::save(
			self::sanitize(
				array(
					'time_slots' => array( $slot( '10:00', '12:00' ), $slot( '12:00', '14:00' ), $slot( '14:00', '16:00' ) ),
					'areas'      => array(
						$area( __( 'Empfang', 'wp-helfer-anmeldung' ), 2, false ),
						$area( __( 'Getränke', 'wp-helfer-anmeldung' ), 3, false ),
						$area( __( 'Kaffee und Kuchen', 'wp-helfer-anmeldung' ), 3, false ),
						$area( __( 'Springer', 'wp-helfer-anmeldung' ), 1, true ),
					),
					'recipients' => get_option( 'admin_email', '' ),
				)
			)
		);
	}

	/**
	 * Gespeicherte Einstellungen.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Zwischenspeicher verwerfen, damit get() auch liest, was eine andere Anfrage gerade gespeichert hat.
	 */
	public static function refresh() {
		wp_cache_delete( self::OPTION, 'options' );
	}

	/**
	 * Einstellungen speichern.
	 *
	 * @param array $settings Ergebnis von sanitize().
	 */
	public static function save( array $settings ) {
		update_option( self::OPTION, $settings, false );
	}

	/**
	 * Prüfsumme des gespeicherten Stands. Erkennt, dass jemand anderes zwischendurch gespeichert hat.
	 *
	 * @return string
	 */
	public static function fingerprint() {
		return md5( (string) wp_json_encode( self::get() ) );
	}

	/**
	 * Vorgaben der anpassbaren Texte.
	 *
	 * @return array
	 */
	public static function text_defaults() {
		return array(
			'aufbau'  => __( 'Kannst du uns beim Aufbau helfen?', 'wp-helfer-anmeldung' ),
			'abbau'   => __( 'Kannst du uns beim Abbau helfen?', 'wp-helfer-anmeldung' ),
			'event'   => __( 'Tag der offenen Tür', 'wp-helfer-anmeldung' ),
			'form'    => __( 'Anmeldung', 'wp-helfer-anmeldung' ),
			'success' => __( 'Deine Anmeldung ist angekommen. Wir freuen uns auf dich!', 'wp-helfer-anmeldung' ),
			'closed'  => __( 'Die Anmeldung ist geschlossen.', 'wp-helfer-anmeldung' ),
		);
	}

	/**
	 * Anpassbarer Text oder seine Vorgabe.
	 *
	 * @param string $key Schlüssel aus text_defaults().
	 * @return string
	 */
	public static function text( $key ) {
		$texts = self::get()['texts'];
		return isset( $texts[ $key ] ) && '' !== $texts[ $key ] ? $texts[ $key ] : self::text_defaults()[ $key ];
	}

	/**
	 * Empfänger der Benachrichtigung.
	 *
	 * @param bool $valid Gültige Adressen oder stattdessen die Einträge, die keine sind.
	 * @return string[]
	 */
	public static function recipients( $valid = true ) {
		return array_values(
			array_filter(
				explode( ', ', self::get()['recipients'] ),
				static function ( $entry ) use ( $valid ) {
					return '' !== $entry && (bool) is_email( $entry ) === $valid;
				}
			)
		);
	}

	/**
	 * Schlüssel für den geheimen Excel-Link, leer bei abgeschaltetem Link.
	 *
	 * @return string
	 */
	public static function token() {
		return (string) get_option( self::TOKEN_OPTION, '' );
	}

	/**
	 * Excel-Link ein- oder ausschalten. Einschalten erzeugt immer einen neuen Schlüssel, alte Links sind danach ungültig.
	 *
	 * @param bool $enabled Link anbieten.
	 */
	public static function set_token( $enabled ) {
		if ( $enabled ) {
			update_option( self::TOKEN_OPTION, bin2hex( random_bytes( 24 ) ), false );
		} else {
			delete_option( self::TOKEN_OPTION );
		}
	}

	/**
	 * Eingaben der Einstellungsseite bereinigen.
	 *
	 * @param array $raw Eingaben ohne Schrägstriche von WordPress.
	 * @return array Bereinigte Einstellungen.
	 */
	public static function sanitize( array $raw ) {
		$texts = array();
		foreach ( array_keys( self::text_defaults() ) as $key ) {
			$texts[ $key ] = self::line( $raw['texts'][ $key ] ?? '', 300 );
		}
		$accent     = sanitize_hex_color( self::line( $raw['accent'] ?? '' ) );
		$recipients = preg_split( '/[ ,;<>"]+/', self::line( $raw['recipients'] ?? '', PHP_INT_MAX ), -1, PREG_SPLIT_NO_EMPTY );

		return array(
			'open'       => ! empty( $raw['open'] ),
			'event_date' => self::date( $raw['event_date'] ?? '' ),
			'time_slots' => wp_list_sort(
				self::entries( 'time_slots', $raw, 'slot' ),
				array(
					'start' => 'ASC',
					'end'   => 'ASC',
				)
			),
			'areas'      => self::entries( 'areas', $raw, 'area' ),
			'aufbau'     => wp_list_sort( self::entries( 'aufbau', $raw, 'day' ), 'date' ),
			'abbau'      => wp_list_sort( self::entries( 'abbau', $raw, 'day' ), 'date' ),
			'recipients' => implode( ', ', array_unique( $recipients ) ),
			'pages'      => self::pages( $raw['pages'] ?? '' ),
			'accent'     => $accent ? $accent : self::ACCENT,
			'texts'      => $texts,
		);
	}

	/**
	 * Sind beim Bereinigen Zeilen weggefallen, etwa ein Zeitslot mit gleichem Beginn und Ende?
	 *
	 * @param array $raw      Eingaben.
	 * @param array $settings Ergebnis von sanitize().
	 * @return bool
	 */
	public static function lost_rows( array $raw, array $settings ) {
		foreach ( array( 'time_slots', 'areas', 'aufbau', 'abbau' ) as $key ) {
			if ( count( self::rows( $raw, $key ) ) > count( $settings[ $key ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Einzeiligen Text aus einer Eingabe holen. Listen und andere Typen zählen als leer.
	 *
	 * Das Ergebnis ist reiner Text und darf Zeichen wie „<“ enthalten. Maskiert wird bei der Ausgabe.
	 *
	 * @param mixed $value Eingabe.
	 * @param int   $max   Höchstlänge in Zeichen.
	 * @return string
	 */
	public static function line( $value, $max = 150 ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$text = html_entity_decode( wp_check_invalid_utf8( (string) $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		// Umbrüche, Steuerzeichen und Zeichen, die die Schreibrichtung umkehren, werden zu Leerzeichen.
		$text = (string) preg_replace( '/[\p{Z}\p{Cc}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $text );
		return trim( mb_substr( trim( $text ), 0, $max ) );
	}

	/**
	 * Schriftfarbe, die auf einer Fläche gut lesbar ist.
	 *
	 * @param string $hex Farbe der Fläche.
	 * @return string
	 */
	public static function text_color( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$light = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$channel = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$light  += $weight * ( $channel <= 0.03928 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 ) );
		}
		// Kontrast nach WCAG gegen Weiß und gegen #1d2327 (Helligkeit 0,0161) vergleichen.
		return 1.05 / ( $light + 0.05 ) >= ( $light + 0.05 ) / 0.0661 ? '#ffffff' : '#1d2327';
	}

	/**
	 * Zeilen einer Liste aus dem Formular, ohne alles, was keine Zeile ist.
	 *
	 * @param array  $raw Eingaben.
	 * @param string $key Name der Liste.
	 * @return array
	 */
	private static function rows( array $raw, $key ) {
		return isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? array_values( array_filter( $raw[ $key ], 'is_array' ) ) : array();
	}

	/**
	 * Liste bereinigen. Vorhandene Zeilen behalten ihre Kennung, neue bekommen eine zufällige.
	 *
	 * Eine Kennung wird nie wieder vergeben: Sonst bekäme ein neuer Bereich die Anmeldungen eines entfernten.
	 *
	 * @param string $key  Name der Liste.
	 * @param array  $raw  Eingaben.
	 * @param string $kind Methode, die eine Zeile bereinigt: slot, area oder day.
	 * @return array
	 */
	private static function entries( $key, array $raw, $kind ) {
		$known   = wp_list_pluck( self::get()[ $key ], 'id' );
		$entries = array();
		foreach ( self::rows( $raw, $key ) as $row ) {
			$entry = self::$kind( $row );
			if ( ! $entry ) {
				continue;
			}
			$id = self::line( $row['id'] ?? '' );
			if ( ! in_array( $id, $known, true ) || in_array( $id, wp_list_pluck( $entries, 'id' ), true ) ) {
				$id = bin2hex( random_bytes( 4 ) );
			}
			$entries[] = array( 'id' => $id ) + $entry;
		}
		return $entries;
	}

	/**
	 * Zeitslot. Ein Ende vor dem Beginn gilt als nach Mitternacht.
	 *
	 * @param array $row Eingabe.
	 * @return array|null
	 */
	private static function slot( array $row ) {
		$start = self::line( $row['start'] ?? '' );
		$end   = self::line( $row['end'] ?? '' );
		$time  = '/^([01]\d|2[0-3]):[0-5]\d$/';
		return preg_match( $time, $start ) && preg_match( $time, $end ) && $start !== $end ? compact( 'start', 'end' ) : null;
	}

	/**
	 * Aufbau- oder Abbautag. Mehrere Einträge am selben Tag sind erlaubt, etwa für zwei Schichten.
	 *
	 * @param array $row Eingabe.
	 * @return array|null
	 */
	private static function day( array $row ) {
		$date = self::date( $row['date'] ?? '' );
		$hint = self::line( $row['hint'] ?? '' );
		return '' !== $date ? compact( 'date', 'hint' ) : null;
	}

	/**
	 * Bereich.
	 *
	 * @param array $row Eingabe.
	 * @return array|null
	 */
	private static function area( array $row ) {
		$name      = self::line( $row['name'] ?? '' );
		$highlight = sanitize_hex_color( self::line( $row['highlight'] ?? '' ) );
		if ( '' === $name ) {
			return null;
		}
		return array(
			'name'        => $name,
			'description' => self::line( $row['description'] ?? '', 300 ),
			'helpers'     => min( 999, max( 1, (int) self::line( $row['helpers'] ?? '1' ) ) ),
			'unlimited'   => ! empty( $row['unlimited'] ),
			'highlight'   => $highlight ? $highlight : '',
		);
	}

	/**
	 * Datum im Format JJJJ-MM-TT, sonst leer.
	 *
	 * @param mixed $value Eingabe.
	 * @return string
	 */
	private static function date( $value ) {
		$value = self::line( $value );
		return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
	}

	/**
	 * Adressen der Seiten mit dem Block, eine je Zeile.
	 *
	 * @param mixed $value Eingabe.
	 * @return string[]
	 */
	private static function pages( $value ) {
		$pages = array();
		foreach ( is_string( $value ) ? preg_split( '/\R/', $value ) : array() as $line ) {
			$pages[] = esc_url_raw( trim( $line ), array( 'http', 'https' ) );
		}
		return array_values( array_unique( array_filter( $pages ) ) );
	}
}
