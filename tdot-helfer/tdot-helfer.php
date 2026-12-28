<?php
/**
 * Plugin Name:       Tag der offenen Tür: Helfer
 * Plugin URI:        https://github.com/troesner-clesk/plugin-tag-der-offenen-tuer
 * Description:       Helfer für Aufbau, Veranstaltungstag und Abbau einteilen: Bereiche mit Zeitslots und Plätzen, Anmeldung über einen Block, Übersicht im Backend, Excel-Export und Benachrichtigung per E-Mail.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Tobias Rösner
 * Author URI:        https://github.com/troesner-clesk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tdot-helfer
 * Update URI:        https://github.com/troesner-clesk/plugin-tag-der-offenen-tuer
 *
 * @package TDOT_Helfer
 */

defined( 'ABSPATH' ) || exit;

define( 'TDOT_VERSION', '1.0.0' );
define( 'TDOT_DIR', plugin_dir_path( __FILE__ ) );
define( 'TDOT_URL', plugin_dir_url( __FILE__ ) );

require_once TDOT_DIR . 'includes/class-settings.php';
require_once TDOT_DIR . 'includes/class-services.php';
require_once TDOT_DIR . 'includes/class-registrations.php';
require_once TDOT_DIR . 'includes/class-mail.php';
require_once TDOT_DIR . 'includes/class-signup.php';
require_once TDOT_DIR . 'includes/class-block.php';

TDOT_Registrations::init();
TDOT_Signup::init();
TDOT_Block::init();

if ( is_admin() ) {
	require_once TDOT_DIR . 'includes/class-xlsx.php';
	require_once TDOT_DIR . 'includes/class-export.php';
	require_once TDOT_DIR . 'includes/class-privacy.php';
	require_once TDOT_DIR . 'includes/class-admin.php';
	TDOT_Export::init();
	TDOT_Privacy::init();
	TDOT_Admin::init();
}

register_activation_hook( __FILE__, array( 'TDOT_Registrations', 'install' ) );
