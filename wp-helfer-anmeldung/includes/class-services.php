<?php
/**
 * Dienste: alles, wofür man sich laut Einstellungen anmelden kann.
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ein Dienst ist ein Aufbautag, ein Abbautag oder ein Bereich in einem Zeitslot.
 *
 * Jeder Dienst hat eine Kennung aus den Kennungen seiner Zeilen in den Einstellungen, daran hängen die Anmeldungen.
 *
 * Das Formular bekommt sie mit angehängter Prüfsumme (offer) und schickt nur die zurück. Ändert die Organisation Tag,
 * Uhrzeit oder Bereich, gilt die Auswahl einer noch offenen Seite nicht mehr. So meldet sich niemand für etwas anderes an
 * als angezeigt.
 */
final class Helfer_Anmeldung_Services {

	/**
	 * Alle Dienste in zeitlicher Reihenfolge, Kennung => Angaben.
	 *
	 * @return array
	 */
	public static function all() {
		$settings = Helfer_Anmeldung_Settings::get();
		$events   = array();
		foreach ( $settings['time_slots'] as $slot ) {
			foreach ( $settings['areas'] as $area ) {
				$events[ self::id( 'event', $slot['id'], $area['id'] ) ] = array(
					'type'  => 'event',
					'date'  => $settings['event_date'],
					'area'  => $area['name'],
					'slot'  => $slot['start'] . '-' . $slot['end'],
					'hint'  => '',
					'limit' => $area['unlimited'] ? 0 : $area['helpers'],
					'past'  => self::is_past( $settings['event_date'] ),
				);
			}
		}

		$services = self::days( 'aufbau', $settings['aufbau'] ) + $events + self::days( 'abbau', $settings['abbau'] );
		foreach ( $services as $id => $service ) {
			$services[ $id ]['offer'] = $id . '|' . substr( md5( $service['date'] . '|' . $service['area'] . '|' . $service['slot'] . '|' . $service['hint'] ), 0, 8 );
		}
		return $services;
	}

	/**
	 * Dienste einer Liste von Tagen.
	 *
	 * @param string $type Art: aufbau oder abbau.
	 * @param array  $days Tage aus den Einstellungen.
	 * @return array
	 */
	private static function days( $type, array $days ) {
		$services = array();
		foreach ( $days as $day ) {
			$services[ self::id( $type, $day['id'] ) ] = array(
				'type'  => $type,
				'date'  => $day['date'],
				'area'  => '',
				'slot'  => '',
				'hint'  => $day['hint'],
				'limit' => 0,
				'past'  => self::is_past( $day['date'] ),
			);
		}
		return $services;
	}

	/**
	 * Kennung eines Dienstes.
	 *
	 * @param string $type  Art: aufbau, abbau oder event.
	 * @param string ...$ids Kennung des Tages, bei event die des Zeitslots und des Bereichs.
	 * @return string
	 */
	public static function id( $type, ...$ids ) {
		return $type . '|' . implode( '|', $ids );
	}

	/**
	 * Art des Dienstes, zu dem eine Anmeldung gehört. Steht in der Kennung, gilt also auch für entfernte Dienste.
	 *
	 * @param array $row Zeile aus der Datenbank.
	 * @return string
	 */
	public static function type_of_row( array $row ) {
		return (string) strtok( $row['service'], '|' );
	}

	/**
	 * Beschreibung in einer Zeile, etwa „Aufbau, Freitag, 04.09. (ab 8 Uhr)“.
	 *
	 * @param array $service Eintrag aus all().
	 * @return string
	 */
	public static function label( array $service ) {
		if ( 'event' === $service['type'] ) {
			return $service['area'] . ', ' . self::slot_label( $service['slot'] );
		}
		return self::type_label( $service['type'] ) . ', ' . self::day_label( $service['date'] ) . ( '' !== $service['hint'] ? ' (' . $service['hint'] . ')' : '' );
	}

	/**
	 * Name der Art.
	 *
	 * @param string $type Art.
	 * @return string
	 */
	public static function type_label( $type ) {
		$labels = array(
			'aufbau' => __( 'Aufbau', 'wp-helfer-anmeldung' ),
			'abbau'  => __( 'Abbau', 'wp-helfer-anmeldung' ),
			'event'  => __( 'Veranstaltung', 'wp-helfer-anmeldung' ),
		);
		return $labels[ $type ] ?? $type;
	}

	/**
	 * Lesbarer Zeitslot.
	 *
	 * @param string $slot Zeitslot als „HH:MM-HH:MM“.
	 * @return string
	 */
	public static function slot_label( $slot ) {
		/* translators: %s: Zeitraum, etwa „10:00 – 12:00“ */
		return sprintf( __( '%s Uhr', 'wp-helfer-anmeldung' ), str_replace( '-', ' – ', $slot ) );
	}

	/**
	 * Datum in der Sprache der Website.
	 *
	 * @param string $date   Datum als JJJJ-MM-TT.
	 * @param string $format Format wie bei wp_date(), Vorgabe Wochentag mit Tag und Monat.
	 * @return string
	 */
	public static function day_label( $date, $format = '' ) {
		$day = date_create_immutable_from_format( '!Y-m-d', $date, wp_timezone() );
		return $day ? wp_date( '' !== $format ? $format : _x( 'l, d.m.', 'Datumsformat', 'wp-helfer-anmeldung' ), $day->getTimestamp() ) : $date;
	}

	/**
	 * Überschneiden sich zwei Zeitslots? Alles andere als ein Zeitslot überschneidet sich mit nichts.
	 *
	 * @param string $a Zeitslot.
	 * @param string $b Zeitslot.
	 * @return bool
	 */
	public static function overlap( $a, $b ) {
		$a = self::minutes( $a );
		$b = self::minutes( $b );
		if ( ! $a || ! $b ) {
			return false;
		}
		// Auch um einen Tag versetzt vergleichen: 22:00 bis 02:00 und 00:00 bis 03:00 treffen sich nach Mitternacht.
		foreach ( array( -1440, 0, 1440 ) as $shift ) {
			if ( $a[0] < $b[1] + $shift && $b[0] + $shift < $a[1] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Beginn und Ende in Minuten ab Mitternacht. Endet ein Zeitslot vor seinem Beginn, zählt das Ende zum Folgetag.
	 *
	 * @param string $slot Zeitslot.
	 * @return int[]|null
	 */
	private static function minutes( $slot ) {
		if ( ! preg_match( '/^(\d\d):(\d\d)-(\d\d):(\d\d)$/', $slot, $m ) ) {
			return null;
		}
		$start = 60 * (int) $m[1] + (int) $m[2];
		$end   = 60 * (int) $m[3] + (int) $m[4];
		return array( $start, $end > $start ? $end : $end + 1440 );
	}

	/**
	 * Liegt ein Tag in der Vergangenheit (Zeitzone der Website)?
	 *
	 * @param string $date Datum oder leer.
	 * @return bool
	 */
	private static function is_past( $date ) {
		return '' !== $date && $date < wp_date( 'Y-m-d' );
	}
}
