<?php
/**
 * Plugin Name:       WP Helfer-Anmeldung
 * Plugin URI:        https://github.com/troesner-clesk/wp-helfer-anmeldung
 * Description:       Helfer für Feste und Veranstaltungen einteilen, samt Aufbau und Abbau: Bereiche mit Zeitslots und Plätzen, Anmeldung über einen Block, Übersicht im Backend, Excel-Export und Benachrichtigung per E-Mail.
 * Version:           1.2.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Tobias Rösner
 * Author URI:        https://github.com/troesner-clesk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-helfer-anmeldung
 * Update URI:        https://github.com/troesner-clesk/wp-helfer-anmeldung
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

define( 'HELFER_ANMELDUNG_VERSION', '1.2.0' );
define( 'HELFER_ANMELDUNG_DIR', plugin_dir_path( __FILE__ ) );
define( 'HELFER_ANMELDUNG_URL', plugin_dir_url( __FILE__ ) );

require_once HELFER_ANMELDUNG_DIR . 'includes/class-settings.php';
require_once HELFER_ANMELDUNG_DIR . 'includes/class-services.php';
require_once HELFER_ANMELDUNG_DIR . 'includes/class-registrations.php';
require_once HELFER_ANMELDUNG_DIR . 'includes/class-mail.php';
require_once HELFER_ANMELDUNG_DIR . 'includes/class-signup.php';
require_once HELFER_ANMELDUNG_DIR . 'includes/class-block.php';

Helfer_Anmeldung_Registrations::init();
Helfer_Anmeldung_Signup::init();
Helfer_Anmeldung_Block::init();

if ( is_admin() ) {
	require_once HELFER_ANMELDUNG_DIR . 'includes/class-xlsx.php';
	require_once HELFER_ANMELDUNG_DIR . 'includes/class-export.php';
	require_once HELFER_ANMELDUNG_DIR . 'includes/class-privacy.php';
	require_once HELFER_ANMELDUNG_DIR . 'includes/class-admin.php';
	Helfer_Anmeldung_Export::init();
	Helfer_Anmeldung_Privacy::init();
	Helfer_Anmeldung_Admin::init();
}

register_activation_hook( __FILE__, array( 'Helfer_Anmeldung_Registrations', 'install' ) );
