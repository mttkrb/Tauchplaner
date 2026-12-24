# Planungs-App für einen Tauchverein

Vereinsspezifisches (Name, Adressen, Bäder, Seen, Live-Adresse, Stand) steht in `CLAUDE.local.md` und nie im Repository.

Kleine Web-App für einen Tauchverein. Sie ersetzt zwei Excel-Dateien, die sich am Handy schlecht bedienen lassen:

1. **Tauchtreffen:** Verabredungen zum Tauchen am See
2. **Trainerplanung:** Besetzung der Trainingstermine

Nicht alle Mitglieder haben ein Microsoft-Konto. Die Kommunikation läuft über E-Mail und eine WhatsApp-Community. Genutzt wird die App vor allem am Handy.

## Stand

Beide Bereiche und der Google-Kalender sind gebaut, der Probelauf steht aus. Änderungen am Datenbankschema brauchen eine Migration: `schemaAktualisieren` in `schema.php` läuft beim ersten Aufruf nach dem Hochladen, wenn `SCHEMA_VERSION` höher ist. `CREATE TABLE IF NOT EXISTS` ändert keine bestehenden Tabellen. Reihenfolge:

1. Tauchtreffen bauen und testen
2. Installation unter `/planung/`
3. Probelauf mit drei oder vier Leuten, Excel bleibt so lange verbindlich
4. Link in die WhatsApp-Community
5. Trainerplanung ergänzen, ebenfalls mit Probelauf

## Zielumgebung

- Einfaches Webhosting (Apache) mit PHP 8.5 und MariaDB 11.8
- Unterordner der Hauptdomain: `/planung/`, **keine Subdomain**. Im Hauptverzeichnis daneben läuft WordPress.
- Eigene Datenbank, getrennt von WordPress
- WordPress-Dateien, die WordPress-Datenbank und die `.htaccess` im Hauptverzeichnis nicht anfassen
- Installation durch Hochladen: kein Build-Schritt, kein Composer, kein Node, keine Cronjobs voraussetzen

## Technische Vorgaben

- PHP ohne Framework, serverseitig gerendert, PDO mit Prepared Statements
- Wenig JavaScript, keine externen Bibliotheken, Schriften oder CDNs. Eintragen muss auch ohne JavaScript gehen.
- Keine absoluten Pfade: Der Ordnername muss änderbar bleiben
- Tabellen mit Präfix `tp_`, `utf8mb4`, Fremdschlüssel mit InnoDB
- Zeitzone `Europe/Berlin`, Datum im Format „Mittwoch, 30. Dezember 2026“
- Keine in PHP 8.5 veralteten Funktionen, zum Beispiel keine `PDO::MYSQL_ATTR_*`-Konstanten
- Oberfläche und Meldungen auf Deutsch, per Du, kurz

Aufbau:

```
planung/
  index.php            einziger Einstiegspunkt
  stil.css  app.js
  logo.png             nie einchecken, ohne Logo erscheint der Vereinsname
  .htaccess            HTTPS erzwingen, kein Verzeichnislisting
  app/                 per .htaccess komplett gesperrt
    config.beispiel.php
    config.php         nie einchecken
    kern.php  aktionen.php  kalender.php  training.php  schema.php  einrichtung.php
    datenschutz.beispiel.md
    datenschutz.md     Text des Datenschutzhinweises, nie einchecken
    views/
test/                  nicht hochladen
INSTALLATION.md
```

`config.php` enthält den Datenbankzugang und einen `setup_code`. Sie gehört in `.gitignore`.

## Zugang und Rechte

Es gibt keine Benutzerkonten und keine persönlichen Links.

| Bereich | Ansehen | Eintragen | Anlegen, ändern, absagen, löschen |
|---|---|---|---|
| Tauchtreffen | alle | alle, nur mit Namen | Treffen-Passwort |
| Trainerplanung | Trainer-Passwort | Trainer-Passwort | Trainer-Passwort |

- Zwei getrennte, bewusst einfache Passwörter. Sie werden bei der Einrichtung festgelegt und nur als Hash gespeichert.
- Neue Seiten und Aktionen der Trainerplanung immer in `SEITEN_TRAINER` und `AKTIONEN_TRAINER` eintragen, daran hängt die Zugriffsprüfung.
- Passwörter ändern geht nur mit dem `setup_code` aus `config.php`.
- Das Gerät merkt sich Name und Anmeldung per signiertem Cookie. Der Schlüssel dafür wird bei der Einrichtung zufällig erzeugt und in der Datenbank gespeichert.
- Wird ein Passwort geändert, verfallen die Anmeldungen damit. Der gemerkte Name bleibt.
- Die Einrichtungsseite funktioniert nur einmal, nur über HTTPS und nur mit `setup_code`.

### Namen

Taucher und Trainer sind vollständig getrennt: eigene Tabellen, eigene Cookies, keine Verknüpfung, kein Abgleich.

- **Taucher:** Der Name ist Freitext und steht direkt an der Antwort. Es gibt keine Taucherliste. Steht der Name bei diesem Treffen schon, fragt die App: „Bist du das?“ Bei Ja wird die Antwort geändert, bei Nein soll der Nachname ergänzt werden.
- **Trainer:** Zentrale Liste im Trainerbereich zum Anlegen, Umbenennen, Deaktivieren und Löschen. Überall sonst wird ein Trainer nur ausgewählt, nie frei eingetippt. Umbenennen wirkt überall. Deaktivierte sind nicht mehr wählbar, bleiben aber an alten Terminen stehen. Löschen entfernt auch Einträge und Urlaube, vorher nachfragen.

## Bereich 1: Tauchtreffen

Felder: Datum, Zeit, See, Treffpunkt, Tauchgangsart (Freitext, bisher z. B. „DTG“), Notizen, bis zu zwei Ansprechpartner, Link zum Tauchticket.

- Startseite: kommende Treffen als Karten, das nächste oben.
- Abgelaufene Treffen wandern automatisch ins Archiv: 3 Stunden nach der Startzeit, als Konstante im Code. Ermittelt beim Abfragen, kein Cronjob.
- Antworten: „Dabei“, „Vielleicht“, „Nicht dabei“, dazu ein kurzer Kommentar. Die Antwort lässt sich ändern und zurückziehen.
- Wer mit dem Treffen-Passwort angemeldet ist, kann unter „Verwalten“ einzelne Teilnehmer entfernen, auch bei vergangenen und abgesagten Treffen.
- Anzeige, wer kommt und wie viele es sind
- Hinweis bei nur einer Zusage. Vereinsregel: nie alleine.
- Treffpunkt öffnet die Karten-App, Links in Notizen sind anklickbar
- Vorlagen für Seen füllen Treffpunkt, Ticketlink und Hinweise vor
- Fertiger WhatsApp-Text mit Link zum Treffen
- Absagen ist etwas anderes als Löschen: Abgesagte Treffen bleiben sichtbar
- Wünschenswert: Kalenderdatei (.ics), Treffen als Kopie neu anlegen
- Google-Kalender des Vereins: Nach dem Anlegen fragt die App, ob das Treffen übernommen werden soll. Änderungen, Absagen und Löschungen kommen danach automatisch mit. Anmeldung per Dienstkonto, Zugang in `config.php`, ohne Angaben ist die Funktion aus.
  - Übertragen werden nur See, Zeit, Treffpunkt, Tauchgangsart und Link, nie Namen, Kontakte oder Notizen
  - Ist Google nicht erreichbar, bleibt das Treffen in der App gespeichert und lässt sich später übertragen

## Bereich 2: Trainerplanung

Felder: Datum, Bad, Uhrzeit von/bis, Notiz, geschlossen ja/nein.

- Drei Aufgaben je Termin: **Apnoe**, **Gerät**, **Ki/Ju**. Jeweils mehrere Personen möglich. Offene Aufgaben fallen auf.
- „Ich übernehme“ antippen oder einen anderen Trainer aus der Liste eintragen, Einträge wieder entfernen. Den eigenen Eintrag auch direkt in der Übersicht mit „Austragen“.
- Ist eine Aufgabe schon besetzt, stehen dort statt „Ich übernehme“ zwei Knöpfe: „Ablösen“ ersetzt nach Rückfrage eine Person, „Dazu“ trägt zusätzlich ein
- Terminübersicht umschaltbar zwischen Karten und Liste. Die Liste zeigt je Termin eine Zeile mit den drei Aufgaben und ihren Knöpfen nebeneinander, nur ab 60rem Breite. Schmaler bleiben es Karten. Die Wahl merkt sich das Gerät per Cookie.
- Die Terminübersicht aktualisiert sich alle 30 Sekunden selbst, solange sie sichtbar ist (`app.js`, holt dieselbe Seite und tauscht nur die Termine)
- Urlaub als Zeitraum statt einzelner Kreuze, sichtbar an den betroffenen Terminen. Keinen Grund abfragen.
- Trainingszeiten sind Daten, kein Code: Wochentag, Bad, Uhrzeit von/bis, gültig von/bis, im Trainerbereich pflegbar. Mehrere Zeiträume je Wochentag sind möglich.
- Serientermine: Aus den Trainingszeiten entstehen für einen gewählten Zeitraum die einzelnen Termine. Vorhandene Termine werden nicht doppelt angelegt. Spätere Änderungen an den Trainingszeiten gelten nur für neu erzeugte Termine, einzelne Termine bleiben von Hand änderbar. Überschneidet sich ein neuer Termin im selben Bad mit einem vorhandenen, bleibt der vorhandene.
- Übernahme aus dem Google-Kalender des Vereins (nur lesend): alle Termine mit „training“ im Titel, mit Vorschau und Auswahl, ab 2027. „Training X“ ergibt das Bad X, andere Titel wie „Samstagstraining“ bekommen das Bad vom selben Ort und den Titel als Notiz. Folgen Trainings im selben Bad direkt aufeinander, werden sie ein Termin. Kein laufender Abgleich.
- Wünschenswert: CSV-Export

Die Farben je Wochentag und für „geschlossen“ sind im Trainerbereich einstellbar (`<input type="color">`), als Hintergrund. Die Schriftfarbe, dunkel oder hell, wählt die App nach Kontrast. Geschlossen hat immer Vorrang.

Wegen der Content-Security-Policy keine Inline-Styles: Die Farben liefert `index.php` als eigenes Stylesheet aus. Nur Werte im Format `#RRGGBB` annehmen, auf dem Server geprüft.

Startwerte aus der bisherigen Excel-Datei, übrige Wochentage neutral grau:

| Bedeutung | Farbe |
|---|---|
| Montag | Grün `#92D050` |
| Mittwoch | Blau `#00B0F0` |
| Samstag | Gelb `#FFFF00` |
| geschlossen | Rot `#FF0000` |

Farbe nie als einziges Merkmal verwenden, Wochentag und „geschlossen“ immer auch als Text zeigen.

## Sicherheit und Datenschutz

- Jede Berechtigung auf dem Server prüfen, nicht nur Knöpfe ausblenden
- CSRF-Schutz für alle Formulare per Token, Änderungen nur per POST. Den `Origin`-Header nicht prüfen, er ist wegen `no-referrer` oft `null`.
- Ausgaben escapen, strenge Content-Security-Policy ohne Inline-Skripte und Inline-Styles
- Passwortversuche begrenzen, auch das Eintragen bei Treffen
- Cookies: `HttpOnly`, `Secure`, `SameSite=Lax`, Pfad nur der App-Ordner, zur Laufzeit ermittelt
- `noindex` und `Referrer-Policy: no-referrer`
- Fehler nur ins Log, nie Datenbankdetails anzeigen
- Teilnehmernamen und Antworten sind bei den Tauchtreffen immer sichtbar (Entscheidung des Nutzers). Kommentare und Ansprechpartner erst zeigen, wenn der eigene Name eingegeben wurde. Das ist kein echter Schutz.
- Datenschutzhinweis als eigene Seite, von jeder Seite verlinkt und ohne Namenseingabe lesbar. Text: `planung/app/datenschutz.md`. Ändern sich gespeicherte Daten oder Fristen, den Text mit anpassen.
- Löschfristen, beim Seitenaufruf höchstens einmal täglich ausgeführt, weil es keine Cronjobs gibt:
  - Tauchtreffen samt Antworten: 12 Monate nach dem Treffen
  - Trainingstermine samt Besetzung: 12 Monate nach dem Termin
  - Urlaube: 3 Monate nach dem Ende
  - Versuchsbegrenzung: 24 Stunden, IP-Adresse nur als HMAC mit dem geheimen Schlüssel
- Das Repository ist öffentlich, auch die gesamte Historie.
- Keine echten Mitgliedernamen, Kontaktdaten oder Passwörter in Code, Testdaten oder Repository. Vereinsspezifisches gehört in `config.php`, `datenschutz.md`, `logo.png` oder `CLAUDE.local.md`, alle in `.gitignore`. Im Repository liegen nur die Vorlagen `*.beispiel.*`.

## Testen

`test/test.sh` startet Apache, PHP 8.5 und MariaDB 11.8 in Docker und prüft die App in einem Unterordner. Mit `test/test.sh behalten` läuft sie danach unter http://localhost:8480/anderer-ordner/ weiter.

- Vor der Übergabe gegen eine echte MariaDB testen, möglichst 11.8 mit PHP 8.5. Weichen die Versionen ab, das ausdrücklich sagen.
- App in einem Unterordner testen, nicht im Hauptverzeichnis
- Mindestens prüfen: Einrichtung, Eintragen ohne Passwort, Ändern ohne Passwort wird abgelehnt, Trainerbereich ohne Passwort ist nicht lesbar, `app/config.php` ist nicht abrufbar, Umlaute, Archivgrenze kurz vor und nach Ablauf, auch über Mitternacht, Löschfristen
- Ansicht bei 360 px Breite prüfen, Tippflächen mindestens 44 px hoch

PHPs eingebauter Webserver beachtet keine `.htaccess`. Die Sperre von `app/` daher mit Apache oder nach dem Hochladen prüfen.

## Hinweise für die Installationsanleitung

- In WordPress darf es keine Seite mit der Adresse `/planung/` geben
- Den Ordner in Cache- und Sicherheits-Plugins ausnehmen
- Ordner und zweite Datenbank ins Backup aufnehmen. WordPress-Backup-Plugins sichern die zweite Datenbank meist nicht. Wie lange der Hoster Sicherungen aufbewahrt, steht im Datenschutzhinweis: Werden eigene Backups länger aufbewahrt, dort anpassen.

## Offene Punkte

Beim Nutzer nachfragen, nicht raten:

1. **Datenschutzhinweis:** Text und Löschfristen in `planung/app/datenschutz.md` vom Vorstand freigeben lassen (vor dem Probelauf)

2. **Annahmen, noch nicht ausdrücklich bestätigt:**
   - Jeder kann auch unter fremdem Namen zu- oder absagen, wie bisher in Excel
   - Neue Tauchtreffen anlegen braucht das Treffen-Passwort
   - Alle Trainer mit Passwort dürfen auch Termine, Trainerliste, Trainingszeiten und Farben ändern
   - Der Ordner heißt `planung`
