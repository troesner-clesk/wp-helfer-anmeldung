<?php
/**
 * Backend: Übersicht der Anmeldungen und Einstellungen.
 *
 * @package Helfer_Anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menü „Helfer“. Alles, was etwas ändert, läuft über admin-post.php mit Rechteprüfung und Nonce.
 */
final class Helfer_Anmeldung_Admin {

	const PAGE          = 'helfer-anmeldung';
	const SETTINGS_PAGE = 'helfer-anmeldung-einstellungen';

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_helfer_anmeldung_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_helfer_anmeldung_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_helfer_anmeldung_empty', array( __CLASS__, 'handle_empty' ) );
		add_action( 'admin_post_helfer_anmeldung_link', array( __CLASS__, 'handle_link' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( HELFER_ANMELDUNG_DIR . 'wp-helfer-anmeldung.php' ), array( __CLASS__, 'plugin_link' ) );
	}

	/**
	 * Benötigtes Recht.
	 *
	 * @return string
	 */
	private static function capability() {
		/**
		 * Recht, das Anmeldungen und Einstellungen öffnet.
		 *
		 * @param string $capability Recht, Vorgabe „manage_options“ (Administratoren).
		 */
		return (string) apply_filters( 'helfer_anmeldung_capability', 'manage_options' );
	}

	/**
	 * Rechte und Nonce prüfen, sonst abbrechen.
	 *
	 * @param string $action Name der Aktion, zugleich Name der Nonce.
	 */
	public static function guard( $action ) {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'Dafür fehlt die Berechtigung.', 'wp-helfer-anmeldung' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Menü anlegen.
	 */
	public static function menu() {
		$capability = self::capability();
		add_menu_page( __( 'Helfer-Anmeldungen', 'wp-helfer-anmeldung' ), __( 'Helfer', 'wp-helfer-anmeldung' ), $capability, self::PAGE, array( __CLASS__, 'render_list' ), 'dashicons-groups', 30 );
		add_submenu_page( self::PAGE, __( 'Helfer-Anmeldungen', 'wp-helfer-anmeldung' ), __( 'Anmeldungen', 'wp-helfer-anmeldung' ), $capability, self::PAGE, array( __CLASS__, 'render_list' ) );
		add_submenu_page( self::PAGE, __( 'Helfer: Einstellungen', 'wp-helfer-anmeldung' ), __( 'Einstellungen', 'wp-helfer-anmeldung' ), $capability, self::SETTINGS_PAGE, array( __CLASS__, 'render_settings' ) );
	}

	/**
	 * Stile und Skript nur auf den eigenen Seiten laden.
	 */
	public static function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- entscheidet nur, ob Stile geladen werden.
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );
		if ( self::PAGE === $page || self::SETTINGS_PAGE === $page ) {
			wp_enqueue_style( 'helfer-anmeldung-admin', HELFER_ANMELDUNG_URL . 'assets/admin.css', array(), HELFER_ANMELDUNG_VERSION );
			wp_enqueue_script( 'helfer-anmeldung-admin', HELFER_ANMELDUNG_URL . 'assets/admin.js', array(), HELFER_ANMELDUNG_VERSION, true );
		}
	}

	/**
	 * Link „Einstellungen“ in der Plugin-Liste.
	 *
	 * @param array $links Vorhandene Links.
	 * @return array
	 */
	public static function plugin_link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( self::SETTINGS_PAGE ) ) . '">' . esc_html__( 'Einstellungen', 'wp-helfer-anmeldung' ) . '</a>' );
		return $links;
	}

	/**
	 * Einstellungen speichern.
	 */
	public static function handle_save() {
		self::guard( 'helfer_anmeldung_save' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce prüft guard(), Eingaben bereinigt Helfer_Anmeldung_Settings::sanitize().
		$raw    = isset( $_POST['helfer_anmeldung'] ) && is_array( $_POST['helfer_anmeldung'] ) ? wp_unslash( $_POST['helfer_anmeldung'] ) : array();
		$result = Helfer_Anmeldung_Registrations::with_lock(
			static function () use ( $raw ) {
				if ( Helfer_Anmeldung_Settings::fingerprint() !== Helfer_Anmeldung_Settings::line( $raw['stand'] ?? '' ) ) {
					return new WP_Error( 'stale' );
				}
				$settings = Helfer_Anmeldung_Settings::sanitize( $raw );
				Helfer_Anmeldung_Settings::save( $settings );
				return Helfer_Anmeldung_Settings::lost_rows( $raw, $settings ) ? 'dropped' : 'saved';
			}
		);
		self::back( self::SETTINGS_PAGE, is_wp_error( $result ) ? $result->get_error_code() : $result );
	}

	/**
	 * Eine Anmeldung löschen.
	 */
	public static function handle_delete() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce prüft guard() in der nächsten Zeile.
		$id = absint( $_POST['id'] ?? 0 );
		self::guard( 'helfer_anmeldung_delete_' . $id );
		Helfer_Anmeldung_Registrations::delete( $id );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce ist geprüft.
		self::back( self::PAGE, 'deleted', array( 'art' => sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ) ) );
	}

	/**
	 * Alle Anmeldungen löschen.
	 */
	public static function handle_empty() {
		self::guard( 'helfer_anmeldung_empty' );
		Helfer_Anmeldung_Registrations::delete_all();
		self::back( self::PAGE, 'emptied' );
	}

	/**
	 * Geheimen Excel-Link einschalten, erneuern oder abschalten.
	 */
	public static function handle_link() {
		self::guard( 'helfer_anmeldung_link' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce ist geprüft.
		$enable = 'an' === sanitize_key( wp_unslash( $_POST['link'] ?? '' ) );
		Helfer_Anmeldung_Settings::set_token( $enable );
		self::back( self::SETTINGS_PAGE, $enable ? 'link_on' : 'link_off' );
	}

	/**
	 * Adresse einer eigenen Seite.
	 *
	 * @param string $page Seite.
	 * @param array  $args Weitere Angaben.
	 * @return string
	 */
	private static function url( $page, array $args = array() ) {
		return add_query_arg( array( 'page' => $page ) + $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Nach einer Aktion zurück zur Seite, mit Meldung.
	 *
	 * @param string $page    Seite.
	 * @param string $message Kurzname der Meldung.
	 * @param array  $args    Weitere Angaben.
	 */
	private static function back( $page, $message, array $args = array() ) {
		wp_safe_redirect( self::url( $page, $args + array( 'meldung' => $message ) ) );
		exit;
	}

	/**
	 * Meldung nach einer Aktion anzeigen.
	 */
	private static function message() {
		$messages = array(
			'saved'    => array( 'success', __( 'Einstellungen gespeichert.', 'wp-helfer-anmeldung' ) ),
			'dropped'  => array( 'warning', __( 'Einstellungen gespeichert. Unvollständige Zeilen sind weggefallen, etwa ein Zeitslot mit gleichem Beginn und Ende. Bitte prüfen.', 'wp-helfer-anmeldung' ) ),
			'stale'    => array( 'error', __( 'Nicht gespeichert: Die Einstellungen wurden inzwischen an anderer Stelle geändert. Unten steht der aktuelle Stand, bitte die Änderungen dort noch einmal eintragen.', 'wp-helfer-anmeldung' ) ),
			'busy'     => array( 'error', __( 'Nicht gespeichert: Gerade melden sich viele gleichzeitig an. Bitte noch einmal versuchen.', 'wp-helfer-anmeldung' ) ),
			'deleted'  => array( 'success', __( 'Anmeldung gelöscht.', 'wp-helfer-anmeldung' ) ),
			'emptied'  => array( 'success', __( 'Alle Anmeldungen gelöscht.', 'wp-helfer-anmeldung' ) ),
			'link_on'  => array( 'success', __( 'Neuer Excel-Link erzeugt. Frühere Links gelten nicht mehr.', 'wp-helfer-anmeldung' ) ),
			'link_off' => array( 'success', __( 'Excel-Link abgeschaltet.', 'wp-helfer-anmeldung' ) ),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- wählt nur eine feste Meldung aus.
		$message = $messages[ sanitize_key( wp_unslash( $_GET['meldung'] ?? '' ) ) ] ?? null;
		if ( $message ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $message[0] ), esc_html( $message[1] ) );
		}
	}

	/**
	 * Verstecktes Formular mit einem Knopf, für Aktionen in Listen.
	 *
	 * @param string $action  Aktion.
	 * @param string $nonce   Name der Nonce.
	 * @param array  $fields  Versteckte Felder.
	 * @param string $label   Beschriftung.
	 * @param string $confirm Rückfrage vor dem Absenden, leer für keine.
	 * @param string $classes Klassen des Knopfs.
	 */
	private static function button( $action, $nonce, array $fields, $label, $confirm = '', $classes = 'button' ) {
		printf( '<form method="post" action="%s" class="helfer-anmeldung-inline" data-confirm="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $confirm ) );
		$fixed = array(
			'action'   => $action,
			'_wpnonce' => wp_create_nonce( $nonce ),
		);
		foreach ( $fixed + $fields as $name => $value ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
		}
		printf( '<button type="submit" class="%s">%s</button></form>', esc_attr( $classes ), esc_html( $label ) );
	}

	/* ---------------------------------------------------------------- Anmeldungen */

	/**
	 * Seite „Anmeldungen“.
	 */
	public static function render_list() {
		$settings = Helfer_Anmeldung_Settings::get();
		$rows     = Helfer_Anmeldung_Registrations::all();
		$doubles  = Helfer_Anmeldung_Registrations::doubles( $rows );
		$by_type  = array(
			'event'  => array(),
			'aufbau' => array(),
			'abbau'  => array(),
		);
		foreach ( $rows as $row ) {
			$by_type[ Helfer_Anmeldung_Services::type_of_row( $row ) ][] = $row;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- wählt nur die Ansicht.
		$type = sanitize_key( wp_unslash( $_GET['art'] ?? '' ) );
		$type = isset( $by_type[ $type ] ) ? $type : 'event';
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Helfer-Anmeldungen', 'wp-helfer-anmeldung' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=helfer_anmeldung_export' ), 'helfer_anmeldung_export' ) ); ?>"><?php esc_html_e( 'Als Excel herunterladen', 'wp-helfer-anmeldung' ); ?></a>
			<?php foreach ( $settings['pages'] as $page ) : ?>
				<a class="page-title-action" href="<?php echo esc_url( $page ); ?>" title="<?php echo esc_attr( $page ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Seite ansehen', 'wp-helfer-anmeldung' ); ?></a>
			<?php endforeach; ?>
			<hr class="wp-header-end">
			<?php self::message(); ?>

			<?php if ( ! $settings['open'] ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Die Anmeldung ist geschlossen.', 'wp-helfer-anmeldung' ); ?> <a href="<?php echo esc_url( self::url( self::SETTINGS_PAGE ) ); ?>"><?php esc_html_e( 'Zu den Einstellungen', 'wp-helfer-anmeldung' ); ?></a></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $by_type as $key => $entries ) : ?>
					<a class="nav-tab <?php echo $key === $type ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( self::url( self::PAGE, array( 'art' => $key ) ) ); ?>"><?php echo esc_html( Helfer_Anmeldung_Services::type_label( $key ) . ' (' . count( $entries ) . ')' ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'event' === $type ) {
				self::render_event_overview( $settings );
			} else {
				self::render_day_overview( $settings[ $type ], $type );
			}
			self::render_rows( $by_type[ $type ], $type, $doubles );
			?>

			<?php if ( $rows ) : ?>
				<h2><?php esc_html_e( 'Nach der Veranstaltung', 'wp-helfer-anmeldung' ); ?></h2>
				<p><?php esc_html_e( 'Namen und Kontaktdaten nur so lange aufheben, wie sie gebraucht werden. Vor der nächsten Veranstaltung müssen die alten Anmeldungen ohnehin weg, sonst belegen sie Plätze.', 'wp-helfer-anmeldung' ); ?></p>
				<?php
				self::button(
					'helfer_anmeldung_empty',
					'helfer_anmeldung_empty',
					array(),
					__( 'Alle Anmeldungen löschen', 'wp-helfer-anmeldung' ),
					/* translators: %d: Zahl der Anmeldungen */
					sprintf( _n( 'Wirklich %d Anmeldung löschen? Das lässt sich nicht rückgängig machen.', 'Wirklich alle %d Anmeldungen löschen? Das lässt sich nicht rückgängig machen.', count( $rows ), 'wp-helfer-anmeldung' ), count( $rows ) ),
					'button helfer-anmeldung-danger'
				);
				?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Belegung der Bereiche je Zeitslot.
	 *
	 * @param array $settings Einstellungen.
	 */
	private static function render_event_overview( array $settings ) {
		$counts = Helfer_Anmeldung_Registrations::counts();
		if ( ! $settings['areas'] || ! $settings['time_slots'] ) {
			echo '<p>' . esc_html__( 'Noch keine Bereiche oder Zeitslots eingetragen.', 'wp-helfer-anmeldung' ) . '</p>';
			return;
		}
		?>
		<table class="widefat helfer-anmeldung-overview">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Bereich', 'wp-helfer-anmeldung' ); ?></th>
				<?php foreach ( $settings['time_slots'] as $slot ) : ?>
					<th scope="col"><?php echo esc_html( Helfer_Anmeldung_Services::slot_label( $slot['start'] . '-' . $slot['end'] ) ); ?></th>
				<?php endforeach; ?>
			</tr></thead>
			<tbody>
			<?php foreach ( $settings['areas'] as $area ) : ?>
				<tr>
					<th scope="row"<?php echo '' !== $area['highlight'] ? ' style="' . esc_attr( 'background:' . $area['highlight'] . ';color:' . Helfer_Anmeldung_Settings::text_color( $area['highlight'] ) ) . '"' : ''; ?>><?php echo esc_html( $area['name'] ); ?></th>
					<?php
					foreach ( $settings['time_slots'] as $slot ) {
						$count = $counts[ Helfer_Anmeldung_Services::id( 'event', $slot['id'], $area['id'] ) ] ?? 0;
						if ( $area['unlimited'] ) {
							printf( '<td>%d</td>', absint( $count ) );
						} else {
							$missing = $area['helpers'] - $count;
							printf( '<td class="%s">%d / %d</td>', esc_attr( $missing <= 0 ? 'helfer-anmeldung-full' : ( 1 === $missing ? 'helfer-anmeldung-last' : 'helfer-anmeldung-missing' ) ), absint( $count ), absint( $area['helpers'] ) );
						}
					}
					?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Grün: vollständig besetzt. Gelb: ein Platz frei. Rot: mehrere Plätze frei.', 'wp-helfer-anmeldung' ); ?></p>
		<?php
	}

	/**
	 * Zahl der Anmeldungen je Aufbau- oder Abbautag.
	 *
	 * @param array  $days Tage aus den Einstellungen.
	 * @param string $type Art.
	 */
	private static function render_day_overview( array $days, $type ) {
		$counts = Helfer_Anmeldung_Registrations::counts();
		if ( ! $days ) {
			echo '<p>' . esc_html__( 'Noch keine Tage eingetragen.', 'wp-helfer-anmeldung' ) . '</p>';
			return;
		}
		echo '<table class="widefat helfer-anmeldung-overview"><tbody>';
		foreach ( $days as $day ) {
			printf(
				'<tr><th scope="row">%s</th><td>%s</td><td>%d</td></tr>',
				esc_html( Helfer_Anmeldung_Services::day_label( $day['date'], 'l, d.m.Y' ) ),
				esc_html( $day['hint'] ),
				absint( $counts[ Helfer_Anmeldung_Services::id( $type, $day['id'] ) ] ?? 0 )
			);
		}
		echo '</tbody></table>';
	}

	/**
	 * Liste der Anmeldungen einer Art.
	 *
	 * @param array  $rows    Anmeldungen.
	 * @param string $type    Art.
	 * @param true[] $doubles Mögliche Doppelbuchungen, Nummer => true.
	 */
	private static function render_rows( array $rows, $type, array $doubles ) {
		$services = Helfer_Anmeldung_Services::all();
		if ( ! $rows ) {
			echo '<p><em>' . esc_html__( 'Noch keine Anmeldungen.', 'wp-helfer-anmeldung' ) . '</em></p>';
			return;
		}
		?>
		<table class="widefat striped helfer-anmeldung-list">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Dienst', 'wp-helfer-anmeldung' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Name', 'wp-helfer-anmeldung' ); ?></th>
				<th scope="col"><?php esc_html_e( 'E-Mail', 'wp-helfer-anmeldung' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Telefon', 'wp-helfer-anmeldung' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Angemeldet am', 'wp-helfer-anmeldung' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Aktion', 'wp-helfer-anmeldung' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<?php $service = $services[ $row['service'] ] ?? null; ?>
				<tr>
					<td>
						<?php echo esc_html( $service ? Helfer_Anmeldung_Services::label( $service ) : $row['label'] ); ?>
						<?php if ( ! $service ) : ?>
							<span class="helfer-anmeldung-hint"><?php esc_html_e( 'steht nicht mehr in den Einstellungen', 'wp-helfer-anmeldung' ); ?></span>
						<?php endif; ?>
					</td>
					<td>
						<strong><?php echo esc_html( $row['name'] ); ?></strong>
						<?php if ( isset( $doubles[ $row['id'] ] ) ) : ?>
							<span class="helfer-anmeldung-hint"><?php esc_html_e( 'Name steht zur selben Zeit mehrfach', 'wp-helfer-anmeldung' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo '' !== $row['email'] ? '<a href="' . esc_url( 'mailto:' . $row['email'] ) . '">' . esc_html( $row['email'] ) . '</a>' : ''; ?></td>
					<td><?php echo esc_html( $row['phone'] ); ?></td>
					<td><?php echo esc_html( get_date_from_gmt( $row['created_at'], 'd.m.Y H:i' ) ); ?></td>
					<td>
						<?php
						self::button(
							'helfer_anmeldung_delete',
							'helfer_anmeldung_delete_' . $row['id'],
							array(
								'id'  => $row['id'],
								'art' => $type,
							),
							__( 'Löschen', 'wp-helfer-anmeldung' ),
							/* translators: %s: Name der Person */
							sprintf( __( 'Anmeldung von %s löschen?', 'wp-helfer-anmeldung' ), $row['name'] ),
							'button button-small'
						);
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/* -------------------------------------------------------------- Einstellungen */

	/**
	 * Seite „Einstellungen“.
	 */
	public static function render_settings() {
		$settings = Helfer_Anmeldung_Settings::get();
		$labels   = array(
			'aufbau'  => __( 'Überschrift Aufbau', 'wp-helfer-anmeldung' ),
			'abbau'   => __( 'Überschrift Abbau', 'wp-helfer-anmeldung' ),
			'event'   => __( 'Überschrift Veranstaltung', 'wp-helfer-anmeldung' ),
			'form'    => __( 'Überschrift Formular', 'wp-helfer-anmeldung' ),
			'success' => __( 'Text nach der Anmeldung', 'wp-helfer-anmeldung' ),
			'closed'  => __( 'Text bei geschlossener Anmeldung', 'wp-helfer-anmeldung' ),
		);
		?>
		<div class="wrap helfer-anmeldung-settings">
			<h1><?php esc_html_e( 'Helfer: Einstellungen', 'wp-helfer-anmeldung' ); ?></h1>
			<?php self::message(); ?>
			<p><?php esc_html_e( 'Das Formular kommt über den Block „Helfer-Anmeldung“ oder den Shortcode [helfer_anmeldung] auf eine Seite.', 'wp-helfer-anmeldung' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="helfer_anmeldung_save">
				<input type="hidden" name="helfer_anmeldung[stand]" value="<?php echo esc_attr( Helfer_Anmeldung_Settings::fingerprint() ); ?>">
				<?php wp_nonce_field( 'helfer_anmeldung_save' ); ?>

				<h2><?php esc_html_e( 'Veranstaltung', 'wp-helfer-anmeldung' ); ?></h2>
				<p><label><input type="checkbox" name="helfer_anmeldung[open]" value="1" <?php checked( $settings['open'] ); ?>> <?php esc_html_e( 'Anmeldung ist geöffnet', 'wp-helfer-anmeldung' ); ?></label></p>
				<p>
					<label for="helfer-anmeldung-event-date"><?php esc_html_e( 'Datum', 'wp-helfer-anmeldung' ); ?></label>
					<input type="date" id="helfer-anmeldung-event-date" name="helfer_anmeldung[event_date]" value="<?php echo esc_attr( $settings['event_date'] ); ?>">
					<span class="description"><?php esc_html_e( 'Nach dem jeweiligen Tag sind Dienste nicht mehr wählbar. Ohne Datum bleibt die Veranstaltung wählbar, bis die Anmeldung geschlossen wird.', 'wp-helfer-anmeldung' ); ?></span>
				</p>
				<p class="description"><?php esc_html_e( 'Namen, Uhrzeiten und Tage lassen sich auch später ändern, die Anmeldungen ziehen mit. Wer schon angemeldet ist, erfährt davon nicht automatisch.', 'wp-helfer-anmeldung' ); ?></p>

				<h2><?php esc_html_e( 'Zeitslots', 'wp-helfer-anmeldung' ); ?></h2>
				<?php self::rows( 'slot', $settings['time_slots'], __( 'Zeitslot hinzufügen', 'wp-helfer-anmeldung' ) ); ?>

				<h2><?php esc_html_e( 'Bereiche', 'wp-helfer-anmeldung' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Plätze gelten je Zeitslot.', 'wp-helfer-anmeldung' ); ?></p>
				<?php self::rows( 'area', $settings['areas'], __( 'Bereich hinzufügen', 'wp-helfer-anmeldung' ) ); ?>

				<h2><?php esc_html_e( 'Aufbau', 'wp-helfer-anmeldung' ); ?></h2>
				<?php self::rows( 'aufbau', $settings['aufbau'], __( 'Aufbautag hinzufügen', 'wp-helfer-anmeldung' ) ); ?>

				<h2><?php esc_html_e( 'Abbau', 'wp-helfer-anmeldung' ); ?></h2>
				<?php self::rows( 'abbau', $settings['abbau'], __( 'Abbautag hinzufügen', 'wp-helfer-anmeldung' ) ); ?>

				<h2><?php esc_html_e( 'Benachrichtigung', 'wp-helfer-anmeldung' ); ?></h2>
				<p>
					<label for="helfer-anmeldung-recipients"><?php esc_html_e( 'E-Mail bei neuer Anmeldung an', 'wp-helfer-anmeldung' ); ?></label><br>
					<input type="text" class="large-text" id="helfer-anmeldung-recipients" name="helfer_anmeldung[recipients]" value="<?php echo esc_attr( $settings['recipients'] ); ?>" placeholder="orga@example.org, team@example.org">
					<span class="description"><?php esc_html_e( 'Mehrere Adressen mit Komma trennen.', 'wp-helfer-anmeldung' ); ?></span>
				</p>
				<?php if ( Helfer_Anmeldung_Settings::recipients( false ) ) : ?>
					<div class="notice notice-error inline"><p>
						<?php
						/* translators: %s: Liste der ungültigen Einträge */
						echo esc_html( sprintf( __( 'Keine gültige E-Mail-Adresse, bekommt keine Nachricht: %s', 'wp-helfer-anmeldung' ), implode( ', ', Helfer_Anmeldung_Settings::recipients( false ) ) ) );
						?>
					</p></div>
				<?php endif; ?>
				<p>
					<label for="helfer-anmeldung-pages"><?php esc_html_e( 'Seiten mit dem Formular, eine Adresse je Zeile', 'wp-helfer-anmeldung' ); ?></label><br>
					<textarea class="large-text" rows="2" id="helfer-anmeldung-pages" name="helfer_anmeldung[pages]" placeholder="https://example.org/helfen/"><?php echo esc_textarea( implode( "\n", $settings['pages'] ) ); ?></textarea>
					<span class="description"><?php esc_html_e( 'Freiwillig. Die Links stehen in den E-Mails und über der Liste der Anmeldungen.', 'wp-helfer-anmeldung' ); ?></span>
				</p>

				<h2><?php esc_html_e( 'Texte und Farbe', 'wp-helfer-anmeldung' ); ?></h2>
				<?php foreach ( Helfer_Anmeldung_Settings::text_defaults() as $key => $default ) : ?>
					<p>
						<label for="helfer-anmeldung-text-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $labels[ $key ] ); ?></label><br>
						<input type="text" class="large-text" id="helfer-anmeldung-text-<?php echo esc_attr( $key ); ?>" name="helfer_anmeldung[texts][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings['texts'][ $key ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $default ); ?>" maxlength="300">
					</p>
				<?php endforeach; ?>
				<p>
					<label for="helfer-anmeldung-accent"><?php esc_html_e( 'Akzentfarbe', 'wp-helfer-anmeldung' ); ?></label>
					<input type="color" id="helfer-anmeldung-accent" name="helfer_anmeldung[accent]" value="<?php echo esc_attr( $settings['accent'] ); ?>">
				</p>

				<?php submit_button( __( 'Einstellungen speichern', 'wp-helfer-anmeldung' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Excel-Link ohne WordPress-Zugang', 'wp-helfer-anmeldung' ); ?></h2>
			<p><?php esc_html_e( 'Für alle in der Organisation, die kein WordPress-Konto haben: ein geheimer Link, der immer die aktuelle Excel-Datei liefert. Wer ihn hat, sieht alle Namen und Kontaktdaten. Bitte nur gezielt weitergeben und nach der Veranstaltung abschalten.', 'wp-helfer-anmeldung' ); ?></p>
			<?php
			if ( '' === Helfer_Anmeldung_Settings::token() ) {
				self::button( 'helfer_anmeldung_link', 'helfer_anmeldung_link', array( 'link' => 'an' ), __( 'Link einschalten', 'wp-helfer-anmeldung' ) );
			} else {
				printf( '<p><input type="text" class="large-text code" readonly value="%s" aria-label="%s"></p>', esc_attr( Helfer_Anmeldung_Export::link() ), esc_attr__( 'Geheimer Link', 'wp-helfer-anmeldung' ) );
				self::button( 'helfer_anmeldung_link', 'helfer_anmeldung_link', array( 'link' => 'an' ), __( 'Neuen Link erzeugen', 'wp-helfer-anmeldung' ), __( 'Der bisherige Link gilt danach nicht mehr. Fortfahren?', 'wp-helfer-anmeldung' ) );
				self::button( 'helfer_anmeldung_link', 'helfer_anmeldung_link', array( 'link' => 'aus' ), __( 'Link abschalten', 'wp-helfer-anmeldung' ) );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Liste mit Zeilen zum Hinzufügen und Entfernen.
	 *
	 * @param string $kind Art der Zeile: slot, area, aufbau oder abbau.
	 * @param array  $rows Vorhandene Zeilen.
	 * @param string $add  Beschriftung des Knopfs.
	 */
	private static function rows( $kind, array $rows, $add ) {
		echo '<div class="helfer-anmeldung-rows">';
		foreach ( array_values( $rows ) as $index => $row ) {
			self::row( $kind, (string) $index, $row );
		}
		echo '</div><template>';
		self::row( $kind, '__nr__', array() );
		printf( '</template><p><button type="button" class="button" data-helfer-anmeldung-add>%s</button></p>', esc_html( $add ) );
	}

	/**
	 * Eine Zeile. Jede hat eine eigene Nummer, damit zusammengehörige Felder beim Speichern zusammenbleiben.
	 *
	 * @param string $kind  Art der Zeile.
	 * @param string $index Nummer oder Platzhalter der Vorlage.
	 * @param array  $row   Werte, leer für eine neue Zeile.
	 */
	private static function row( $kind, $index, array $row ) {
		$lists = array(
			'slot' => 'time_slots',
			'area' => 'areas',
		);
		$name  = 'helfer_anmeldung[' . ( $lists[ $kind ] ?? $kind ) . '][' . $index . ']';

		echo '<div class="helfer-anmeldung-row">';
		printf( '<input type="hidden" name="%s[id]" value="%s">', esc_attr( $name ), esc_attr( $row['id'] ?? '' ) );
		if ( 'slot' === $kind ) {
			printf( '<input type="time" name="%s[start]" value="%s" required aria-label="%s">', esc_attr( $name ), esc_attr( $row['start'] ?? '' ), esc_attr__( 'Beginn', 'wp-helfer-anmeldung' ) );
			echo '<span>' . esc_html__( 'bis', 'wp-helfer-anmeldung' ) . '</span>';
			printf( '<input type="time" name="%s[end]" value="%s" required aria-label="%s" data-helfer-anmeldung-same="%s">', esc_attr( $name ), esc_attr( $row['end'] ?? '' ), esc_attr__( 'Ende', 'wp-helfer-anmeldung' ), esc_attr__( 'Beginn und Ende sind gleich.', 'wp-helfer-anmeldung' ) );
		} elseif ( 'area' === $kind ) {
			printf( '<input type="text" class="helfer-anmeldung-wide" name="%1$s[name]" value="%2$s" required maxlength="150" placeholder="%3$s" aria-label="%3$s">', esc_attr( $name ), esc_attr( $row['name'] ?? '' ), esc_attr__( 'Name des Bereichs', 'wp-helfer-anmeldung' ) );
			printf( '<label>%s <input type="number" class="small-text" name="%s[helpers]" value="%d" min="1" max="999" required></label>', esc_html__( 'Plätze', 'wp-helfer-anmeldung' ), esc_attr( $name ), absint( $row['helpers'] ?? 2 ) );
			printf( '<label><input type="checkbox" name="%s[unlimited]" value="1" %s> %s</label>', esc_attr( $name ), checked( ! empty( $row['unlimited'] ), true, false ), esc_html__( 'unbegrenzt', 'wp-helfer-anmeldung' ) );
			printf( '<label>%1$s <input type="text" class="helfer-anmeldung-hex" name="%2$s[highlight]" value="%3$s" pattern="#[0-9A-Fa-f]{6}" placeholder="%4$s"></label><input type="color" value="%5$s" aria-label="%6$s">', esc_html__( 'Farbe', 'wp-helfer-anmeldung' ), esc_attr( $name ), esc_attr( $row['highlight'] ?? '' ), esc_attr__( 'keine', 'wp-helfer-anmeldung' ), esc_attr( ! empty( $row['highlight'] ) ? $row['highlight'] : '#ffffff' ), esc_attr__( 'Farbe wählen', 'wp-helfer-anmeldung' ) );
			printf( '<input type="text" class="helfer-anmeldung-full-width" name="%1$s[description]" value="%2$s" maxlength="300" placeholder="%3$s" aria-label="%3$s">', esc_attr( $name ), esc_attr( $row['description'] ?? '' ), esc_attr__( 'Beschreibung (freiwillig)', 'wp-helfer-anmeldung' ) );
		} else {
			printf( '<input type="date" name="%s[date]" value="%s" required aria-label="%s">', esc_attr( $name ), esc_attr( $row['date'] ?? '' ), esc_attr__( 'Tag', 'wp-helfer-anmeldung' ) );
			printf( '<input type="text" name="%1$s[hint]" value="%2$s" maxlength="150" placeholder="%3$s" aria-label="%4$s">', esc_attr( $name ), esc_attr( $row['hint'] ?? '' ), esc_attr__( 'etwa: ab 8 Uhr', 'wp-helfer-anmeldung' ), esc_attr__( 'Hinweis zur Uhrzeit', 'wp-helfer-anmeldung' ) );
		}
		$count   = self::used()[ $row['id'] ?? '' ] ?? 0;
		$confirm = '';
		if ( $count ) {
			/* translators: %d: Zahl der Anmeldungen */
			$confirm = sprintf( _n( 'Dafür gibt es %d Anmeldung. Sie bleibt in der Liste, belegt aber keinen Platz mehr. Trotzdem entfernen?', 'Dafür gibt es %d Anmeldungen. Sie bleiben in der Liste, belegen aber keinen Platz mehr. Trotzdem entfernen?', $count, 'wp-helfer-anmeldung' ), $count );
		}
		printf( '<button type="button" class="button-link helfer-anmeldung-remove" data-helfer-anmeldung-remove="%s">%s</button></div>', esc_attr( $confirm ), esc_html__( 'Entfernen', 'wp-helfer-anmeldung' ) );
	}

	/**
	 * Zahl der Anmeldungen je Zeitslot, Bereich und Tag, Kennung => Anzahl.
	 *
	 * @return int[]
	 */
	private static function used() {
		static $used = null;
		if ( null === $used ) {
			$used = array();
			foreach ( Helfer_Anmeldung_Registrations::counts() as $service => $count ) {
				foreach ( array_slice( explode( '|', $service ), 1 ) as $id ) {
					$used[ $id ] = ( $used[ $id ] ?? 0 ) + $count;
				}
			}
		}
		return $used;
	}
}
