<?php
/**
 * Benachrichtigung der Organisation über neue Anmeldungen.
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Eine HTML-Mail je Anmeldung. Alle Angaben stammen von außen oder aus den Einstellungen und werden maskiert.
 *
 * „Antworten“ geht an die angemeldete Person. Deshalb darf in der Mail nichts stehen, was sie nicht sehen soll, vor allem
 * nicht der geheime Excel-Link.
 */
final class Helfer_Anmeldung_Mail {

	/**
	 * Empfänger benachrichtigen.
	 *
	 * @param array $person   Angaben: name, email, phone.
	 * @param array $services Gebuchte Dienste.
	 * @param bool  $double   Der Name steht gleichzeitig schon in einer anderen Anmeldung.
	 */
	public static function notify( array $person, array $services, $double ) {
		$recipients = Helfer_Anmeldung_Settings::recipients();
		if ( ! $recipients ) {
			return;
		}

		$site    = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
		$count   = count( $services );
		$subject = sprintf(
			/* translators: 1: Name der Website, 2: Name der Person, 3: Zahl der Dienste, etwa „3 Dienste“ */
			__( '[%1$s] Neue Helfer-Anmeldung: %2$s (%3$s)', 'wp-helfer-anmeldung' ),
			$site,
			$person['name'],
			/* translators: %d: Zahl der Dienste */
			sprintf( _n( '%d Dienst', '%d Dienste', $count, 'wp-helfer-anmeldung' ), $count )
		);

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( '' !== $person['email'] ) {
			$headers[] = 'Reply-To: ' . $person['email'];
		}

		$body = self::body( $person, $services, $double, $site );
		foreach ( $recipients as $recipient ) {
			wp_mail( $recipient, $subject, $body, $headers );
		}
	}

	/**
	 * Inhalt der Mail.
	 *
	 * @param array  $person   Angaben zur Person.
	 * @param array  $services Gebuchte Dienste.
	 * @param bool   $double   Hinweis auf eine mögliche Doppelbuchung.
	 * @param string $site     Name der Website.
	 * @return string
	 */
	private static function body( array $person, array $services, $double, $site ) {
		// Unsichtbares Trennzeichen nach einem Punkt mitten im Wort, sonst machen Mailprogramme aus „beispiel.example“ einen Link.
		$name = preg_replace( '/\.(?=\S)/u', ".\u{200C}", $person['name'] );
		$html = '<h2>' . esc_html__( 'Neue Helfer-Anmeldung', 'wp-helfer-anmeldung' ) . '</h2>';

		$html .= '<p><strong>' . esc_html__( 'Name:', 'wp-helfer-anmeldung' ) . '</strong> ' . esc_html( $name );
		if ( '' !== $person['email'] ) {
			$html .= '<br><strong>' . esc_html__( 'E-Mail:', 'wp-helfer-anmeldung' ) . '</strong> <a href="' . esc_url( 'mailto:' . $person['email'] ) . '">' . esc_html( $person['email'] ) . '</a>';
		}
		if ( '' !== $person['phone'] ) {
			$html .= '<br><strong>' . esc_html__( 'Telefon:', 'wp-helfer-anmeldung' ) . '</strong> ' . esc_html( $person['phone'] );
		}
		$html .= '</p><ul>';
		foreach ( $services as $service ) {
			$html .= '<li>' . esc_html( Helfer_Anmeldung_Services::label( $service ) ) . '</li>';
		}
		$html .= '</ul>';

		if ( $double ) {
			$html .= '<p><strong>' . esc_html__( 'Bitte prüfen:', 'wp-helfer-anmeldung' ) . '</strong> ' . esc_html__( 'Unter diesem Namen gibt es zur selben Zeit schon eine andere Anmeldung.', 'wp-helfer-anmeldung' ) . '</p>';
		}

		$links = array( admin_url( 'admin.php?page=helfer-anmeldung' ) => __( 'Alle Anmeldungen im Backend', 'wp-helfer-anmeldung' ) );
		foreach ( Helfer_Anmeldung_Settings::get()['pages'] as $page ) {
			/* translators: %s: Adresse der Seite */
			$links[ $page ] = sprintf( __( 'Seite mit der Anmeldung: %s', 'wp-helfer-anmeldung' ), $page );
		}
		$html .= '<ul>';
		foreach ( $links as $url => $label ) {
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}
		$html .= '</ul>';

		/* translators: %s: Name der Website */
		return $html . '<p><small>' . esc_html( sprintf( __( 'Automatische Nachricht von %s.', 'wp-helfer-anmeldung' ), $site ) ) . '</small></p>';
	}
}
