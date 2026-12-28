<?php
/**
 * Beispieldaten für die Demo in WordPress Playground (siehe README). Namen, Adressen und Nummern sind erfunden.
 * Auch Grundlage der Bilder in der README.
 *
 * @package Helferblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once '/wordpress/wp-load.php';
}

update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'date_format', 'j. F Y' );
update_option( 'blogname', 'Schule am Stadtpark' );
update_option( 'blogdescription', '' );

// Ein Samstag in frühestens zwei Monaten, damit die Demo immer in der Zukunft liegt.
$helferblock_day  = new DateTimeImmutable( 'saturday +9 weeks', wp_timezone() );
$helferblock_date = static function ( $offset ) use ( $helferblock_day ) {
	return $helferblock_day->modify( $offset )->format( 'Y-m-d' );
};
$helferblock_area = static function ( $name, $helpers, $description = '', $highlight = '' ) {
	return array(
		'name'        => $name,
		'description' => $description,
		'helpers'     => max( 1, $helpers ),
		'unlimited'   => 0 === $helpers,
		'highlight'   => $highlight,
	);
};

$helferblock_slot = static function ( ...$values ) {
	return array_combine( array( 'start', 'end' ), $values );
};
$helferblock_row  = static function ( $offset, $hint ) use ( $helferblock_date ) {
	return array(
		'date' => $helferblock_date( $offset ),
		'hint' => $hint,
	);
};

Helferblock_Settings::save(
	Helferblock_Settings::sanitize(
		array(
			'open'       => true,
			'event_date' => $helferblock_date( '+0 days' ),
			'time_slots' => array( $helferblock_slot( '10:00', '12:00' ), $helferblock_slot( '12:00', '14:00' ), $helferblock_slot( '14:00', '16:00' ) ),
			'areas'      => array(
				$helferblock_area( 'Empfang', 2, 'Gäste begrüßen, Lageplan ausgeben' ),
				$helferblock_area( 'Kaffee und Kuchen', 3 ),
				$helferblock_area( 'Getränke', 2 ),
				$helferblock_area( 'Grill', 3, 'Mit Gesundheitszeugnis' ),
				$helferblock_area( 'Kinderprogramm', 2, 'Schminken, Basteln, Torwand' ),
				$helferblock_area( 'Springer', 0, 'Hilft, wo es gerade eng wird', '#fdf0c4' ),
			),
			'aufbau'     => array( $helferblock_row( '-2 days', 'ab 16 Uhr' ), $helferblock_row( '-1 day', 'ab 14 Uhr' ) ),
			'abbau'      => array( $helferblock_row( '+0 days', 'ab 16 Uhr' ), $helferblock_row( '+1 day', 'ab 10 Uhr' ) ),
			'recipients' => 'orga@example.org',
			'pages'      => home_url( '/helfen/' ),
		)
	)
);

$helferblock_people = array(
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

$helferblock_settings = Helferblock_Settings::get();
$helferblock_services = Helferblock_Services::all();
$helferblock_areas    = array_column( $helferblock_settings['areas'], 'id', 'name' );
$helferblock_number   = 0;
Helferblock_Registrations::delete_all();
foreach ( $helferblock_people as $helferblock_name => $helferblock_wishes ) {
	++$helferblock_number;
	$helferblock_ids = array();
	foreach ( $helferblock_wishes as $helferblock_what => $helferblock_when ) {
		$helferblock_ids[] = isset( $helferblock_settings[ $helferblock_what ] )
			? Helferblock_Services::id( $helferblock_what, $helferblock_settings[ $helferblock_what ][ $helferblock_when ]['id'] )
			: Helferblock_Services::id( 'event', $helferblock_settings['time_slots'][ $helferblock_when ]['id'], $helferblock_areas[ $helferblock_what ] );
	}
	Helferblock_Registrations::add(
		array(
			'name'  => $helferblock_name,
			'email' => strtolower( remove_accents( strtok( $helferblock_name, ' ' ) ) ) . '@example.org',
			'phone' => 0 === $helferblock_number % 3 ? '030 23125 0' . ( 10 + $helferblock_number ) : '',
		),
		array_intersect_key( $helferblock_services, array_flip( $helferblock_ids ) )
	);
}

if ( ! get_page_by_path( 'helfen' ) ) {
	wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => 'helfen',
			'post_title'   => 'Helfer gesucht',
			'post_content' => '<!-- wp:paragraph --><p>Such dir einen oder mehrere Dienste aus. Wir melden uns vor der Veranstaltung mit allen Einzelheiten.</p><!-- /wp:paragraph --><!-- wp:helferblock/anmeldung /-->',
		)
	);
}
flush_rewrite_rules();
