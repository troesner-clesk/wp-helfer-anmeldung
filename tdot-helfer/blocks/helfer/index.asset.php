<?php
/**
 * Abhängigkeiten des Editor-Skripts (ohne Build-Schritt gepflegt).
 *
 * @package TDOT_Helfer
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => defined( 'TDOT_VERSION' ) ? TDOT_VERSION : '1.0.0',
);
