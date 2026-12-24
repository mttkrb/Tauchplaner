# Tauchplaner

Kleine Web-App für Tauchvereine, gemacht für die Bedienung am Handy. Sie ersetzt Excel-Listen für zwei Aufgaben:

- **Tauchtreffen:** Verabredungen am See mit Zu- und Absagen, Vorlagen für Seen, Archiv, WhatsApp-Text und Kalenderdatei. Auf Wunsch landen die Treffen im Google-Kalender des Vereins.
- **Trainerplanung:** Trainingstermine mit den Aufgaben Apnoe, Gerät und Ki/Ju, dazu Urlaube, Serientermine, Farben je Wochentag, CSV-Export und Übernahme von Trainings aus dem Google-Kalender.

Benutzerkonten gibt es nicht. Zum Eintragen bei einem Treffen genügt der Name. Verwalten lässt sich mit zwei einfachen Passwörtern, je eins für Treffen und Trainerbereich.

## Voraussetzungen

- Webhosting mit Apache, PHP 8.5 und MariaDB (getestet mit 11.8)
- HTTPS

PHP ohne Framework, kein Build-Schritt, kein Composer, keine Cronjobs, keine externen Schriften oder Skripte. Die App läuft in einem Unterordner, zum Beispiel neben WordPress.

## Installation

Kurz gefasst:

1. Eine eigene Datenbank anlegen.
2. `planung/app/config.beispiel.php` als `config.php` kopieren und ausfüllen.
3. `planung/app/datenschutz.beispiel.md` als `datenschutz.md` kopieren, die Platzhalter ausfüllen und den Text prüfen.
4. Den Ordner `planung` hochladen, im Browser öffnen und die Passwörter festlegen.

Alle Schritte, die Anbindung des Google-Kalenders und Hilfe bei Fehlern stehen in [INSTALLATION.md](INSTALLATION.md).

## Eigene Angaben

Diese Dateien gehören nicht ins Repository und stehen in `.gitignore`. Git sichert sie also nicht.

| Datei | Inhalt |
|---|---|
| `planung/app/config.php` | Zugangsdaten und Vereinsname |
| `planung/app/datenschutz.md` | Datenschutzhinweis des Vereins |
| `planung/logo.png` | Logo, ohne die Datei erscheint der Vereinsname |
| `CLAUDE.local.md` | private Projektnotizen |

## Testen

Nötig sind Docker und Python 3.

```bash
test/test.sh
```

Das Skript startet Apache, PHP und MariaDB in Docker und prüft die App in einem Unterordner. Mit `test/test.sh behalten` läuft sie danach unter http://localhost:8480/anderer-ordner/ weiter.

Auf GitHub laufen die Tests bei jedem Pull Request und jedem Push auf `main`. Semgrep und CodeQL suchen zusätzlich nach Sicherheitslücken, auch einmal pro Woche. Lücken in PHP, MariaDB oder Apache auf dem Server erkennen sie nicht.

## Aufbau

| Pfad | Inhalt |
|---|---|
| `planung/` | die App, nur dieser Ordner wird hochgeladen |
| `planung/app/` | Programmcode, Vorlagen und Konfiguration, für Browser gesperrt |
| `test/` | Tests |
| `CLAUDE.md` | Anforderungen und technische Vorgaben |

## Lizenz

[PolyForm Noncommercial 1.0.0](LICENSE.md): Für nichtkommerzielle Zwecke darf die App frei genutzt, geändert und weitergegeben werden. Bei der Weitergabe müssen die Lizenz und die Zeile „Required Notice“ mit dem Namen mttkrb erhalten bleiben.

Zusätzlich erlaubt der Rechteinhaber (mttkrb) allen Vereinen ohne Gewinnerzielungsabsicht, insbesondere Sport- und Tauchvereinen, die App nach denselben Bedingungen für ihren Vereinsbetrieb zu nutzen, zu ändern und weiterzugeben. Das gilt auch, wenn sie Beiträge oder Kursgebühren erheben.
