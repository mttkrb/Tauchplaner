<?php
// Kopieren nach config.php und ausfüllen. config.php nie weitergeben oder einchecken.
return [
    // Erscheint im Seitentitel und, solange logo.png fehlt, im Kopf der Seite.
    'verein_name' => 'VEREINSNAME',

    'db_host'     => 'DATENBANK-HOST',
    'db_name'     => 'DATENBANK-NAME',
    'db_benutzer' => 'DATENBANK-BENUTZER',
    'db_passwort' => 'DATENBANK-PASSWORT',

    // Mindestens 16 zufällige Zeichen. Nötig für die Einrichtung und zum Ändern des Passworts.
    'setup_code'  => '',

    // Google-Kalender des Vereins, freiwillig. Leer lassen, um ihn nicht zu nutzen.
    // Konto und Schlüssel stehen in der JSON-Datei des Dienstkontos unter client_email und private_key.
    // Den Schlüssel in einer Zeile einfügen, genau wie dort, mit allen \n.
    'google_kalender_id' => '',
    'google_konto'       => '',
    'google_schluessel'  => '',
];
