<?php
/**
 * Beispieldaten für die Demo in WordPress Playground (siehe README). Namen, Adressen und Nummern sind erfunden.
 * Auch Grundlage der Bilder in der README.
 *
 * @package Helfer_Anmeldung
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once '/wordpress/wp-load.php';
}

update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'date_format', 'j. F Y' );
update_option( 'blogname', 'Schule am Stadtpark' );
update_option( 'blogdescription', '' );

// Ein Samstag in frühestens zwei Monaten, damit die Demo immer in der Zukunft liegt.
$helfer_anmeldung_day  = new DateTimeImmutable( 'saturday +9 weeks', wp_timezone() );
$helfer_anmeldung_date = static function ( $offset ) use ( $helfer_anmeldung_day ) {
	return $helfer_anmeldung_day->modify( $offset )->format( 'Y-m-d' );
};
$helfer_anmeldung_area = static function ( $name, $helpers, $description = '', $highlight = '' ) {
	return array(
		'name'        => $name,
		'description' => $description,
		'helpers'     => max( 1, $helpers ),
		'unlimited'   => 0 === $helpers,
		'highlight'   => $highlight,
	);
};

$helfer_anmeldung_slot = static function ( ...$values ) {
	return array_combine( array( 'start', 'end' ), $values );
};
$helfer_anmeldung_row  = static function ( $offset, $hint ) use ( $helfer_anmeldung_date ) {
	return array(
		'date' => $helfer_anmeldung_date( $offset ),
		'hint' => $hint,
	);
};

Helfer_Anmeldung_Settings::save(
	Helfer_Anmeldung_Settings::sanitize(
		array(
			'open'       => true,
			'event_date' => $helfer_anmeldung_date( '+0 days' ),
			'time_slots' => array( $helfer_anmeldung_slot( '10:00', '12:00' ), $helfer_anmeldung_slot( '12:00', '14:00' ), $helfer_anmeldung_slot( '14:00', '16:00' ) ),
			'areas'      => array(
				$helfer_anmeldung_area( 'Empfang', 2, 'Gäste begrüßen, Lageplan ausgeben' ),
				$helfer_anmeldung_area( 'Kaffee und Kuchen', 3 ),
				$helfer_anmeldung_area( 'Getränke', 2 ),
				$helfer_anmeldung_area( 'Grill', 3, 'Mit Gesundheitszeugnis' ),
				$helfer_anmeldung_area( 'Kinderprogramm', 2, 'Schminken, Basteln, Torwand' ),
				$helfer_anmeldung_area( 'Springer', 0, 'Hilft, wo es gerade eng wird', '#fdf0c4' ),
			),
			'aufbau'     => array( $helfer_anmeldung_row( '-2 days', 'ab 16 Uhr' ), $helfer_anmeldung_row( '-1 day', 'ab 14 Uhr' ) ),
			'abbau'      => array( $helfer_anmeldung_row( '+0 days', 'ab 16 Uhr' ), $helfer_anmeldung_row( '+1 day', 'ab 10 Uhr' ) ),
			'recipients' => 'orga@example.org',
			'pages'      => home_url( '/helfen/' ),
		)
	)
);

$helfer_anmeldung_people = array(
	'Mila Sommer'    => array(
		'Empfang'           => 0,
		'Kaffee und Kuchen' => 1,
	),
	'Jonas Lindner'  => array(
		'Empfang' => 0,
		'Grill'   => 1,
	),
	'Emma Vogt'      => array(
		'Empfang' => 1,
		'aufbau'  => 0,
	),
	'Paul Reuter'    => array(
		'Kaffee und Kuchen' => 0,
		'aufbau'            => 1,
	),
	'Lina Hartwig'   => array(
		'Kaffee und Kuchen' => 1,
		'abbau'             => 1,
	),
	'Theo Brandt'    => array(
		'Kaffee und Kuchen' => 1,
		'Springer'          => 2,
	),
	'Nora Seidel'    => array(
		'Getränke' => 0,
		'Empfang'  => 2,
	),
	'Felix Arndt'    => array(
		'Getränke' => 1,
		'aufbau'   => 1,
	),
	'Clara Winter'   => array(
		'Grill' => 0,
		'abbau' => 0,
	),
	'Ole Petersen'   => array(
		'Grill'    => 0,
		'Getränke' => 2,
	),
	'Ida Krämer'     => array(
		'Grill'          => 0,
		'Kinderprogramm' => 1,
	),
	'Max Engel'      => array(
		'Kinderprogramm' => 0,
		'aufbau'         => 0,
	),
	'Leni Böhm'      => array(
		'Kinderprogramm' => 1,
		'Springer'       => 0,
	),
	'Anton Schreier' => array(
		'Kinderprogramm' => 2,
		'abbau'          => 1,
	),
	'Greta Falk'     => array(
		'Springer' => 0,
		'Grill'    => 2,
	),
);

$helfer_anmeldung_settings = Helfer_Anmeldung_Settings::get();
$helfer_anmeldung_services = Helfer_Anmeldung_Services::all();
$helfer_anmeldung_areas    = array_column( $helfer_anmeldung_settings['areas'], 'id', 'name' );
$helfer_anmeldung_number   = 0;
Helfer_Anmeldung_Registrations::delete_all();
foreach ( $helfer_anmeldung_people as $helfer_anmeldung_name => $helfer_anmeldung_wishes ) {
	++$helfer_anmeldung_number;
	$helfer_anmeldung_ids = array();
	foreach ( $helfer_anmeldung_wishes as $helfer_anmeldung_what => $helfer_anmeldung_when ) {
		$helfer_anmeldung_ids[] = isset( $helfer_anmeldung_settings[ $helfer_anmeldung_what ] )
			? Helfer_Anmeldung_Services::id( $helfer_anmeldung_what, $helfer_anmeldung_settings[ $helfer_anmeldung_what ][ $helfer_anmeldung_when ]['id'] )
			: Helfer_Anmeldung_Services::id( 'event', $helfer_anmeldung_settings['time_slots'][ $helfer_anmeldung_when ]['id'], $helfer_anmeldung_areas[ $helfer_anmeldung_what ] );
	}
	Helfer_Anmeldung_Registrations::add(
		array(
			'name'  => $helfer_anmeldung_name,
			'email' => strtolower( remove_accents( strtok( $helfer_anmeldung_name, ' ' ) ) ) . '@example.org',
			'phone' => 0 === $helfer_anmeldung_number % 3 ? '030 23125 0' . ( 10 + $helfer_anmeldung_number ) : '',
		),
		array_intersect_key( $helfer_anmeldung_services, array_flip( $helfer_anmeldung_ids ) )
	);
}

if ( ! get_page_by_path( 'helfen' ) ) {
	wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => 'helfen',
			'post_title'   => 'Helfer gesucht',
			'post_content' => '<!-- wp:paragraph --><p>Such dir einen oder mehrere Dienste aus. Wir melden uns vor der Veranstaltung mit allen Einzelheiten.</p><!-- /wp:paragraph --><!-- wp:helfer-anmeldung/formular /-->',
		)
	);
}
flush_rewrite_rules();
