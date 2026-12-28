<?php
/**
 * Abhängigkeiten des Editor-Skripts (ohne Build-Schritt gepflegt).
 *
 * @package Helfer_Anmeldung
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => defined( 'HELFER_ANMELDUNG_VERSION' ) ? HELFER_ANMELDUNG_VERSION : '1.0.0',
);
