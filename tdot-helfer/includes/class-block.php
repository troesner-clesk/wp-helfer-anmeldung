<?php
/**
 * Block „Helfer-Anmeldung“ und Shortcode [tdot_helfer].
 *
 * @package TDOT_Helfer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gibt nur die Hülle mit Beschriftungen aus. Die Belegung holt das Skript, damit die Seite im Cache liegen darf.
 */
final class TDOT_Block {

	const NAME = 'tdot/helfer';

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
		register_block_type( TDOT_DIR . 'blocks/helfer', array( 'render_callback' => array( __CLASS__, 'render' ) ) );
		add_shortcode( 'tdot_helfer', array( __CLASS__, 'shortcode' ) );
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
		$accent = TDOT_Settings::get()['accent'];
		$texts  = array();
		foreach ( array_keys( TDOT_Settings::text_defaults() ) as $key ) {
			$texts[ $key ] = TDOT_Settings::text( $key );
		}

		$config = array(
			'url'     => admin_url( 'admin-ajax.php' ),
			'privacy' => get_privacy_policy_url(),
			'texts'   => $texts,
			'labels'  => array(
				'area'       => __( 'Bereich', 'tdot-helfer' ),
				/* translators: %d: Zahl der freien Plätze */
				'free'       => __( '%d frei', 'tdot-helfer' ),
				'full'       => __( 'voll', 'tdot-helfer' ),
				'unlimited'  => __( 'offen', 'tdot-helfer' ),
				/* translators: 1: Zahl der Anmeldungen, 2: Zahl der Plätze */
				'taken'      => __( '%1$d von %2$d besetzt', 'tdot-helfer' ),
				/* translators: %d: Zahl der Anmeldungen */
				'registered' => __( '%d angemeldet', 'tdot-helfer' ),
				'overlap'    => __( 'überschneidet sich mit der Auswahl', 'tdot-helfer' ),
				/* translators: %d: Zahl der gewählten Dienste */
				'selection'  => __( 'Auswahl (%d)', 'tdot-helfer' ),
				/* translators: %s: Dienst */
				'remove'     => __( '%s entfernen', 'tdot-helfer' ),
				'name'       => __( 'Vor- und Nachname', 'tdot-helfer' ),
				'email'      => __( 'E-Mail (freiwillig)', 'tdot-helfer' ),
				'phone'      => __( 'Telefon (freiwillig)', 'tdot-helfer' ),
				'empty'      => __( 'Dieses Feld bitte leer lassen', 'tdot-helfer' ),
				'privacy'    => __( 'Hinweise zum Umgang mit diesen Angaben stehen in der Datenschutzerklärung.', 'tdot-helfer' ),
				'submit'     => __( 'Anmelden', 'tdot-helfer' ),
				'submitOne'  => __( '1 Dienst anmelden', 'tdot-helfer' ),
				/* translators: %d: Zahl der gewählten Dienste */
				'submitMany' => __( '%d Dienste anmelden', 'tdot-helfer' ),
				'sending'    => __( 'Wird gesendet …', 'tdot-helfer' ),
				'choose'     => __( 'Bitte mindestens einen Dienst auswählen.', 'tdot-helfer' ),
				/* translators: %s: Name der Person */
				'thanks'     => __( 'Vielen Dank, %s!', 'tdot-helfer' ),
				'loadFailed' => __( 'Die Belegung ließ sich nicht laden. Bitte die Seite neu laden.', 'tdot-helfer' ),
				'sendFailed' => __( 'Keine Verbindung. Bitte noch einmal versuchen.', 'tdot-helfer' ),
			),
		);

		$attributes = get_block_wrapper_attributes(
			array(
				'class'     => 'tdot-helfer',
				'style'     => '--tdot-accent:' . $accent . ';--tdot-on-accent:' . TDOT_Settings::text_color( $accent ),
				// Ohne „&“ im JSON, sonst macht der Browser aus einem „&quot;“ in den Texten ein Ende der Zeichenkette.
				'data-tdot' => wp_json_encode( $config, JSON_HEX_AMP ),
			)
		);

		return sprintf(
			'<div %1$s><p class="tdot-loading">%2$s</p><noscript><p>%3$s</p></noscript></div>',
			$attributes,
			esc_html__( 'Belegung wird geladen …', 'tdot-helfer' ),
			esc_html__( 'Für die Anmeldung muss JavaScript eingeschaltet sein.', 'tdot-helfer' )
		);
	}
}
