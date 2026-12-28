<?php
/**
 * Plugin Name:       Helferblock
 * Plugin URI:        https://github.com/troesner-clesk/wp-helferblock
 * Description:       Helfer für Feste und Veranstaltungen einteilen, samt Aufbau und Abbau: Bereiche mit Zeitslots und Plätzen, Anmeldung über einen Block, Übersicht im Backend, Excel-Export und Benachrichtigung per E-Mail.
 * Version:           1.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Tobias Rösner
 * Author URI:        https://github.com/troesner-clesk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       helferblock
 * Update URI:        https://github.com/troesner-clesk/wp-helferblock
 *
 * @package Helferblock
 */

defined( 'ABSPATH' ) || exit;

define( 'HELFERBLOCK_VERSION', '1.1.0' );
define( 'HELFERBLOCK_DIR', plugin_dir_path( __FILE__ ) );
define( 'HELFERBLOCK_URL', plugin_dir_url( __FILE__ ) );

require_once HELFERBLOCK_DIR . 'includes/class-settings.php';
require_once HELFERBLOCK_DIR . 'includes/class-services.php';
require_once HELFERBLOCK_DIR . 'includes/class-registrations.php';
require_once HELFERBLOCK_DIR . 'includes/class-mail.php';
require_once HELFERBLOCK_DIR . 'includes/class-signup.php';
require_once HELFERBLOCK_DIR . 'includes/class-block.php';

Helferblock_Registrations::init();
Helferblock_Signup::init();
Helferblock_Block::init();

if ( is_admin() ) {
	require_once HELFERBLOCK_DIR . 'includes/class-xlsx.php';
	require_once HELFERBLOCK_DIR . 'includes/class-export.php';
	require_once HELFERBLOCK_DIR . 'includes/class-privacy.php';
	require_once HELFERBLOCK_DIR . 'includes/class-admin.php';
	Helferblock_Export::init();
	Helferblock_Privacy::init();
	Helferblock_Admin::init();
}

register_activation_hook( __FILE__, array( 'Helferblock_Registrations', 'install' ) );
