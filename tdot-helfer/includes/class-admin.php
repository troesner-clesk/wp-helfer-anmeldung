<?php
/**
 * Backend: Übersicht der Anmeldungen und Einstellungen.
 *
 * @package TDOT_Helfer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menü „Helfer“. Alles, was etwas ändert, läuft über admin-post.php mit Rechteprüfung und Nonce.
 */
final class TDOT_Admin {

	const PAGE          = 'tdot-helfer';
	const SETTINGS_PAGE = 'tdot-helfer-einstellungen';

	/**
	 * Hooks registrieren.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_tdot_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_tdot_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_tdot_empty', array( __CLASS__, 'handle_empty' ) );
		add_action( 'admin_post_tdot_link', array( __CLASS__, 'handle_link' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TDOT_DIR . 'tdot-helfer.php' ), array( __CLASS__, 'plugin_link' ) );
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
		return (string) apply_filters( 'tdot_capability', 'manage_options' );
	}

	/**
	 * Rechte und Nonce prüfen, sonst abbrechen.
	 *
	 * @param string $action Name der Aktion, zugleich Name der Nonce.
	 */
	public static function guard( $action ) {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'Dafür fehlt die Berechtigung.', 'tdot-helfer' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Menü anlegen.
	 */
	public static function menu() {
		$capability = self::capability();
		add_menu_page( __( 'Helfer-Anmeldungen', 'tdot-helfer' ), __( 'Helfer', 'tdot-helfer' ), $capability, self::PAGE, array( __CLASS__, 'render_list' ), 'dashicons-groups', 30 );
		add_submenu_page( self::PAGE, __( 'Helfer-Anmeldungen', 'tdot-helfer' ), __( 'Anmeldungen', 'tdot-helfer' ), $capability, self::PAGE, array( __CLASS__, 'render_list' ) );
		add_submenu_page( self::PAGE, __( 'Helfer: Einstellungen', 'tdot-helfer' ), __( 'Einstellungen', 'tdot-helfer' ), $capability, self::SETTINGS_PAGE, array( __CLASS__, 'render_settings' ) );
	}

	/**
	 * Stile und Skript nur auf den eigenen Seiten laden.
	 */
	public static function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- entscheidet nur, ob Stile geladen werden.
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );
		if ( self::PAGE === $page || self::SETTINGS_PAGE === $page ) {
			wp_enqueue_style( 'tdot-admin', TDOT_URL . 'assets/admin.css', array(), TDOT_VERSION );
			wp_enqueue_script( 'tdot-admin', TDOT_URL . 'assets/admin.js', array(), TDOT_VERSION, true );
		}
	}

	/**
	 * Link „Einstellungen“ in der Plugin-Liste.
	 *
	 * @param array $links Vorhandene Links.
	 * @return array
	 */
	public static function plugin_link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( self::SETTINGS_PAGE ) ) . '">' . esc_html__( 'Einstellungen', 'tdot-helfer' ) . '</a>' );
		return $links;
	}

	/**
	 * Einstellungen speichern.
	 */
	public static function handle_save() {
		self::guard( 'tdot_save' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce prüft guard(), Eingaben bereinigt TDOT_Settings::sanitize().
		$raw    = isset( $_POST['tdot'] ) && is_array( $_POST['tdot'] ) ? wp_unslash( $_POST['tdot'] ) : array();
		$result = TDOT_Registrations::with_lock(
			static function () use ( $raw ) {
				if ( TDOT_Settings::fingerprint() !== TDOT_Settings::line( $raw['stand'] ?? '' ) ) {
					return new WP_Error( 'stale' );
				}
				$settings = TDOT_Settings::sanitize( $raw );
				TDOT_Settings::save( $settings );
				return TDOT_Settings::lost_rows( $raw, $settings ) ? 'dropped' : 'saved';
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
		self::guard( 'tdot_delete_' . $id );
		TDOT_Registrations::delete( $id );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce ist geprüft.
		self::back( self::PAGE, 'deleted', array( 'art' => sanitize_key( wp_unslash( $_POST['art'] ?? '' ) ) ) );
	}

	/**
	 * Alle Anmeldungen löschen.
	 */
	public static function handle_empty() {
		self::guard( 'tdot_empty' );
		TDOT_Registrations::delete_all();
		self::back( self::PAGE, 'emptied' );
	}

	/**
	 * Geheimen Excel-Link einschalten, erneuern oder abschalten.
	 */
	public static function handle_link() {
		self::guard( 'tdot_link' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce ist geprüft.
		$enable = 'an' === sanitize_key( wp_unslash( $_POST['link'] ?? '' ) );
		TDOT_Settings::set_token( $enable );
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
			'saved'    => array( 'success', __( 'Einstellungen gespeichert.', 'tdot-helfer' ) ),
			'dropped'  => array( 'warning', __( 'Einstellungen gespeichert. Unvollständige Zeilen sind weggefallen, etwa ein Zeitslot mit gleichem Beginn und Ende. Bitte prüfen.', 'tdot-helfer' ) ),
			'stale'    => array( 'error', __( 'Nicht gespeichert: Die Einstellungen wurden inzwischen an anderer Stelle geändert. Unten steht der aktuelle Stand, bitte die Änderungen dort noch einmal eintragen.', 'tdot-helfer' ) ),
			'busy'     => array( 'error', __( 'Nicht gespeichert: Gerade melden sich viele gleichzeitig an. Bitte noch einmal versuchen.', 'tdot-helfer' ) ),
			'deleted'  => array( 'success', __( 'Anmeldung gelöscht.', 'tdot-helfer' ) ),
			'emptied'  => array( 'success', __( 'Alle Anmeldungen gelöscht.', 'tdot-helfer' ) ),
			'link_on'  => array( 'success', __( 'Neuer Excel-Link erzeugt. Frühere Links gelten nicht mehr.', 'tdot-helfer' ) ),
			'link_off' => array( 'success', __( 'Excel-Link abgeschaltet.', 'tdot-helfer' ) ),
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
		printf( '<form method="post" action="%s" class="tdot-inline" data-confirm="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $confirm ) );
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
		$settings = TDOT_Settings::get();
		$rows     = TDOT_Registrations::all();
		$doubles  = TDOT_Registrations::doubles( $rows );
		$by_type  = array(
			'event'  => array(),
			'aufbau' => array(),
			'abbau'  => array(),
		);
		foreach ( $rows as $row ) {
			$by_type[ TDOT_Services::type_of_row( $row ) ][] = $row;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- wählt nur die Ansicht.
		$type = sanitize_key( wp_unslash( $_GET['art'] ?? '' ) );
		$type = isset( $by_type[ $type ] ) ? $type : 'event';
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Helfer-Anmeldungen', 'tdot-helfer' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tdot_export' ), 'tdot_export' ) ); ?>"><?php esc_html_e( 'Als Excel herunterladen', 'tdot-helfer' ); ?></a>
			<?php foreach ( $settings['pages'] as $page ) : ?>
				<a class="page-title-action" href="<?php echo esc_url( $page ); ?>" title="<?php echo esc_attr( $page ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Seite ansehen', 'tdot-helfer' ); ?></a>
			<?php endforeach; ?>
			<hr class="wp-header-end">
			<?php self::message(); ?>

			<?php if ( ! $settings['open'] ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Die Anmeldung ist geschlossen.', 'tdot-helfer' ); ?> <a href="<?php echo esc_url( self::url( self::SETTINGS_PAGE ) ); ?>"><?php esc_html_e( 'Zu den Einstellungen', 'tdot-helfer' ); ?></a></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $by_type as $key => $entries ) : ?>
					<a class="nav-tab <?php echo $key === $type ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( self::url( self::PAGE, array( 'art' => $key ) ) ); ?>"><?php echo esc_html( TDOT_Services::type_label( $key ) . ' (' . count( $entries ) . ')' ); ?></a>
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
				<h2><?php esc_html_e( 'Nach der Veranstaltung', 'tdot-helfer' ); ?></h2>
				<p><?php esc_html_e( 'Namen und Kontaktdaten nur so lange aufheben, wie sie gebraucht werden. Vor der nächsten Veranstaltung müssen die alten Anmeldungen ohnehin weg, sonst belegen sie Plätze.', 'tdot-helfer' ); ?></p>
				<?php
				self::button(
					'tdot_empty',
					'tdot_empty',
					array(),
					__( 'Alle Anmeldungen löschen', 'tdot-helfer' ),
					/* translators: %d: Zahl der Anmeldungen */
					sprintf( _n( 'Wirklich %d Anmeldung löschen? Das lässt sich nicht rückgängig machen.', 'Wirklich alle %d Anmeldungen löschen? Das lässt sich nicht rückgängig machen.', count( $rows ), 'tdot-helfer' ), count( $rows ) ),
					'button tdot-danger'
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
		$counts = TDOT_Registrations::counts();
		if ( ! $settings['areas'] || ! $settings['time_slots'] ) {
			echo '<p>' . esc_html__( 'Noch keine Bereiche oder Zeitslots eingetragen.', 'tdot-helfer' ) . '</p>';
			return;
		}
		?>
		<table class="widefat tdot-overview">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Bereich', 'tdot-helfer' ); ?></th>
				<?php foreach ( $settings['time_slots'] as $slot ) : ?>
					<th scope="col"><?php echo esc_html( TDOT_Services::slot_label( $slot['start'] . '-' . $slot['end'] ) ); ?></th>
				<?php endforeach; ?>
			</tr></thead>
			<tbody>
			<?php foreach ( $settings['areas'] as $area ) : ?>
				<tr>
					<th scope="row"<?php echo '' !== $area['highlight'] ? ' style="' . esc_attr( 'background:' . $area['highlight'] . ';color:' . TDOT_Settings::text_color( $area['highlight'] ) ) . '"' : ''; ?>><?php echo esc_html( $area['name'] ); ?></th>
					<?php
					foreach ( $settings['time_slots'] as $slot ) {
						$count = $counts[ TDOT_Services::id( 'event', $slot['id'], $area['id'] ) ] ?? 0;
						if ( $area['unlimited'] ) {
							printf( '<td>%d</td>', absint( $count ) );
						} else {
							$missing = $area['helpers'] - $count;
							printf( '<td class="%s">%d / %d</td>', esc_attr( $missing <= 0 ? 'tdot-full' : ( 1 === $missing ? 'tdot-last' : 'tdot-missing' ) ), absint( $count ), absint( $area['helpers'] ) );
						}
					}
					?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Grün: vollständig besetzt. Gelb: ein Platz frei. Rot: mehrere Plätze frei.', 'tdot-helfer' ); ?></p>
		<?php
	}

	/**
	 * Zahl der Anmeldungen je Aufbau- oder Abbautag.
	 *
	 * @param array  $days Tage aus den Einstellungen.
	 * @param string $type Art.
	 */
	private static function render_day_overview( array $days, $type ) {
		$counts = TDOT_Registrations::counts();
		if ( ! $days ) {
			echo '<p>' . esc_html__( 'Noch keine Tage eingetragen.', 'tdot-helfer' ) . '</p>';
			return;
		}
		echo '<table class="widefat tdot-overview"><tbody>';
		foreach ( $days as $day ) {
			printf(
				'<tr><th scope="row">%s</th><td>%s</td><td>%d</td></tr>',
				esc_html( TDOT_Services::day_label( $day['date'], 'l, d.m.Y' ) ),
				esc_html( $day['hint'] ),
				absint( $counts[ TDOT_Services::id( $type, $day['id'] ) ] ?? 0 )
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
		$services = TDOT_Services::all();
		if ( ! $rows ) {
			echo '<p><em>' . esc_html__( 'Noch keine Anmeldungen.', 'tdot-helfer' ) . '</em></p>';
			return;
		}
		?>
		<table class="widefat striped tdot-list">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Dienst', 'tdot-helfer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Name', 'tdot-helfer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'E-Mail', 'tdot-helfer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Telefon', 'tdot-helfer' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Angemeldet am', 'tdot-helfer' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Aktion', 'tdot-helfer' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<?php $service = $services[ $row['service'] ] ?? null; ?>
				<tr>
					<td>
						<?php echo esc_html( $service ? TDOT_Services::label( $service ) : $row['label'] ); ?>
						<?php if ( ! $service ) : ?>
							<span class="tdot-hint"><?php esc_html_e( 'steht nicht mehr in den Einstellungen', 'tdot-helfer' ); ?></span>
						<?php endif; ?>
					</td>
					<td>
						<strong><?php echo esc_html( $row['name'] ); ?></strong>
						<?php if ( isset( $doubles[ $row['id'] ] ) ) : ?>
							<span class="tdot-hint"><?php esc_html_e( 'Name steht zur selben Zeit mehrfach', 'tdot-helfer' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo '' !== $row['email'] ? '<a href="' . esc_url( 'mailto:' . $row['email'] ) . '">' . esc_html( $row['email'] ) . '</a>' : ''; ?></td>
					<td><?php echo esc_html( $row['phone'] ); ?></td>
					<td><?php echo esc_html( get_date_from_gmt( $row['created_at'], 'd.m.Y H:i' ) ); ?></td>
					<td>
						<?php
						self::button(
							'tdot_delete',
							'tdot_delete_' . $row['id'],
							array(
								'id'  => $row['id'],
								'art' => $type,
							),
							__( 'Löschen', 'tdot-helfer' ),
							/* translators: %s: Name der Person */
							sprintf( __( 'Anmeldung von %s löschen?', 'tdot-helfer' ), $row['name'] ),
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
		$settings = TDOT_Settings::get();
		$labels   = array(
			'aufbau'  => __( 'Überschrift Aufbau', 'tdot-helfer' ),
			'abbau'   => __( 'Überschrift Abbau', 'tdot-helfer' ),
			'event'   => __( 'Überschrift Veranstaltung', 'tdot-helfer' ),
			'form'    => __( 'Überschrift Formular', 'tdot-helfer' ),
			'success' => __( 'Text nach der Anmeldung', 'tdot-helfer' ),
			'closed'  => __( 'Text bei geschlossener Anmeldung', 'tdot-helfer' ),
		);
		?>
		<div class="wrap tdot-settings">
			<h1><?php esc_html_e( 'Helfer: Einstellungen', 'tdot-helfer' ); ?></h1>
			<?php self::message(); ?>
			<p><?php esc_html_e( 'Das Formular kommt über den Block „Helfer-Anmeldung“ oder den Shortcode [tdot_helfer] auf eine Seite.', 'tdot-helfer' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tdot_save">
				<input type="hidden" name="tdot[stand]" value="<?php echo esc_attr( TDOT_Settings::fingerprint() ); ?>">
				<?php wp_nonce_field( 'tdot_save' ); ?>

				<h2><?php esc_html_e( 'Veranstaltung', 'tdot-helfer' ); ?></h2>
				<p><label><input type="checkbox" name="tdot[open]" value="1" <?php checked( $settings['open'] ); ?>> <?php esc_html_e( 'Anmeldung ist geöffnet', 'tdot-helfer' ); ?></label></p>
				<p>
					<label for="tdot-event-date"><?php esc_html_e( 'Datum', 'tdot-helfer' ); ?></label>
					<input type="date" id="tdot-event-date" name="tdot[event_date]" value="<?php echo esc_attr( $settings['event_date'] ); ?>">
					<span class="description"><?php esc_html_e( 'Nach dem jeweiligen Tag sind Dienste nicht mehr wählbar. Ohne Datum bleibt die Veranstaltung wählbar, bis die Anmeldung geschlossen wird.', 'tdot-helfer' ); ?></span>
				</p>
				<p class="description"><?php esc_html_e( 'Namen, Uhrzeiten und Tage lassen sich auch später ändern, die Anmeldungen ziehen mit. Wer schon angemeldet ist, erfährt davon nicht automatisch.', 'tdot-helfer' ); ?></p>

				<h2><?php esc_html_e( 'Zeitslots', 'tdot-helfer' ); ?></h2>
				<?php self::rows( 'slot', $settings['time_slots'], __( 'Zeitslot hinzufügen', 'tdot-helfer' ) ); ?>

				<h2><?php esc_html_e( 'Bereiche', 'tdot-helfer' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Plätze gelten je Zeitslot.', 'tdot-helfer' ); ?></p>
				<?php self::rows( 'area', $settings['areas'], __( 'Bereich hinzufügen', 'tdot-helfer' ) ); ?>

				<h2><?php esc_html_e( 'Aufbau', 'tdot-helfer' ); ?></h2>
				<?php self::rows( 'aufbau', $settings['aufbau'], __( 'Aufbautag hinzufügen', 'tdot-helfer' ) ); ?>

				<h2><?php esc_html_e( 'Abbau', 'tdot-helfer' ); ?></h2>
				<?php self::rows( 'abbau', $settings['abbau'], __( 'Abbautag hinzufügen', 'tdot-helfer' ) ); ?>

				<h2><?php esc_html_e( 'Benachrichtigung', 'tdot-helfer' ); ?></h2>
				<p>
					<label for="tdot-recipients"><?php esc_html_e( 'E-Mail bei neuer Anmeldung an', 'tdot-helfer' ); ?></label><br>
					<input type="text" class="large-text" id="tdot-recipients" name="tdot[recipients]" value="<?php echo esc_attr( $settings['recipients'] ); ?>" placeholder="orga@example.org, team@example.org">
					<span class="description"><?php esc_html_e( 'Mehrere Adressen mit Komma trennen.', 'tdot-helfer' ); ?></span>
				</p>
				<?php if ( TDOT_Settings::recipients( false ) ) : ?>
					<div class="notice notice-error inline"><p>
						<?php
						/* translators: %s: Liste der ungültigen Einträge */
						echo esc_html( sprintf( __( 'Keine gültige E-Mail-Adresse, bekommt keine Nachricht: %s', 'tdot-helfer' ), implode( ', ', TDOT_Settings::recipients( false ) ) ) );
						?>
					</p></div>
				<?php endif; ?>
				<p>
					<label for="tdot-pages"><?php esc_html_e( 'Seiten mit dem Formular, eine Adresse je Zeile', 'tdot-helfer' ); ?></label><br>
					<textarea class="large-text" rows="2" id="tdot-pages" name="tdot[pages]" placeholder="https://example.org/helfen/"><?php echo esc_textarea( implode( "\n", $settings['pages'] ) ); ?></textarea>
					<span class="description"><?php esc_html_e( 'Freiwillig. Die Links stehen in den E-Mails und über der Liste der Anmeldungen.', 'tdot-helfer' ); ?></span>
				</p>

				<h2><?php esc_html_e( 'Texte und Farbe', 'tdot-helfer' ); ?></h2>
				<?php foreach ( TDOT_Settings::text_defaults() as $key => $default ) : ?>
					<p>
						<label for="tdot-text-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $labels[ $key ] ); ?></label><br>
						<input type="text" class="large-text" id="tdot-text-<?php echo esc_attr( $key ); ?>" name="tdot[texts][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings['texts'][ $key ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $default ); ?>" maxlength="300">
					</p>
				<?php endforeach; ?>
				<p>
					<label for="tdot-accent"><?php esc_html_e( 'Akzentfarbe', 'tdot-helfer' ); ?></label>
					<input type="color" id="tdot-accent" name="tdot[accent]" value="<?php echo esc_attr( $settings['accent'] ); ?>">
				</p>

				<?php submit_button( __( 'Einstellungen speichern', 'tdot-helfer' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Excel-Link ohne WordPress-Zugang', 'tdot-helfer' ); ?></h2>
			<p><?php esc_html_e( 'Für alle in der Organisation, die kein WordPress-Konto haben: ein geheimer Link, der immer die aktuelle Excel-Datei liefert. Wer ihn hat, sieht alle Namen und Kontaktdaten. Bitte nur gezielt weitergeben und nach der Veranstaltung abschalten.', 'tdot-helfer' ); ?></p>
			<?php
			if ( '' === TDOT_Settings::token() ) {
				self::button( 'tdot_link', 'tdot_link', array( 'link' => 'an' ), __( 'Link einschalten', 'tdot-helfer' ) );
			} else {
				printf( '<p><input type="text" class="large-text code" readonly value="%s" aria-label="%s"></p>', esc_attr( TDOT_Export::link() ), esc_attr__( 'Geheimer Link', 'tdot-helfer' ) );
				self::button( 'tdot_link', 'tdot_link', array( 'link' => 'an' ), __( 'Neuen Link erzeugen', 'tdot-helfer' ), __( 'Der bisherige Link gilt danach nicht mehr. Fortfahren?', 'tdot-helfer' ) );
				self::button( 'tdot_link', 'tdot_link', array( 'link' => 'aus' ), __( 'Link abschalten', 'tdot-helfer' ) );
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
		echo '<div class="tdot-rows">';
		foreach ( array_values( $rows ) as $index => $row ) {
			self::row( $kind, (string) $index, $row );
		}
		echo '</div><template>';
		self::row( $kind, '__nr__', array() );
		printf( '</template><p><button type="button" class="button" data-tdot-add>%s</button></p>', esc_html( $add ) );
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
		$name  = 'tdot[' . ( $lists[ $kind ] ?? $kind ) . '][' . $index . ']';

		echo '<div class="tdot-row">';
		printf( '<input type="hidden" name="%s[id]" value="%s">', esc_attr( $name ), esc_attr( $row['id'] ?? '' ) );
		if ( 'slot' === $kind ) {
			printf( '<input type="time" name="%s[start]" value="%s" required aria-label="%s">', esc_attr( $name ), esc_attr( $row['start'] ?? '' ), esc_attr__( 'Beginn', 'tdot-helfer' ) );
			echo '<span>' . esc_html__( 'bis', 'tdot-helfer' ) . '</span>';
			printf( '<input type="time" name="%s[end]" value="%s" required aria-label="%s" data-tdot-same="%s">', esc_attr( $name ), esc_attr( $row['end'] ?? '' ), esc_attr__( 'Ende', 'tdot-helfer' ), esc_attr__( 'Beginn und Ende sind gleich.', 'tdot-helfer' ) );
		} elseif ( 'area' === $kind ) {
			printf( '<input type="text" class="tdot-wide" name="%1$s[name]" value="%2$s" required maxlength="150" placeholder="%3$s" aria-label="%3$s">', esc_attr( $name ), esc_attr( $row['name'] ?? '' ), esc_attr__( 'Name des Bereichs', 'tdot-helfer' ) );
			printf( '<label>%s <input type="number" class="small-text" name="%s[helpers]" value="%d" min="1" max="999" required></label>', esc_html__( 'Plätze', 'tdot-helfer' ), esc_attr( $name ), absint( $row['helpers'] ?? 2 ) );
			printf( '<label><input type="checkbox" name="%s[unlimited]" value="1" %s> %s</label>', esc_attr( $name ), checked( ! empty( $row['unlimited'] ), true, false ), esc_html__( 'unbegrenzt', 'tdot-helfer' ) );
			printf( '<label>%1$s <input type="text" class="tdot-hex" name="%2$s[highlight]" value="%3$s" pattern="#[0-9A-Fa-f]{6}" placeholder="%4$s"></label><input type="color" value="%5$s" aria-label="%6$s">', esc_html__( 'Farbe', 'tdot-helfer' ), esc_attr( $name ), esc_attr( $row['highlight'] ?? '' ), esc_attr__( 'keine', 'tdot-helfer' ), esc_attr( ! empty( $row['highlight'] ) ? $row['highlight'] : '#ffffff' ), esc_attr__( 'Farbe wählen', 'tdot-helfer' ) );
			printf( '<input type="text" class="tdot-full-width" name="%1$s[description]" value="%2$s" maxlength="300" placeholder="%3$s" aria-label="%3$s">', esc_attr( $name ), esc_attr( $row['description'] ?? '' ), esc_attr__( 'Beschreibung (freiwillig)', 'tdot-helfer' ) );
		} else {
			printf( '<input type="date" name="%s[date]" value="%s" required aria-label="%s">', esc_attr( $name ), esc_attr( $row['date'] ?? '' ), esc_attr__( 'Tag', 'tdot-helfer' ) );
			printf( '<input type="text" name="%1$s[hint]" value="%2$s" maxlength="150" placeholder="%3$s" aria-label="%4$s">', esc_attr( $name ), esc_attr( $row['hint'] ?? '' ), esc_attr__( 'etwa: ab 8 Uhr', 'tdot-helfer' ), esc_attr__( 'Hinweis zur Uhrzeit', 'tdot-helfer' ) );
		}
		$count   = self::used()[ $row['id'] ?? '' ] ?? 0;
		$confirm = '';
		if ( $count ) {
			/* translators: %d: Zahl der Anmeldungen */
			$confirm = sprintf( _n( 'Dafür gibt es %d Anmeldung. Sie bleibt in der Liste, belegt aber keinen Platz mehr. Trotzdem entfernen?', 'Dafür gibt es %d Anmeldungen. Sie bleiben in der Liste, belegen aber keinen Platz mehr. Trotzdem entfernen?', $count, 'tdot-helfer' ), $count );
		}
		printf( '<button type="button" class="button-link tdot-remove" data-tdot-remove="%s">%s</button></div>', esc_attr( $confirm ), esc_html__( 'Entfernen', 'tdot-helfer' ) );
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
			foreach ( TDOT_Registrations::counts() as $service => $count ) {
				foreach ( array_slice( explode( '|', $service ), 1 ) as $id ) {
					$used[ $id ] = ( $used[ $id ] ?? 0 ) + $count;
				}
			}
		}
		return $used;
	}
}
