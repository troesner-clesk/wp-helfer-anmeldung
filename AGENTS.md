# Arbeitsregeln WP Helfer-Anmeldung

WordPress-Plugin, Einstieg und Aufbau in [README.md](README.md). Das Repository ist öffentlich: keine Kundendaten, Zugangsdaten, echten Namen oder Werkzeughinweise einchecken. Bilder nur mit den erfundenen Daten aus `scripts/demo/seed.php`.

## Fallen

- Die Version steht an drei Stellen und muss übereinstimmen: Plugin-Header und `HELFER_ANMELDUNG_VERSION` in `wp-helfer-anmeldung/wp-helfer-anmeldung.php` sowie `version` in `blocks/formular/block.json`. `scripts/build-zip.sh` bricht bei Abweichung ab.
- Das Formular schickt nur Kennungen von Diensten (`offer`), geprüft wird ausschließlich gegen `Helfer_Anmeldung_Services::all()`. Neue Arten von Diensten dort ergänzen, nicht im Formular. Die Prüfsumme am Ende von `offer` muss alles enthalten, was den Dienst für die Person ausmacht (Tag, Uhrzeit, Bereich, Hinweis): Sonst meldet eine länger offene Seite für etwas anderes an als angezeigt.
- Anmeldungen hängen an der Kennung (`id`) von Zeitslot, Bereich und Tag, nie an Namen oder Uhrzeiten. Deshalb ziehen sie bei Änderungen mit. Eine Kennung nie wiederverwenden, sonst erbt ein neuer Bereich die Anmeldungen eines entfernten.
- Prüfen und Speichern gehören zusammen unter die Sperre in `Helfer_Anmeldung_Registrations::with_lock()`, sonst sind Plätze bei gleichzeitigen Anmeldungen doppelt vergeben. Das gilt auch für die Einstellungen.
- Das Formular darf nicht verraten, ob ein Name schon eingetragen ist: Gleiche Namen werden gespeichert wie jede andere Anmeldung, Hinweise auf Doppelbuchungen gehen nur an die Organisation. Wiederholungen nach einem Verbindungsabbruch erkennt der Server an der zufälligen Kennung `attempt`.
- In der Benachrichtigung darf nichts Geheimes stehen, vor allem nicht der Excel-Link: „Antworten“ geht an die angemeldete Person und zitiert die ganze Mail.
- Gespeichert wird reiner Text, maskiert wird erst bei der Ausgabe. Im Attribut `data-helfer-anmeldung` muss `JSON_HEX_AMP` bleiben, weil `esc_attr()` ein vorhandenes `&quot;` nicht noch einmal maskiert.
- Die Nonce kommt mit der Belegung (`helfer_anmeldung_status`), nicht im HTML der Seite. So funktioniert das Formular auch auf Seiten aus einem Cache.
- `view.js` baut alles mit Textknoten auf. Kein `innerHTML`.
- Neue Zeilen auf der Einstellungsseite brauchen eine eigene Nummer im Feldnamen (`helfer_anmeldung[areas][NR][…]`). Mit `[]` verrutschen Werte, sobald ein Feld nicht mitgeschickt wird.
- Zustände der Knöpfe nur über die Variablen `--helfer-anmeldung-button…` ändern: Manche Themes färben jeden Knopf ein, deshalb stehen Hintergrund und Schriftfarbe dort mit `!important`.
- Tabelle ändern heißt `Helfer_Anmeldung_Registrations::DB_VERSION` erhöhen. Ein Update per ZIP löst keinen Aktivierungs-Hook aus.

## Prüfen

- `bash scripts/build-zip.sh` prüft Versionen und PHP-Syntax.
- PHPCS mit dem Standard `WordPress` ohne `WordPress.Files.FileName`, dazu `PHPCompatibilityWP` ab PHP 7.4.
- In einem Test-WordPress: anmelden, voller Platz, Überschneidung (auch nach Mitternacht), gleichzeitige Anmeldungen, geschlossene Anmeldung, Einstellungen speichern (auch mit unbegrenztem Bereich in der Mitte und aus zwei Fenstern), Namen, Uhrzeiten und Tage bei vorhandenen Anmeldungen ändern und entfernen, Excel-Datei, geheimer Link aus und neu erzeugt, Plugin löschen.
