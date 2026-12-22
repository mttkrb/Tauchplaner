# Installation

## Vorher prüfen

- In WordPress darf es keine Seite mit der Adresse `/planung/` geben.
- Für die Domain ist PHP 8.5 eingestellt und das SSL-Zertifikat aktiv.
- Die `.htaccess` im Hauptverzeichnis und die WordPress-Dateien bleiben unverändert.

## Einrichten

1. Im Kundenbereich des Hosters eine **neue, eigene Datenbank** anlegen. Host, Name, Benutzer und Passwort notieren.
2. `planung/app/config.beispiel.php` als `config.php` in denselben Ordner kopieren und ausfüllen. Als `setup_code` mindestens 16 zufällige Zeichen eintragen und gut aufheben. `planung/app/datenschutz.beispiel.md` als `datenschutz.md` kopieren und die Platzhalter ausfüllen. Das Vereinslogo als `planung/logo.png` ablegen, etwa 480 Pixel breit. Ohne Logo steht dort der Vereinsname.
3. Den Ordner `planung` per SFTP neben die WordPress-Dateien hochladen. Die beiden `.htaccess`-Dateien müssen mit, viele Programme blenden sie aus.
4. **Sperre prüfen, noch vor der Einrichtung:** `https://DOMAIN/planung/app/datenschutz.md` aufrufen. Es muss „Forbidden“ oder ein Fehler 403 kommen. Ist der Text lesbar, nicht weitermachen: Dann wirkt die `.htaccess` nicht.
5. `https://DOMAIN/planung/` aufrufen, Setup-Code eingeben und das Treffen-Passwort und das Trainer-Passwort festlegen. Diese Seite gibt es nur einmal.

## Google-Kalender anbinden (freiwillig)

Ohne diese Angaben läuft die App normal, nur ohne Kalender-Rückfrage.

1. Mit dem Google-Konto des Vereins https://console.cloud.google.com öffnen und ein Projekt anlegen.
2. Unter „APIs und Dienste“ die **Google Calendar API** aktivieren.
3. Unter „IAM und Verwaltung“ ein **Dienstkonto** anlegen. Rollen im Projekt braucht es nicht.
4. Auf die E-Mail-Adresse des Dienstkontos klicken, dann „Schlüssel“ (Keys), „Schlüssel hinzufügen“ (Add key), „Neuen Schlüssel erstellen“ (Create new key), Typ JSON. Die Datei lässt sich nur einmal herunterladen. In Organisationen, die seit dem 3. Mai 2024 angelegt wurden, ist das standardmäßig gesperrt. Dann muss ein Organisations-Admin die Richtlinie `iam.disableServiceAccountKeyCreation` für das Projekt aufheben.
5. Im Google-Kalender den Vereinskalender für die E-Mail-Adresse des Dienstkontos freigeben, mit dem Recht „Änderungen vornehmen und Termindetails ansehen“.
6. In den Einstellungen des Kalenders unter „Kalender integrieren“ die **Kalender-ID** kopieren.
7. In `app/config.php` eintragen: `google_kalender_id`, aus der JSON-Datei `client_email` als `google_konto` und `private_key` als `google_schluessel`.
8. Die JSON-Datei **nicht** hochladen. Sicher aufbewahren oder löschen. Wer den Schlüssel hat, kann den Kalender ändern.
9. Ein Treffen anlegen, „Ja, übernehmen“ antippen und im Kalender nachsehen. Danach ändern, absagen und löschen.

Meldet die App „Der Vereinskalender ist nicht aktuell“, steht der Grund im PHP-Fehlerlog:

| Eintrag im Log | Ursache |
|---|---|
| Keine Verbindung | Der Hoster lässt keine ausgehende Verbindung zu Google zu. |
| Anmeldung abgelehnt | Konto oder Schlüssel stimmen nicht. |
| Status 403 | Die Calendar API ist nicht aktiviert, oder das Recht „Änderungen vornehmen und Termindetails ansehen“ fehlt. |
| Status 404 | Die Kalender-ID stimmt nicht, oder der Kalender ist nicht freigegeben. |

## Danach

- Den Ordner `/planung/` in Cache- und Sicherheits-Plugins von WordPress ausnehmen.
- Den Ordner und die zweite Datenbank ins Backup aufnehmen. WordPress-Backup-Plugins sichern die zweite Datenbank meist nicht.
- Vom Handy aus ein Treffen anlegen, sich eintragen und das Treffen wieder löschen.

## Wenn etwas nicht klappt

| Anzeige | Ursache |
|---|---|
| Fehler 500 vom Server, ohne Gestaltung | Der Hoster erlaubt eine Zeile in `planung/.htaccess` nicht. Zuerst `Options -Indexes` entfernen und neu testen. |
| „Zu viele Weiterleitungen“ | Den Block „HTTPS erzwingen“ aus `planung/.htaccess` entfernen und die Weiterleitung im Kundenbereich des Hosters einschalten. |
| „Nur über HTTPS“, obwohl die Adresse mit https:// beginnt | Der Server meldet HTTPS nicht an PHP. Das muss in der Funktion `istHttps` in `app/kern.php` angepasst werden. |
| „Die App ist gerade nicht erreichbar“ | Meist falsche Zugangsdaten in `config.php`. Einzelheiten stehen im PHP-Fehlerlog. |

## Aktualisieren

Den Ordner `planung` erneut hochladen, aber `app/config.php` auf dem Server nicht überschreiben oder löschen. Vorher die Datenbank sichern. Neue Tabellen legt die App beim nächsten Aufruf selbst an.

## Trainerplanung starten

1. Wurde die App vor der Trainerplanung eingerichtet: Unten auf „Trainerbereich“ tippen, dann „Passwort festlegen“. Dafür ist der `setup_code` nötig.
2. Unter „Verwalten“, „Trainerliste“ die Trainer anlegen.
3. Unter „Trainingszeiten und Serientermine“ die Zeiten je Wochentag eintragen und daraus Termine erzeugen.
   Alternativ „Trainings aus Google-Kalender übernehmen“: Zeitraum wählen, Vorschau prüfen, übernehmen. Gefunden werden Termine mit „Training“ im Titel. Das lässt sich wiederholen, vorhandene Termine bleiben unverändert.
4. Ausfallende Termine öffnen und als geschlossen markieren, nicht löschen. Gelöschte Termine entstehen beim nächsten Erzeugen wieder.

## Passwort ändern

Zuerst abmelden. Dann „Treffen verwalten“ oder „Trainerbereich“ und dort „Passwort ändern“. Dafür ist der `setup_code` nötig. Danach müssen sich in diesem Bereich alle neu anmelden.
