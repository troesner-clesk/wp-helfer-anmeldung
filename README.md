# WP Helfer-Anmeldung

WordPress-Plugin, mit dem sich Helfer für Feste und Veranstaltungen selbst eintragen, vom Tag der offenen Tür über Schul- und Vereinsfest bis zum Turnier. Die Organisation legt Tage, Zeitslots und Bereiche fest, das Formular zeigt freie Plätze, und im Backend steht jederzeit, wo noch jemand fehlt.

![Formular mit Aufbautagen, Bereichen, Zeitslots und Anmeldung](docs/screenshots/formular.png)

Nutzen, anpassen und weitergeben ist ausdrücklich erwünscht. Alle Bilder zeigen erfundene Daten aus der Demo.

[**Im Browser ausprobieren**](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/troesner-clesk/wp-helfer-anmeldung/main/scripts/demo/blueprint.json) (WordPress Playground, nichts zu installieren) oder [**Plugin herunterladen**](https://github.com/troesner-clesk/wp-helfer-anmeldung/releases/latest/download/wp-helfer-anmeldung.zip)

## Funktionen

- **Aufbau und Abbau:** beliebig viele Tage, jeweils mit Hinweis zur Uhrzeit („ab 8 Uhr“).
- **Veranstaltungstag:** Bereiche mal Zeitslots, je Bereich mit fester Zahl an Plätzen oder unbegrenzt, dazu Beschreibung und Farbe.
- **Mehrere Dienste auf einmal:** Das Formular sperrt, was sich zeitlich überschneidet, und zeigt die Auswahl zum Prüfen.
- **Kein Platz doppelt vergeben:** Auch wenn sich viele gleichzeitig anmelden, wird jeder Platz nur einmal belegt.
- **Übersicht im Backend:** Belegung in Grün, Gelb und Rot, darunter alle Anmeldungen mit Kontaktdaten. Steht ein Name zur selben Zeit mehrfach, weist die Liste darauf hin.
- **Excel-Export:** ein Blatt zum Ausdrucken mit allen Namen je Dienst, ein Blatt mit allen Anmeldungen zum Filtern.
- **E-Mail bei jeder Anmeldung** an beliebig viele Empfänger.
- **Passt sich dem Theme an:** Schrift und Hintergrund kommen vom Theme, Akzentfarbe und Texte aus den Einstellungen. Auf dem Handy wird aus der Tabelle eine Liste.
- **Bedienbar mit Tastatur und Screenreader.**

<p>
  <img src="docs/screenshots/formular-handy.png" width="280" alt="Formular auf dem Handy: je Bereich ein Kasten mit Zeitslots und freien Plätzen">
</p>

## Installation

1. [wp-helfer-anmeldung.zip](https://github.com/troesner-clesk/wp-helfer-anmeldung/releases/latest/download/wp-helfer-anmeldung.zip) herunterladen.
2. In WordPress unter Plugins → Plugin hinzufügen → Plugin hochladen die Datei auswählen, installieren und aktivieren.
3. Unter Helfer → Einstellungen Datum, Zeitslots, Bereiche, Aufbau und Abbau eintragen. Ein paar Beispiele stehen schon da.
4. Auf einer Seite den Block „Helfer-Anmeldung“ einfügen, ohne Block-Editor den Shortcode `[helfer_anmeldung]`.
5. Wenn alles stimmt, in den Einstellungen „Anmeldung ist geöffnet“ ankreuzen. Vorher zeigt die Seite nur, dass die Anmeldung geschlossen ist.

Für ein Update die neue Datei genauso hochladen, WordPress ersetzt dann die alte Version. Anmeldungen und Einstellungen bleiben erhalten.

Voraussetzungen: WordPress 6.3 und PHP 7.4 oder neuer. Für die Benachrichtigungen muss WordPress E-Mails verschicken können.

## Im Backend

![Übersicht der Anmeldungen mit farbiger Belegung je Bereich und Zeitslot](docs/screenshots/backend.png)

- Dienste sind nur bis zum jeweiligen Tag wählbar, danach schließt sich das Formular von selbst. Früher schließen lässt es sich mit „Anmeldung ist geöffnet“.
- Namen, Uhrzeiten und Tage lassen sich jederzeit ändern, die Anmeldungen ziehen mit. Wer schon angemeldet ist, erfährt davon nicht automatisch.
- Wird ein Bereich, Zeitslot oder Tag entfernt, bleiben die Anmeldungen erhalten. In der Liste und in der Excel-Datei sind sie gekennzeichnet.
- **Vor der nächsten Veranstaltung** die Excel-Datei sichern, unter Helfer → Anmeldungen „Alle Anmeldungen löschen“ wählen und die neuen Tage eintragen.

![Excel-Datei mit den Namen je Bereich und Zeitslot](docs/screenshots/excel.png)

## Sicherheit und Datenschutz

- Öffentlich sind nur Zahlen (freie Plätze), nie Namen. Ob jemand schon eingetragen ist, sagt das Formular nicht.
- E-Mail-Adresse und Telefonnummer sind freiwillig.
- Gegen Spam: ein unsichtbares Feld und rund 30 Versuche je Anschluss in zehn Minuten. Gespeichert wird dafür nur eine Prüfsumme der IP-Adresse, spätestens nach etwa einem Tag ist sie gelöscht.
- In der Excel-Datei ist jede Zelle Text. Ein Name wie `=HYPERLINK(…)` wird nicht als Formel ausgeführt.
- Der **Excel-Link ohne WordPress-Zugang** ist ab Werk aus. Eingeschaltet steht er nur auf der Einstellungsseite, zum gezielten Weitergeben: Wer ihn hat, sieht alle Kontaktdaten. „Neuen Link erzeugen“ macht alle bisherigen Links ungültig.
- Auskunft und Löschung zu einer E-Mail-Adresse laufen über die Werkzeuge von WordPress (Werkzeuge → Personenbezogene Daten exportieren oder löschen). Einen Textvorschlag für die Datenschutzerklärung gibt es unter Einstellungen → Datenschutz.
- Beim Löschen des Plugins werden alle Anmeldungen und Einstellungen entfernt, beim Deaktivieren nicht.
- Es werden keine Daten an Dritte übertragen und keine fremden Skripte geladen.

Sicherheitslücke gefunden? Bitte nicht als öffentliches Issue, sondern über [Security → Report a vulnerability](https://github.com/troesner-clesk/wp-helfer-anmeldung/security/advisories/new) melden.

## Anpassen

Farben und Rundung lassen sich im Theme überschreiben:

```css
.helfer-anmeldung {
	--helfer-anmeldung-line: #d0d0d0;               /* Linien */
	--helfer-anmeldung-soft: rgba(0, 0, 0, 0.05);   /* zarte Flächen */
	--helfer-anmeldung-radius: 0;                   /* Rundung der Ecken */
}
```

| Filter | Wofür | Vorgabe |
|---|---|---|
| `helfer_anmeldung_capability` | Recht für Anmeldungen und Einstellungen, etwa `edit_pages` für Redakteure | `manage_options` |
| `helfer_anmeldung_rate_limit` | Versuche je Anschluss in zehn Minuten, `0` schaltet die Begrenzung ab | `30` |
| `helfer_anmeldung_client_ip` | IP-Adresse des Besuchers, falls der Server hinter einem Proxy nur dessen Adresse sieht | `REMOTE_ADDR` |

```php
// Beispiel: Redakteure dürfen die Anmeldungen verwalten.
add_filter( 'helfer_anmeldung_capability', fn() => 'edit_pages' );
```

## Entwicklung

Kein Build-Schritt: Was in `wp-helfer-anmeldung/` liegt, läuft so in WordPress.

| Datei | Inhalt |
|---|---|
| `includes/class-services.php` | Welche Dienste es laut Einstellungen gibt, mit Kennung, Plätzen und Überschneidung |
| `includes/class-registrations.php` | Tabelle `{prefix}helfer_anmeldung`, Speichern unter Sperre, Zählen, Löschen |
| `includes/class-signup.php` | Öffentliche Schnittstelle über `admin-ajax.php` (`helfer_anmeldung_status`, `helfer_anmeldung_signup`) |
| `includes/class-export.php`, `class-xlsx.php` | Excel-Datei |
| `includes/class-admin.php`, `class-settings.php` | Backend und Einstellungen |
| `blocks/formular/` | Block, Formular (`view.js`) und Stile |

```bash
# WordPress mit aktiviertem Plugin starten und im Browser öffnen (Node.js nötig, kein Docker)
npx @wp-playground/cli@latest start --path=./wp-helfer-anmeldung

# Installationsdatei bauen: dist/wp-helfer-anmeldung.zip
bash scripts/build-zip.sh
```

Fehler und Ideen gern als [Issue](https://github.com/troesner-clesk/wp-helfer-anmeldung/issues), Änderungen als Pull Request.

## Haftung

Das Plugin wird kostenlos und ohne Gewähr bereitgestellt, so wie es ist. Die Nutzung geschieht auf eigene Verantwortung; vor dem Einsatz auf einer Live-Website bitte selbst testen und eine Sicherung anlegen. Ein Anspruch auf Support, Fehlerbehebung oder Updates besteht nicht.

Die Haftung für Schäden, die aus der Nutzung oder Anpassung des Plugins entstehen, ist ausgeschlossen. Das gilt nicht bei Vorsatz und grober Fahrlässigkeit, bei Schäden aus der Verletzung von Leben, Körper oder Gesundheit und soweit zwingende gesetzliche Vorschriften wie das Produkthaftungsgesetz eine Haftung vorsehen. Ergänzend gelten die Abschnitte 11 und 12 der Lizenz: keine Gewährleistung, keine Haftung.

## Lizenz

Von [Tobias Rösner](https://github.com/troesner-clesk), veröffentlicht unter der GPL-2.0-or-later, siehe [LICENSE](LICENSE).
