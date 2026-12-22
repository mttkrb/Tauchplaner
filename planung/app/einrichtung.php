<?php
declare(strict_types=1);

// Läuft nur, solange kein Treffen-Passwort gespeichert ist (siehe istEingerichtet).
// Kein CSRF-Token nötig: Ohne setup_code geht nichts, und den kennt keine fremde Seite.
function einrichtung(): void
{
    $fehler = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            setupCodePruefen();
            $passwort = neuesPasswort('passwort', 'Das Treffen-Passwort');
            $trainer = neuesPasswort('trainer_passwort', 'Das Trainer-Passwort');
            if ($passwort === $trainer) {
                throw new Eingabefehler('Nimm bitte zwei verschiedene Passwörter.');
            }
            schemaAnlegen();
            db()->beginTransaction();
            // Schlägt fehl, falls gleichzeitig jemand anders einrichtet.
            abfrage('INSERT INTO tp_einstellung (name, wert) VALUES (?, ?)', ['schluessel', bin2hex(random_bytes(32))]);
            abfrage('INSERT INTO tp_einstellung (name, wert) VALUES (?, ?)', ['aufgeraeumt', date('Y-m-d')]);
            abfrage('INSERT INTO tp_einstellung (name, wert) VALUES (?, ?)', ['schema', SCHEMA_VERSION]);
            abfrage('INSERT INTO tp_einstellung (name, wert) VALUES (?, ?)', ['trainer_hash', password_hash($trainer, PASSWORD_DEFAULT)]);
            abfrage('INSERT INTO tp_einstellung (name, wert) VALUES (?, ?)', ['treffen_hash', password_hash($passwort, PASSWORD_DEFAULT)]);
            db()->commit();
            weiter(['ok' => 'eingerichtet']);
        } catch (Eingabefehler $e) {
            sleep(1);
            $fehler = $e->getMessage();
        }
    }
    seite('einrichtung', 'Einrichtung', ['fehler' => $fehler], $fehler === '' ? 200 : 422, false);
}
