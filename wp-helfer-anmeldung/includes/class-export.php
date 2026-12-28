<?php
/**
 * Excel-Export: Übersicht zum Ausdrucken und Liste aller Anmeldungen.
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zwei Wege: aus dem Backend, und wahlweise über einen geheimen Link für alle ohne WordPress-Zugang.
 */
final class Helfer_Anmeldung_Export {

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		add_action( 'admin_post_helfer_anmeldung_export', array( __CLASS__, 'from_admin' ) );
		add_action( 'admin_post_helfer_anmeldung_export_public', array( __CLASS__, 'from_link' ) );
		add_action( 'admin_post_nopriv_helfer_anmeldung_export_public', array( __CLASS__, 'from_link' ) );
	}

	/**
	 * Adresse des geheimen Links.
	 *
	 * @return string
	 */
	public static function link() {
		return add_query_arg(
			array(
				'action' => 'helfer_anmeldung_export_public',
				'token'  => Helfer_Anmeldung_Settings::token(),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Export aus dem Backend.
	 */
	public static function from_admin() {
		Helfer_Anmeldung_Admin::guard( 'helfer_anmeldung_export' );
		self::send();
	}

	/**
	 * Export über den geheimen Link. Ohne gespeicherten Schlüssel ist der Weg zu.
	 */
	public static function from_link() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- der geheime Schlüssel ersetzt die Nonce, line() bereinigt.
		$given = Helfer_Anmeldung_Settings::line( wp_unslash( $_GET['token'] ?? '' ) );
		$token = Helfer_Anmeldung_Settings::token();
		if ( '' === $token || ! hash_equals( $token, $given ) ) {
			wp_die( esc_html__( 'Dieser Link gilt nicht mehr.', 'wp-helfer-anmeldung' ), '', array( 'response' => 403 ) );
		}
		self::send();
	}

	/**
	 * Datei ausliefern.
	 */
	private static function send() {
		$file = self::workbook()->build();
		if ( false === $file ) {
			wp_die( esc_html__( 'Die Excel-Datei ließ sich nicht erstellen.', 'wp-helfer-anmeldung' ), '', array( 'response' => 500 ) );
		}

		while ( ob_get_level() && ob_end_clean() ) {
			continue;
		}
		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="helfer-' . wp_date( 'Y-m-d' ) . '.xlsx"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		echo $file; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Excel-Datei, kein HTML.
		exit;
	}

	/**
	 * Arbeitsmappe zusammenstellen.
	 *
	 * @return Helfer_Anmeldung_Xlsx
	 */
	private static function workbook() {
		$settings = Helfer_Anmeldung_Settings::get();
		$services = Helfer_Anmeldung_Services::all();
		$rows     = Helfer_Anmeldung_Registrations::all();
		$names    = array();
		$removed  = array();
		foreach ( $rows as $row ) {
			$names[ $row['service'] ][] = $row['name'];
			if ( ! isset( $services[ $row['service'] ] ) ) {
				$removed[] = $row;
			}
		}

		$book    = new Helfer_Anmeldung_Xlsx();
		$columns = max( count( $settings['aufbau'] ), count( $settings['abbau'] ), count( $settings['time_slots'] ), 1 );
		$book->add_sheet( __( 'Übersicht', 'wp-helfer-anmeldung' ), array_merge( self::overview( $settings, $names ), self::removed( $removed ) ), array_merge( array( 30 ), array_fill( 0, $columns, 26 ) ) );
		$book->add_sheet( __( 'Alle Anmeldungen', 'wp-helfer-anmeldung' ), self::listing( $settings, $services, $rows ), array( 16, 14, 28, 16, 28, 32, 20, 18, 40 ), true );
		return $book;
	}

	/**
	 * Übersicht: ein Name je Zelle, freie Plätze als leere Kästchen.
	 *
	 * @param array $settings Einstellungen.
	 * @param array $names    Kennung => Namen.
	 * @return array
	 */
	private static function overview( array $settings, array $names ) {
		$title = array(
			'bold' => true,
			'size' => 14,
		);
		$head  = array(
			'bold'   => true,
			'color'  => Helfer_Anmeldung_Settings::text_color( $settings['accent'] ),
			'fill'   => $settings['accent'],
			'border' => true,
			'center' => true,
		);
		$cell  = array( 'border' => true );
		$rows  = array();

		foreach ( array( 'aufbau', 'abbau' ) as $type ) {
			if ( ! $settings[ $type ] ) {
				continue;
			}
			$rows[]  = array( array( Helfer_Anmeldung_Services::type_label( $type ), $title ) );
			$line    = array( null );
			$columns = array();
			foreach ( $settings[ $type ] as $day ) {
				$line[]    = array( Helfer_Anmeldung_Services::day_label( $day['date'] ) . ( '' !== $day['hint'] ? ' (' . $day['hint'] . ')' : '' ), $head );
				$columns[] = $names[ Helfer_Anmeldung_Services::id( $type, $day['id'] ) ] ?? array();
			}
			$rows[] = $line;
			$height = max( 1, max( array_map( 'count', $columns ) ) );
			for ( $i = 0; $i < $height; $i++ ) {
				$line = array( null );
				foreach ( $columns as $column ) {
					$line[] = array( $column[ $i ] ?? '', $cell );
				}
				$rows[] = $line;
			}
			$rows[] = array();
		}

		if ( ! $settings['areas'] || ! $settings['time_slots'] ) {
			return $rows;
		}

		$date   = '' !== $settings['event_date'] ? ', ' . Helfer_Anmeldung_Services::day_label( $settings['event_date'], get_option( 'date_format' ) ) : '';
		$rows[] = array( array( Helfer_Anmeldung_Settings::text( 'event' ) . $date, $title ) );
		$line   = array( array( __( 'Bereich', 'wp-helfer-anmeldung' ), $head ) );
		foreach ( $settings['time_slots'] as $slot ) {
			$line[] = array( Helfer_Anmeldung_Services::slot_label( $slot['start'] . '-' . $slot['end'] ), $head );
		}
		$rows[] = $line;

		foreach ( $settings['areas'] as $area ) {
			$label   = array(
				'bold'   => true,
				'border' => true,
			);
			$columns = array();
			if ( '' !== $area['highlight'] ) {
				$label['fill']  = $area['highlight'];
				$label['color'] = Helfer_Anmeldung_Settings::text_color( $area['highlight'] );
			}
			foreach ( $settings['time_slots'] as $slot ) {
				$columns[] = $names[ Helfer_Anmeldung_Services::id( 'event', $slot['id'], $area['id'] ) ] ?? array();
			}

			$height = max( 1, $area['unlimited'] ? 0 : $area['helpers'], max( array_map( 'count', $columns ) ) );
			for ( $i = 0; $i < $height; $i++ ) {
				$line = array( array( 0 === $i ? $area['name'] : '', $label ) );
				foreach ( $columns as $column ) {
					$line[] = array( $column[ $i ] ?? '', $cell );
				}
				$rows[] = $line;
			}

			$line = array( null );
			foreach ( $columns as $column ) {
				$line[] = self::occupancy( count( $column ), $area );
			}
			$rows[] = $line;
		}
		return $rows;
	}

	/**
	 * Belegung eines Zeitslots aus Sicht der Organisation: Grün heißt besetzt, Rot heißt, es fehlen noch Helfer.
	 *
	 * @param int   $count Zahl der Anmeldungen.
	 * @param array $area  Bereich.
	 * @return array Zelle.
	 */
	private static function occupancy( $count, array $area ) {
		$style = array(
			'bold'   => true,
			'border' => true,
			'center' => true,
			'fill'   => '#ececef',
		);
		if ( $area['unlimited'] ) {
			/* translators: %d: Zahl der Anmeldungen */
			return array( sprintf( __( '%d angemeldet', 'wp-helfer-anmeldung' ), $count ), $style );
		}
		$missing       = $area['helpers'] - $count;
		$style['fill'] = $missing <= 0 ? '#cdebd8' : ( 1 === $missing ? '#fdf0c4' : '#f7d4d4' );
		/* translators: 1: Zahl der Anmeldungen, 2: Zahl der Plätze */
		return array( sprintf( __( '%1$d von %2$d besetzt', 'wp-helfer-anmeldung' ), $count, $area['helpers'] ), $style );
	}

	/**
	 * Anmeldungen für Dienste, die es nicht mehr gibt. Sie fehlen in der Übersicht und dürfen nicht untergehen.
	 *
	 * @param array $rows Anmeldungen.
	 * @return array
	 */
	private static function removed( array $rows ) {
		if ( ! $rows ) {
			return array();
		}
		$title = array(
			'bold' => true,
			'size' => 14,
		);
		$cell  = array( 'border' => true );
		$list  = array( array(), array( array( __( 'Nicht mehr in den Einstellungen', 'wp-helfer-anmeldung' ), $title ) ) );
		foreach ( $rows as $row ) {
			$list[] = array( array( $row['name'], $cell ), array( $row['label'], $cell ) );
		}
		return $list;
	}

	/**
	 * Liste aller Anmeldungen, eine Zeile je Dienst, in zeitlicher Reihenfolge.
	 *
	 * @param array $settings Einstellungen.
	 * @param array $services Dienste laut Einstellungen.
	 * @param array $rows     Anmeldungen.
	 * @return array
	 */
	private static function listing( array $settings, array $services, array $rows ) {
		$head    = array(
			'bold'   => true,
			'color'  => Helfer_Anmeldung_Settings::text_color( $settings['accent'] ),
			'fill'   => $settings['accent'],
			'border' => true,
		);
		$cell    = array( 'border' => true );
		$list    = array( array() );
		$doubles = Helfer_Anmeldung_Registrations::doubles( $rows );
		foreach ( array( __( 'Art', 'wp-helfer-anmeldung' ), __( 'Datum', 'wp-helfer-anmeldung' ), __( 'Bereich', 'wp-helfer-anmeldung' ), __( 'Zeit', 'wp-helfer-anmeldung' ), __( 'Name', 'wp-helfer-anmeldung' ), __( 'E-Mail', 'wp-helfer-anmeldung' ), __( 'Telefon', 'wp-helfer-anmeldung' ), __( 'Angemeldet am', 'wp-helfer-anmeldung' ), __( 'Hinweis', 'wp-helfer-anmeldung' ) ) as $label ) {
			$list[0][] = array( $label, $head );
		}

		foreach ( $rows as $row ) {
			$service = $services[ $row['service'] ] ?? null;
			$hints   = array();
			if ( ! $service ) {
				$hints[] = __( 'steht nicht mehr in den Einstellungen', 'wp-helfer-anmeldung' );
			}
			if ( isset( $doubles[ $row['id'] ] ) ) {
				$hints[] = __( 'Name steht zur selben Zeit mehrfach', 'wp-helfer-anmeldung' );
			}
			$line = array();
			foreach (
				array(
					Helfer_Anmeldung_Services::type_label( Helfer_Anmeldung_Services::type_of_row( $row ) ),
					$service && '' !== $service['date'] ? Helfer_Anmeldung_Services::day_label( $service['date'], 'd.m.Y' ) : '',
					$service ? $service['area'] : $row['label'],
					$service ? $service['slot'] . $service['hint'] : '',
					$row['name'],
					$row['email'],
					$row['phone'],
					get_date_from_gmt( $row['created_at'], 'd.m.Y H:i' ),
					implode( ', ', $hints ),
				) as $value
			) {
				$line[] = array( $value, $cell );
			}
			$list[] = $line;
		}
		return $list;
	}
}
