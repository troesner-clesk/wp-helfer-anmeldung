<?php
/**
 * Beispieldaten für die Demo in WordPress Playground (siehe README). Namen, Adressen und Nummern sind erfunden.
 * Auch Grundlage der Bilder in der README.
 *
 * @package TDOT_Helfer
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once '/wordpress/wp-load.php';
}

update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'date_format', 'j. F Y' );
update_option( 'blogname', 'Schule am Stadtpark' );
update_option( 'blogdescription', '' );

// Ein Samstag in frühestens zwei Monaten, damit die Demo immer in der Zukunft liegt.
$tdot_day  = new DateTimeImmutable( 'saturday +9 weeks', wp_timezone() );
$tdot_date = static function ( $offset ) use ( $tdot_day ) {
	return $tdot_day->modify( $offset )->format( 'Y-m-d' );
};
$tdot_area = static function ( $name, $helpers, $description = '', $highlight = '' ) {
	return array(
		'name'        => $name,
		'description' => $description,
		'helpers'     => max( 1, $helpers ),
		'unlimited'   => 0 === $helpers,
		'highlight'   => $highlight,
	);
};

$tdot_slot = static function ( ...$values ) {
	return array_combine( array( 'start', 'end' ), $values );
};
$tdot_row  = static function ( $offset, $hint ) use ( $tdot_date ) {
	return array(
		'date' => $tdot_date( $offset ),
		'hint' => $hint,
	);
};

TDOT_Settings::save(
	TDOT_Settings::sanitize(
		array(
			'open'       => true,
			'event_date' => $tdot_date( '+0 days' ),
			'time_slots' => array( $tdot_slot( '10:00', '12:00' ), $tdot_slot( '12:00', '14:00' ), $tdot_slot( '14:00', '16:00' ) ),
			'areas'      => array(
				$tdot_area( 'Empfang', 2, 'Gäste begrüßen, Lageplan ausgeben' ),
				$tdot_area( 'Kaffee und Kuchen', 3 ),
				$tdot_area( 'Getränke', 2 ),
				$tdot_area( 'Grill', 3, 'Mit Gesundheitszeugnis' ),
				$tdot_area( 'Kinderprogramm', 2, 'Schminken, Basteln, Torwand' ),
				$tdot_area( 'Springer', 0, 'Hilft, wo es gerade eng wird', '#fdf0c4' ),
			),
			'aufbau'     => array( $tdot_row( '-2 days', 'ab 16 Uhr' ), $tdot_row( '-1 day', 'ab 14 Uhr' ) ),
			'abbau'      => array( $tdot_row( '+0 days', 'ab 16 Uhr' ), $tdot_row( '+1 day', 'ab 10 Uhr' ) ),
			'recipients' => 'orga@example.org',
			'pages'      => home_url( '/helfen/' ),
		)
	)
);

$tdot_people = array(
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

$tdot_settings = TDOT_Settings::get();
$tdot_services = TDOT_Services::all();
$tdot_areas    = array_column( $tdot_settings['areas'], 'id', 'name' );
$tdot_number   = 0;
TDOT_Registrations::delete_all();
foreach ( $tdot_people as $tdot_name => $tdot_wishes ) {
	++$tdot_number;
	$tdot_ids = array();
	foreach ( $tdot_wishes as $tdot_what => $tdot_when ) {
		$tdot_ids[] = isset( $tdot_settings[ $tdot_what ] )
			? TDOT_Services::id( $tdot_what, $tdot_settings[ $tdot_what ][ $tdot_when ]['id'] )
			: TDOT_Services::id( 'event', $tdot_settings['time_slots'][ $tdot_when ]['id'], $tdot_areas[ $tdot_what ] );
	}
	TDOT_Registrations::add(
		array(
			'name'  => $tdot_name,
			'email' => strtolower( remove_accents( strtok( $tdot_name, ' ' ) ) ) . '@example.org',
			'phone' => 0 === $tdot_number % 3 ? '030 23125 0' . ( 10 + $tdot_number ) : '',
		),
		array_intersect_key( $tdot_services, array_flip( $tdot_ids ) )
	);
}

if ( ! get_page_by_path( 'helfen' ) ) {
	wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => 'helfen',
			'post_title'   => 'Helfer gesucht',
			'post_content' => '<!-- wp:paragraph --><p>Such dir einen oder mehrere Dienste aus. Wir melden uns vor der Veranstaltung mit allen Einzelheiten.</p><!-- /wp:paragraph --><!-- wp:tdot/helfer /-->',
		)
	);
}
flush_rewrite_rules();
