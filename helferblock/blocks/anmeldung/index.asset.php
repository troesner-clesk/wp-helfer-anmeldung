<?php
/**
 * Abhängigkeiten des Editor-Skripts (ohne Build-Schritt gepflegt).
 *
 * @package Helferblock
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => defined( 'HELFERBLOCK_VERSION' ) ? HELFERBLOCK_VERSION : '1.0.0',
);
