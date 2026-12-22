<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');

require __DIR__ . '/app/kern.php';
require __DIR__ . '/app/schema.php';
require __DIR__ . '/app/kalender.php';
require __DIR__ . '/app/training.php';
require __DIR__ . '/app/aktionen.php';

set_exception_handler(function (Throwable $e): void {
    error_log('Planungs-App: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    meldung('Das hat nicht geklappt', 'Die App ist gerade nicht erreichbar. Versuch es bitte später noch einmal.', 500, false);
});

kopfzeilen();

if (!is_file(__DIR__ . '/app/config.php')) {
    meldung('Noch nicht eingerichtet', 'Die Datei app/config.php fehlt. Wie du sie anlegst, steht in der Installationsanleitung.', 503, false);
    exit;
}
if (!istHttps()) {
    meldung('Nur über HTTPS', 'Ruf die Seite bitte mit https:// auf.', 403, false);
    exit;
}
if (!istEingerichtet()) {
    require __DIR__ . '/app/einrichtung.php';
    einrichtung();
    exit;
}

schemaAktualisieren();
geraet(); // setzt das Cookie, bevor etwas ausgegeben wird
aufraeumen();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    aktionAusfuehren();
} else {
    seiteZeigen();
}
