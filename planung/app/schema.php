<?php
declare(strict_types=1);

const SCHEMA_VERSION = '2';

/** Bringt eine bestehende Datenbank beim ersten Aufruf nach dem Hochladen auf den neuen Stand. */
function schemaAktualisieren(): void
{
    if (einstellung('schema') !== SCHEMA_VERSION) {
        schemaAnlegen();
        einstellungSetzen('schema', SCHEMA_VERSION);
    }
}

// Legt nur Fehlendes an und darf deshalb beliebig oft laufen.
// german2_ci: Groß/klein egal, „Jürgen“ und „Juergen“ gelten als derselbe Name.
function schemaAnlegen(): void
{
    $ende = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_german2_ci';

    db()->exec('CREATE TABLE IF NOT EXISTS tp_einstellung (
        name VARCHAR(50) NOT NULL PRIMARY KEY,
        wert VARCHAR(255) NOT NULL
    )' . $ende);

    db()->exec('CREATE TABLE IF NOT EXISTS tp_treffen (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        beginn DATETIME NOT NULL,
        see VARCHAR(100) NOT NULL,
        treffpunkt VARCHAR(200) NOT NULL,
        art VARCHAR(50) NOT NULL,
        notizen TEXT NOT NULL,
        kontakt1 VARCHAR(100) NOT NULL,
        kontakt2 VARCHAR(100) NOT NULL,
        ticketlink VARCHAR(500) NOT NULL,
        abgesagt TINYINT(1) NOT NULL DEFAULT 0,
        kalender TINYINT(1) NOT NULL DEFAULT 0,
        KEY beginn (beginn)
    )' . $ende);

    db()->exec("CREATE TABLE IF NOT EXISTS tp_antwort (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        treffen_id INT UNSIGNED NOT NULL,
        name VARCHAR(50) NOT NULL,
        antwort ENUM('ja','vielleicht','nein') NOT NULL,
        kommentar VARCHAR(200) NOT NULL,
        geraet CHAR(64) NOT NULL,
        UNIQUE KEY treffen_name (treffen_id, name),
        CONSTRAINT tp_antwort_treffen FOREIGN KEY (treffen_id) REFERENCES tp_treffen (id) ON DELETE CASCADE
    )" . $ende);

    db()->exec('CREATE TABLE IF NOT EXISTS tp_vorlage (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        see VARCHAR(100) NOT NULL,
        treffpunkt VARCHAR(200) NOT NULL,
        ticketlink VARCHAR(500) NOT NULL,
        notizen TEXT NOT NULL
    )' . $ende);

    db()->exec('CREATE TABLE IF NOT EXISTS tp_versuch (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        art VARCHAR(20) NOT NULL,
        ip CHAR(64) NOT NULL,
        zeit DATETIME NOT NULL,
        KEY suche (art, ip, zeit)
    )' . $ende);

    // Ab Version 2: Trainerplanung. Bewusst ohne Verbindung zu den Tauchtreffen.
    db()->exec('CREATE TABLE IF NOT EXISTS tp_trainer (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        aktiv TINYINT(1) NOT NULL DEFAULT 1,
        UNIQUE KEY name (name)
    )' . $ende);

    db()->exec('CREATE TABLE IF NOT EXISTS tp_trainingszeit (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        wochentag TINYINT NOT NULL,
        bad VARCHAR(100) NOT NULL,
        von TIME NOT NULL,
        bis TIME NOT NULL,
        gueltig_von DATE NOT NULL,
        gueltig_bis DATE NULL
    )' . $ende);

    db()->exec('CREATE TABLE IF NOT EXISTS tp_termin (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        datum DATE NOT NULL,
        bad VARCHAR(100) NOT NULL,
        von TIME NOT NULL,
        bis TIME NOT NULL,
        notiz VARCHAR(500) NOT NULL,
        geschlossen TINYINT(1) NOT NULL DEFAULT 0,
        UNIQUE KEY termin (datum, bad, von)
    )' . $ende);

    db()->exec("CREATE TABLE IF NOT EXISTS tp_besetzung (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        termin_id INT UNSIGNED NOT NULL,
        trainer_id INT UNSIGNED NOT NULL,
        aufgabe ENUM('apnoe','geraet','kiju') NOT NULL,
        UNIQUE KEY einmal (termin_id, aufgabe, trainer_id),
        CONSTRAINT tp_besetzung_termin FOREIGN KEY (termin_id) REFERENCES tp_termin (id) ON DELETE CASCADE,
        CONSTRAINT tp_besetzung_trainer FOREIGN KEY (trainer_id) REFERENCES tp_trainer (id) ON DELETE CASCADE
    )" . $ende);

    db()->exec('CREATE TABLE IF NOT EXISTS tp_urlaub (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        trainer_id INT UNSIGNED NOT NULL,
        von DATE NOT NULL,
        bis DATE NOT NULL,
        CONSTRAINT tp_urlaub_trainer FOREIGN KEY (trainer_id) REFERENCES tp_trainer (id) ON DELETE CASCADE
    )' . $ende);
}
