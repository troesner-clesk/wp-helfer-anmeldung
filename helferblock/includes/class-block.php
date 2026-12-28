<?php
/**
 * Block „Helfer-Anmeldung“ und Shortcode [helferblock].
 *
 * @package Helferblock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gibt nur die Hülle mit Beschriftungen aus. Die Belegung holt das Skript, damit die Seite im Cache liegen darf.
 */
final class Helferblock_Block {

	const NAME = 'helferblock/anmeldung';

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
		register_block_type( HELFERBLOCK_DIR . 'blocks/anmeldung', array( 'render_callback' => array( __CLASS__, 'render' ) ) );
		add_shortcode( 'helferblock', array( __CLASS__, 'shortcode' ) );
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
		$accent = Helferblock_Settings::get()['accent'];
		$texts  = array();
		foreach ( array_keys( Helferblock_Settings::text_defaults() ) as $key ) {
			$texts[ $key ] = Helferblock_Settings::text( $key );
		}

		$config = array(
			'url'     => admin_url( 'admin-ajax.php' ),
			'privacy' => get_privacy_policy_url(),
			'texts'   => $texts,
			'labels'  => array(
				'area'       => __( 'Bereich', 'helferblock' ),
				/* translators: %d: Zahl der freien Plätze */
				'free'       => __( '%d frei', 'helferblock' ),
				'full'       => __( 'voll', 'helferblock' ),
				'unlimited'  => __( 'offen', 'helferblock' ),
				/* translators: 1: Zahl der Anmeldungen, 2: Zahl der Plätze */
				'taken'      => __( '%1$d von %2$d besetzt', 'helferblock' ),
				/* translators: %d: Zahl der Anmeldungen */
				'registered' => __( '%d angemeldet', 'helferblock' ),
				'overlap'    => __( 'überschneidet sich mit der Auswahl', 'helferblock' ),
				/* translators: %d: Zahl der gewählten Dienste */
				'selection'  => __( 'Auswahl (%d)', 'helferblock' ),
				/* translators: %s: Dienst */
				'remove'     => __( '%s entfernen', 'helferblock' ),
				'name'       => __( 'Vor- und Nachname', 'helferblock' ),
				'email'      => __( 'E-Mail (freiwillig)', 'helferblock' ),
				'phone'      => __( 'Telefon (freiwillig)', 'helferblock' ),
				'empty'      => __( 'Dieses Feld bitte leer lassen', 'helferblock' ),
				'privacy'    => __( 'Hinweise zum Umgang mit diesen Angaben stehen in der Datenschutzerklärung.', 'helferblock' ),
				'submit'     => __( 'Anmelden', 'helferblock' ),
				'submitOne'  => __( '1 Dienst anmelden', 'helferblock' ),
				/* translators: %d: Zahl der gewählten Dienste */
				'submitMany' => __( '%d Dienste anmelden', 'helferblock' ),
				'sending'    => __( 'Wird gesendet …', 'helferblock' ),
				'choose'     => __( 'Bitte mindestens einen Dienst auswählen.', 'helferblock' ),
				/* translators: %s: Name der Person */
				'thanks'     => __( 'Vielen Dank, %s!', 'helferblock' ),
				'loadFailed' => __( 'Die Belegung ließ sich nicht laden. Bitte die Seite neu laden.', 'helferblock' ),
				'sendFailed' => __( 'Keine Verbindung. Bitte noch einmal versuchen.', 'helferblock' ),
			),
		);

		$attributes = get_block_wrapper_attributes(
			array(
				'class'            => 'helferblock',
				'style'            => '--helferblock-accent:' . $accent . ';--helferblock-on-accent:' . Helferblock_Settings::text_color( $accent ),
				// Ohne „&“ im JSON, sonst macht der Browser aus einem „&quot;“ in den Texten ein Ende der Zeichenkette.
				'data-helferblock' => wp_json_encode( $config, JSON_HEX_AMP ),
			)
		);

		return sprintf(
			'<div %1$s><p class="helferblock-loading">%2$s</p><noscript><p>%3$s</p></noscript></div>',
			$attributes,
			esc_html__( 'Belegung wird geladen …', 'helferblock' ),
			esc_html__( 'Für die Anmeldung muss JavaScript eingeschaltet sein.', 'helferblock' )
		);
	}
}
