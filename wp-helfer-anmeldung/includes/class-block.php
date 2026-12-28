<?php
/**
 * Block „Helfer-Anmeldung“ und Shortcode [helfer_anmeldung].
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gibt nur die Hülle mit Beschriftungen aus. Die Belegung holt das Skript, damit die Seite im Cache liegen darf.
 */
final class Helfer_Anmeldung_Block {

	const NAME = 'helfer-anmeldung/formular';

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Block und Shortcode anmelden.
	 */
	public static function register() {
		register_block_type( HELFER_ANMELDUNG_DIR . 'blocks/formular', array( 'render_callback' => array( __CLASS__, 'render' ) ) );
		add_shortcode( 'helfer_anmeldung', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Shortcode über den Block ausgeben, damit Skript und Stile geladen werden.
	 *
	 * @return string
	 */
	public static function shortcode() {
		return render_block(
			array(
				'blockName'    => self::NAME,
				'attrs'        => array(),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Hülle des Formulars.
	 *
	 * @return string
	 */
	public static function render() {
		$accent = Helfer_Anmeldung_Settings::get()['accent'];
		$texts  = array();
		foreach ( array_keys( Helfer_Anmeldung_Settings::text_defaults() ) as $key ) {
			$texts[ $key ] = Helfer_Anmeldung_Settings::text( $key );
		}

		$config = array(
			'url'     => admin_url( 'admin-ajax.php' ),
			'privacy' => get_privacy_policy_url(),
			'texts'   => $texts,
			'labels'  => array(
				'area'       => __( 'Bereich', 'wp-helfer-anmeldung' ),
				/* translators: %d: Zahl der freien Plätze */
				'free'       => __( '%d frei', 'wp-helfer-anmeldung' ),
				'full'       => __( 'voll', 'wp-helfer-anmeldung' ),
				'unlimited'  => __( 'offen', 'wp-helfer-anmeldung' ),
				/* translators: 1: Zahl der Anmeldungen, 2: Zahl der Plätze */
				'taken'      => __( '%1$d von %2$d besetzt', 'wp-helfer-anmeldung' ),
				/* translators: %d: Zahl der Anmeldungen */
				'registered' => __( '%d angemeldet', 'wp-helfer-anmeldung' ),
				'overlap'    => __( 'überschneidet sich mit der Auswahl', 'wp-helfer-anmeldung' ),
				/* translators: %d: Zahl der gewählten Dienste */
				'selection'  => __( 'Auswahl (%d)', 'wp-helfer-anmeldung' ),
				/* translators: %s: Dienst */
				'remove'     => __( '%s entfernen', 'wp-helfer-anmeldung' ),
				'name'       => __( 'Vor- und Nachname', 'wp-helfer-anmeldung' ),
				'email'      => __( 'E-Mail (freiwillig)', 'wp-helfer-anmeldung' ),
				'phone'      => __( 'Telefon (freiwillig)', 'wp-helfer-anmeldung' ),
				'empty'      => __( 'Dieses Feld bitte leer lassen', 'wp-helfer-anmeldung' ),
				'privacy'    => __( 'Hinweise zum Umgang mit diesen Angaben stehen in der Datenschutzerklärung.', 'wp-helfer-anmeldung' ),
				'submit'     => __( 'Anmelden', 'wp-helfer-anmeldung' ),
				'submitOne'  => __( '1 Dienst anmelden', 'wp-helfer-anmeldung' ),
				/* translators: %d: Zahl der gewählten Dienste */
				'submitMany' => __( '%d Dienste anmelden', 'wp-helfer-anmeldung' ),
				'sending'    => __( 'Wird gesendet …', 'wp-helfer-anmeldung' ),
				'choose'     => __( 'Bitte mindestens einen Dienst auswählen.', 'wp-helfer-anmeldung' ),
				/* translators: %s: Name der Person */
				'thanks'     => __( 'Vielen Dank, %s!', 'wp-helfer-anmeldung' ),
				'loadFailed' => __( 'Die Belegung ließ sich nicht laden. Bitte die Seite neu laden.', 'wp-helfer-anmeldung' ),
				'sendFailed' => __( 'Keine Verbindung. Bitte noch einmal versuchen.', 'wp-helfer-anmeldung' ),
			),
		);

		$attributes = get_block_wrapper_attributes(
			array(
				'class'                 => 'helfer-anmeldung',
				'style'                 => '--helfer-anmeldung-accent:' . $accent . ';--helfer-anmeldung-on-accent:' . Helfer_Anmeldung_Settings::text_color( $accent ),
				// Ohne „&“ im JSON, sonst macht der Browser aus einem „&quot;“ in den Texten ein Ende der Zeichenkette.
				'data-helfer-anmeldung' => wp_json_encode( $config, JSON_HEX_AMP ),
			)
		);

		return sprintf(
			'<div %1$s><p class="helfer-anmeldung-loading">%2$s</p><noscript><p>%3$s</p></noscript></div>',
			$attributes,
			esc_html__( 'Belegung wird geladen …', 'wp-helfer-anmeldung' ),
			esc_html__( 'Für die Anmeldung muss JavaScript eingeschaltet sein.', 'wp-helfer-anmeldung' )
		);
	}
}
