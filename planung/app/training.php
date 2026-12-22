<?php
declare(strict_types=1);

// Bereich Trainerplanung. Alle Seiten und Aktionen hier brauchen das Trainer-Passwort,
// geprüft wird zentral in seiteZeigen() und aktionAusfuehren().

const AUFGABEN = ['apnoe' => 'Apnoe', 'geraet' => 'Gerät', 'kiju' => 'Ki/Ju'];
const WOCHENTAGE = [1 => 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];
const FARBEN_START = [
    'farbe_1' => '#92D050', 'farbe_2' => '#D9D9D9', 'farbe_3' => '#00B0F0', 'farbe_4' => '#D9D9D9',
    'farbe_5' => '#D9D9D9', 'farbe_6' => '#FFFF00', 'farbe_7' => '#D9D9D9', 'farbe_zu' => '#FF0000',
];
const TERMINE_JE_SEITE = 20;

const SEITEN_TRAINER = ['training', 'training_archiv', 'verwalten', 'termin', 'termin_neu', 'termin_aendern', 'urlaub',
    'trainer', 'trainer_aendern', 'zeiten', 'zeit', 'farben', 'farbstil', 'csv', 'kalenderimport'];
const AKTIONEN_TRAINER = ['ich', 'ansicht', 'besetzen', 'abloesen', 'freigeben', 'termin', 'termin_loeschen', 'urlaub', 'urlaub_loeschen',
    'trainer', 'trainer_loeschen', 'zeit', 'zeit_loeschen', 'serie', 'farben', 'kalenderimport'];

// ---------- Seiten ----------

function trainingSeiteZeigen(string $s, int $id): void
{
    switch ($s) {
        case 'training':
        case 'training_archiv':
            terminListe($s === 'training_archiv');
            break;
        case 'verwalten':
            seite('trainer_verwalten', 'Verwalten');
            break;
        case 'termin':
            terminSeite($id);
            break;
        case 'termin_neu':
            terminFormular(['id' => 0]);
            break;
        case 'termin_aendern':
            terminFormular(terminHolen($id));
            break;
        case 'urlaub':
            urlaubSeite();
            break;
        case 'trainer':
            trainerSeite();
            break;
        case 'trainer_aendern':
            seite('trainer_person', 'Trainer ändern', ['w' => trainerHolen($id), 'fehler' => '']);
            break;
        case 'zeiten':
            zeitenSeite();
            break;
        case 'zeit':
            zeitFormular($id ? zeitHolen($id) : ['id' => 0]);
            break;
        case 'farben':
            seite('trainer_farben', 'Farben', ['farben' => farben(), 'fehler' => '']);
            break;
        case 'farbstil':
            header('Content-Type: text/css; charset=UTF-8');
            echo farbStil();
            break;
        case 'kalenderimport':
            kalenderimportSeite();
            break;
        case 'csv':
            csvAusgeben();
            break;
    }
}

function terminListe(bool $archiv): void
{
    $nr = max(1, min(1000, zahl($_GET, 'seite')));
    $vorbei = '(datum < ? OR (datum = ? AND bis <= ?))';
    $termine = termineLaden(
        ($archiv ? $vorbei : "NOT $vorbei"),
        [date('Y-m-d'), date('Y-m-d'), date('H:i:s')],
        $archiv ? 'datum DESC, von DESC, id' : 'datum, von, id',
        TERMINE_JE_SEITE + 1,
        ($nr - 1) * TERMINE_JE_SEITE
    );
    seite('trainer_termine', $archiv ? 'Vergangene Termine' : 'Trainingstermine', [
        'archiv' => $archiv,
        'mehr' => count($termine) > TERMINE_JE_SEITE,
        'termine' => array_slice($termine, 0, TERMINE_JE_SEITE),
        'nr' => $nr,
        'liste' => cookieLesen('ansicht') === 'liste',
        'ich' => meinTrainer(),
        'trainer' => trainerListe(true),
    ]);
}

function terminSeite(int $id): void
{
    $t = termineLaden('id = ?', [$id])[0] ?? nichtGefunden();
    seite('trainer_termin', datumLang($t['datum']), ['t' => $t, 'ich' => meinTrainer(), 'trainer' => trainerListe(true)]);
}

function terminFormular(array $werte, string $fehler = ''): void
{
    seite('trainer_termin_formular', $werte['id'] ? 'Termin ändern' : 'Neuer Termin', [
        'w' => $werte + ['datum' => '', 'bad' => '', 'von' => '', 'bis' => '', 'notiz' => '', 'geschlossen' => 0],
        'baeder' => baeder(),
        'fehler' => $fehler,
    ], $fehler === '' ? 200 : 422);
}

function urlaubSeite(string $fehler = '', array $werte = []): void
{
    seite('trainer_urlaub', 'Urlaub', [
        'urlaube' => abfrage('SELECT u.id, u.von, u.bis, t.name FROM tp_urlaub u JOIN tp_trainer t ON t.id = u.trainer_id
            WHERE u.bis >= ? ORDER BY u.von, t.name', [date('Y-m-d')])->fetchAll(),
        'trainer' => trainerListe(true),
        'w' => $werte + ['trainer_id' => meinTrainer()['id'] ?? 0, 'von' => '', 'bis' => ''],
        'fehler' => $fehler,
    ], $fehler === '' ? 200 : 422);
}

function trainerSeite(string $fehler = '', string $name = ''): void
{
    seite('trainer_liste', 'Trainerliste', ['trainer' => trainerListe(false), 'fehler' => $fehler, 'name' => $name], $fehler === '' ? 200 : 422);
}

function zeitenSeite(string $fehler = '', array $werte = []): void
{
    seite('trainer_zeiten', 'Trainingszeiten', [
        'zeiten' => abfrage('SELECT * FROM tp_trainingszeit ORDER BY wochentag, gueltig_von, von')->fetchAll(),
        'w' => $werte + ['von' => '', 'bis' => ''],
        'fehler' => $fehler,
    ], $fehler === '' ? 200 : 422);
}

function zeitFormular(array $werte, string $fehler = ''): void
{
    seite('trainer_zeit', $werte['id'] ? 'Trainingszeit ändern' : 'Neue Trainingszeit', [
        'w' => $werte + ['wochentag' => 1, 'bad' => '', 'von' => '', 'bis' => '', 'gueltig_von' => '', 'gueltig_bis' => ''],
        'baeder' => baeder(),
        'fehler' => $fehler,
    ], $fehler === '' ? 200 : 422);
}

function kalenderimportSeite(): void
{
    kalenderAktiv() || nichtGefunden();
    // Übernommen wird ab 2027, davor gilt noch die Excel-Datei.
    $ab = max(date('Y-m-d'), '2027-01-01');
    $werte = ['von' => $ab, 'bis' => substr($ab, 0, 4) . '-12-31', 'trainings' => null, 'fehler' => ''];
    if (isset($_GET['von'])) {
        try {
            [$werte['von'], $werte['bis']] = $zeitraum = serienZeitraum($_GET);
            $werte['trainings'] = kalenderTrainings(...$zeitraum);
        } catch (Eingabefehler $e) {
            $werte['fehler'] = $e->getMessage();
        }
    }
    seite('trainer_kalenderimport', 'Trainings aus Google', $werte, $werte['fehler'] === '' ? 200 : 422);
}

// ---------- Daten ----------

/** Trainings aus dem Google-Kalender, die es in der App noch nicht gibt. */
function kalenderTrainings(string $von, string $bis): array
{
    try {
        $gefunden = array_filter(kalenderLesen($von, $bis), fn(array $g) => mb_stripos($g['summary'] ?? '', 'training') !== false);
    } catch (RuntimeException $e) {
        error_log('Planungs-App, Google-Kalender: ' . $e->getMessage());
        throw new Eingabefehler('Google ist gerade nicht erreichbar. Versuch es später noch einmal.');
    }
    // „Training Hallenbad“ nennt das Bad im Titel. Andere Titel wie „Samstagstraining“
    // bekommen das Bad vom selben Ort und behalten ihren Titel als Notiz.
    // Vom Ort zählt nur der Teil vor dem ersten Komma, die Adressen sind uneinheitlich.
    $ort = fn(array $g) => mb_strtolower(trim(explode(',', $g['location'] ?? '')[0]));
    $badAmOrt = [];
    foreach ($gefunden as $g) {
        if (preg_match('/^Training (.+)$/u', $g['summary'], $m) && $ort($g) !== '') {
            $badAmOrt[$ort($g)] ??= $m[1];
        }
    }
    $berlin = new DateTimeZone('Europe/Berlin');
    $trainings = [];
    foreach ($gefunden as $g) {
        if (!isset($g['start']['dateTime'], $g['end']['dateTime'])) {
            continue; // ganztägig, ohne Uhrzeit
        }
        $start = (new DateTimeImmutable($g['start']['dateTime']))->setTimezone($berlin);
        $ende = (new DateTimeImmutable($g['end']['dateTime']))->setTimezone($berlin);
        if ($start->format('Y-m-d') !== $ende->format('Y-m-d') || $start->format('Y-m-d') < $von) {
            continue;
        }
        $imTitel = preg_match('/^Training (.+)$/u', $g['summary'], $m);
        $t = [
            'id' => $g['id'],
            'datum' => $start->format('Y-m-d'),
            'bad' => mb_substr($imTitel ? $m[1] : ($badAmOrt[$ort($g)] ?? $g['summary']), 0, 100),
            'von' => $start->format('H:i:s'),
            'bis' => $ende->format('H:i:s'),
            'notiz' => $imTitel ? '' : $g['summary'],
        ];
        // Folgt ein Training im selben Bad direkt auf das vorige, wird daraus ein Termin.
        // Google liefert nach Beginn sortiert.
        $schluessel = $t['datum'] . '|' . $t['bad'];
        $i = array_key_last($trainings[$schluessel] ?? []);
        if ($i !== null && $trainings[$schluessel][$i]['bis'] >= $t['von']) {
            $alt = $trainings[$schluessel][$i];
            $notizen = array_map(fn(array $x) => $x['notiz'] === '' || isset($x['zusammen']) ? $x['notiz'] : $x['notiz'] . ' ' . zeitraum($x), [$alt, $t]);
            $trainings[$schluessel][$i] = [
                'id' => $alt['id'] . '+' . $t['id'],
                'bis' => max($alt['bis'], $t['bis']),
                'notiz' => implode(', ', array_filter($notizen, fn(string $n) => $n !== '')),
                'zusammen' => true,
            ] + $alt;
        } else {
            $trainings[$schluessel][] = $t;
        }
    }
    $neu = [];
    foreach (array_merge(...array_values($trainings)) as $t) {
        $t['notiz'] = mb_substr($t['notiz'], 0, 500);
        $gleichzeitig = abfrage('SELECT bad = ? FROM tp_termin WHERE datum = ? AND von < ? AND bis > ?', [$t['bad'], $t['datum'], $t['bis'], $t['von']])->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array(1, $gleichzeitig)) {
            $neu[] = $t + ['konflikt' => (bool) $gleichzeitig];
        }
    }
    return $neu;
}

/** Legt einen Termin an, wenn sich im selben Bad nichts überschneidet. Liefert 1 oder 0. */
function terminErgaenzen(string $datum, string $bad, string $von, string $bis, string $notiz = ''): int
{
    return abfrage('INSERT INTO tp_termin (datum, bad, von, bis, notiz) SELECT ?, ?, ?, ?, ? FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM tp_termin WHERE datum = ? AND bad = ? AND von < ? AND bis > ?)',
        [$datum, $bad, $von, $bis, $notiz, $datum, $bad, $bis, $von])->rowCount();
}

/** Termine samt Besetzung und Urlauben. $bedingung und $sortierung kommen nie aus Eingaben. */
function termineLaden(string $bedingung, array $werte, string $sortierung = 'datum, von, id', int $anzahl = 100000, int $ab = 0): array
{
    $termine = [];
    foreach (abfrage("SELECT * FROM tp_termin WHERE $bedingung ORDER BY $sortierung LIMIT $anzahl OFFSET $ab", $werte) as $t) {
        $termine[$t['id']] = $t + ['besetzung' => array_fill_keys(array_keys(AUFGABEN), []), 'urlaub' => []];
    }
    if (!$termine) {
        return [];
    }
    $platz = implode(',', array_fill(0, count($termine), '?'));
    foreach (abfrage("SELECT b.*, t.name FROM tp_besetzung b JOIN tp_trainer t ON t.id = b.trainer_id
            WHERE b.termin_id IN ($platz) ORDER BY t.name", array_keys($termine)) as $b) {
        $termine[$b['termin_id']]['besetzung'][$b['aufgabe']][] = $b;
    }
    $tage = array_column($termine, 'datum');
    $urlaube = abfrage('SELECT u.*, t.name FROM tp_urlaub u JOIN tp_trainer t ON t.id = u.trainer_id
        WHERE t.aktiv = 1 AND u.von <= ? AND u.bis >= ? ORDER BY t.name', [max($tage), min($tage)])->fetchAll();
    foreach ($termine as &$t) {
        foreach ($urlaube as $u) {
            if ($u['von'] <= $t['datum'] && $u['bis'] >= $t['datum']) {
                $t['urlaub'][$u['trainer_id']] = $u['name'];
            }
        }
    }
    return array_values($termine);
}

function terminHolen(int $id): array
{
    return abfrage('SELECT * FROM tp_termin WHERE id = ?', [$id])->fetch() ?: nichtGefunden();
}

function trainerHolen(int $id): array
{
    return abfrage('SELECT * FROM tp_trainer WHERE id = ?', [$id])->fetch() ?: nichtGefunden();
}

function zeitHolen(int $id): array
{
    return abfrage('SELECT * FROM tp_trainingszeit WHERE id = ?', [$id])->fetch() ?: nichtGefunden();
}

function trainerListe(bool $nurAktive): array
{
    return abfrage('SELECT * FROM tp_trainer' . ($nurAktive ? ' WHERE aktiv = 1' : '') . ' ORDER BY aktiv DESC, name')->fetchAll();
}

/** Bisher verwendete Bäder als Vorschläge. */
function baeder(): array
{
    return abfrage('SELECT bad FROM tp_termin UNION SELECT bad FROM tp_trainingszeit ORDER BY bad')->fetchAll(PDO::FETCH_COLUMN);
}

/** Der auf diesem Gerät gewählte Trainer. Nur Bequemlichkeit, keine Berechtigung. */
function meinTrainer(): ?array
{
    return abfrage('SELECT * FROM tp_trainer WHERE id = ? AND aktiv = 1', [zahl($_COOKIE, 'tp_ich')])->fetch() ?: null;
}

function zeitraum(array $t): string
{
    return substr($t['von'], 0, 5) . '–' . substr($t['bis'], 0, 5);
}

function datumKurz(string $datum): string
{
    return (new DateTimeImmutable($datum))->format('d.m.Y');
}

/** CSS-Klasse für den Farbbalken. Geschlossen hat Vorrang. */
function farbKlasse(array $t): string
{
    return $t['geschlossen'] ? 'farbe_zu' : 'farbe_' . (new DateTimeImmutable($t['datum']))->format('N');
}

function farben(): array
{
    return array_replace(FARBEN_START, abfrage("SELECT name, wert FROM tp_einstellung WHERE name LIKE 'farbe\\_%'")->fetchAll(PDO::FETCH_KEY_PAIR));
}

function farbStil(): string
{
    $css = '';
    foreach (farben() as $name => $farbe) {
        $css .= ".$name { background: $farbe; color: " . schriftFarbe($farbe) . "; }\n";
    }
    return $css;
}

/** Schwarz oder Weiß, je nachdem, was auf dem Hintergrund mehr Kontrast hat (WCAG). */
function schriftFarbe(string $hintergrund): string
{
    [$r, $g, $b] = array_map(function (string $hex): float {
        $v = hexdec($hex) / 255;
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }, str_split(substr($hintergrund, 1), 2));
    $hell = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    return ($hell + 0.05) / 0.05 >= 1.05 / ($hell + 0.05) ? '#000000' : '#FFFFFF';
}

function csvAusgeben(): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="trainerplanung.csv"');
    // Excel würde Texte mit diesen Anfängen als Formel ausführen.
    $sicher = fn(string $s) => preg_match('/^[=+\-@\t]/', $s) ? "'" . $s : $s;
    $aus = fopen('php://output', 'w');
    fwrite($aus, "\u{FEFF}"); // damit Excel die Umlaute erkennt
    $zeile = fn(array $z) => fputcsv($aus, array_map($sicher, $z), ';', '"', '', "\r\n");
    $zeile(['Datum', 'Wochentag', 'Bad', 'Von', 'Bis', 'Geschlossen', ...array_values(AUFGABEN), 'Urlaub', 'Notiz']);
    foreach (termineLaden('1 = 1', []) as $t) {
        $namen = array_map(fn(array $b) => implode(', ', array_column($b, 'name')), $t['besetzung']);
        $zeile([
            datumKurz($t['datum']), WOCHENTAGE[(int) date('N', strtotime($t['datum']))], $t['bad'], substr($t['von'], 0, 5), substr($t['bis'], 0, 5),
            $t['geschlossen'] ? 'geschlossen' : '', ...array_values($namen), implode(', ', $t['urlaub']), $t['notiz'],
        ]);
    }
}

// ---------- Aktionen ----------

function datumFeld(string $name, string $bezeichnung): string
{
    return zeitpunkt(feld($name, $bezeichnung, 10, false, true), 'Y-m-d', $bezeichnung)->format('Y-m-d');
}

/** @return array{string, string} Beginn und Ende als H:i */
function uhrzeitFelder(): array
{
    $zeiten = [];
    foreach (['von' => 'Der Beginn', 'bis' => 'Das Ende'] as $name => $bezeichnung) {
        $zeiten[] = zeitpunkt(substr(feld($name, $bezeichnung, 8, false, true), 0, 5), 'H:i', $bezeichnung)->format('H:i');
    }
    if ($zeiten[1] <= $zeiten[0]) {
        throw new Eingabefehler('Das Ende muss nach dem Beginn liegen.');
    }
    return $zeiten;
}

/** Zurück zur Liste oder zum Termin, je nachdem, wo der Knopf war. */
function zurueckZumTermin(int $id, string $ok): never
{
    $seite = zahl($_POST, 'seite');
    if ($seite) {
        weiter(['s' => 'training', 'seite' => $seite, 'ok' => $ok], "t$id");
    }
    weiter(['s' => 'termin', 'id' => $id, 'ok' => $ok]);
}

function aktion_ich(): void
{
    $id = zahl($_POST, 'trainer_id');
    cookieSetzen('ich', $id ? (string) trainerHolen($id)['id'] : '');
    weiter(['s' => 'training']);
}

/** Merkt sich auf diesem Gerät, ob die Termine als Liste oder als Karten erscheinen. */
function aktion_ansicht(): void
{
    cookieSetzen('ansicht', isset($_POST['liste']) ? 'liste' : '');
    weiter(['s' => isset($_POST['archiv']) ? 'training_archiv' : 'training', 'seite' => max(1, zahl($_POST, 'seite'))]);
}

function aktion_besetzen(): void
{
    $t = terminHolen(zahl($_POST, 'id'));
    $aufgabe = rohwerte(['aufgabe'])['aufgabe'];
    $trainer = isset($_POST['trainer_id']) ? trainerHolen(zahl($_POST, 'trainer_id')) : meinTrainer();
    if ($t['geschlossen'] || !isset(AUFGABEN[$aufgabe]) || !$trainer || !$trainer['aktiv']) {
        meldung('Das geht nicht', 'Der Termin ist geschlossen, oder die Auswahl gibt es nicht mehr.', 422);
        return;
    }
    abfrage('INSERT INTO tp_besetzung (termin_id, trainer_id, aufgabe) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id', [$t['id'], $trainer['id'], $aufgabe]);
    zurueckZumTermin($t['id'], 'besetzt');
}

/** Erst nachfragen, wer abgelöst wird. Entfernt nur die bestätigte Person, nie jemanden, der inzwischen dazukam. */
function aktion_abloesen(): void
{
    $t = termineLaden('id = ?', [zahl($_POST, 'id')])[0] ?? nichtGefunden();
    $aufgabe = rohwerte(['aufgabe'])['aufgabe'];
    $ich = meinTrainer();
    if ($t['geschlossen'] || !isset(AUFGABEN[$aufgabe]) || !$ich || !$ich['aktiv']) {
        meldung('Das geht nicht', 'Der Termin ist geschlossen, oder die Auswahl gibt es nicht mehr.', 422);
        return;
    }
    $leute = $t['besetzung'][$aufgabe];
    $weg = zahl($_POST, 'besetzung_id');
    if (!$weg && $leute && !in_array($ich['id'], array_column($leute, 'trainer_id'), true)) {
        seite('trainer_abloesen', 'Ablösen', ['t' => $t, 'aufgabe' => $aufgabe, 'nr' => max(1, zahl($_POST, 'seite'))]);
        return;
    }
    db()->beginTransaction();
    abfrage('DELETE FROM tp_besetzung WHERE id = ? AND termin_id = ? AND aufgabe = ? AND trainer_id <> ?', [$weg, $t['id'], $aufgabe, $ich['id']]);
    abfrage('INSERT INTO tp_besetzung (termin_id, trainer_id, aufgabe) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id', [$t['id'], $ich['id'], $aufgabe]);
    db()->commit();
    zurueckZumTermin($t['id'], 'besetzt');
}

function aktion_freigeben(): void
{
    $id = zahl($_POST, 'id');
    abfrage('DELETE FROM tp_besetzung WHERE id = ? AND termin_id = ?', [zahl($_POST, 'besetzung_id'), $id]);
    zurueckZumTermin($id, 'freigegeben');
}

function aktion_termin(): void
{
    $id = zahl($_POST, 'id');
    if ($id) {
        terminHolen($id);
    }
    $geschlossen = isset($_POST['geschlossen']) ? 1 : 0;
    try {
        $werte = [
            datumFeld('datum', 'Das Datum'),
            feld('bad', 'Das Bad', 100, false, true),
            ...uhrzeitFelder(),
            feld('notiz', 'Die Notiz', 500, true),
            $geschlossen,
        ];
        try {
            if ($id) {
                abfrage('UPDATE tp_termin SET datum = ?, bad = ?, von = ?, bis = ?, notiz = ?, geschlossen = ? WHERE id = ?', [...$werte, $id]);
            } else {
                abfrage('INSERT INTO tp_termin (datum, bad, von, bis, notiz, geschlossen) VALUES (?, ?, ?, ?, ?, ?)', $werte);
                $id = (int) db()->lastInsertId();
            }
        } catch (PDOException $e) {
            throw $e->getCode() === '23000' ? new Eingabefehler('Diesen Termin gibt es schon.') : $e;
        }
    } catch (Eingabefehler $e) {
        terminFormular(['id' => $id, 'geschlossen' => $geschlossen] + rohwerte(['datum', 'bad', 'von', 'bis', 'notiz']), $e->getMessage());
        return;
    }
    weiter(['s' => 'termin', 'id' => $id, 'ok' => 'gespeichert']);
}

function aktion_termin_loeschen(): void
{
    abfrage('DELETE FROM tp_termin WHERE id = ?', [zahl($_POST, 'id')]);
    weiter(['s' => 'training', 'ok' => 'geloescht']);
}

function aktion_urlaub(): void
{
    try {
        $trainerId = zahl($_POST, 'trainer_id') ?: throw new Eingabefehler('Wähl bitte einen Trainer aus.');
        [$von, $bis] = [datumFeld('von', 'Der erste Tag'), datumFeld('bis', 'Der letzte Tag')];
        if ($bis < $von) {
            throw new Eingabefehler('Der letzte Tag liegt vor dem ersten.');
        }
        if ($bis < date('Y-m-d')) {
            throw new Eingabefehler('Der Zeitraum ist schon vorbei.');
        }
    } catch (Eingabefehler $e) {
        urlaubSeite($e->getMessage(), ['trainer_id' => zahl($_POST, 'trainer_id')] + rohwerte(['von', 'bis']));
        return;
    }
    abfrage('INSERT INTO tp_urlaub (trainer_id, von, bis) VALUES (?, ?, ?)', [trainerHolen($trainerId)['id'], $von, $bis]);
    weiter(['s' => 'urlaub', 'ok' => 'gespeichert']);
}

function aktion_urlaub_loeschen(): void
{
    abfrage('DELETE FROM tp_urlaub WHERE id = ?', [zahl($_POST, 'id')]);
    weiter(['s' => 'urlaub', 'ok' => 'geloescht']);
}

function aktion_trainer(): void
{
    $id = zahl($_POST, 'id');
    $w = $id ? trainerHolen($id) : null;
    try {
        $name = nameAusFormular('Der Name');
        try {
            if ($id) {
                abfrage('UPDATE tp_trainer SET name = ?, aktiv = ? WHERE id = ?', [$name, isset($_POST['aktiv']) ? 1 : 0, $id]);
            } else {
                abfrage('INSERT INTO tp_trainer (name) VALUES (?)', [$name]);
            }
        } catch (PDOException $e) {
            throw $e->getCode() === '23000' ? new Eingabefehler('Diesen Namen gibt es schon in der Liste.') : $e;
        }
    } catch (Eingabefehler $e) {
        if ($w) {
            seite('trainer_person', 'Trainer ändern', ['w' => rohwerte(['name']) + ['aktiv' => isset($_POST['aktiv'])] + $w, 'fehler' => $e->getMessage()], 422);
        } else {
            trainerSeite($e->getMessage(), rohwerte(['name'])['name']);
        }
        return;
    }
    weiter(['s' => 'trainer', 'ok' => 'gespeichert']);
}

function aktion_trainer_loeschen(): void
{
    abfrage('DELETE FROM tp_trainer WHERE id = ?', [zahl($_POST, 'id')]); // Einträge und Urlaube per Fremdschlüssel
    weiter(['s' => 'trainer', 'ok' => 'geloescht']);
}

function aktion_zeit(): void
{
    $id = zahl($_POST, 'id');
    if ($id) {
        zeitHolen($id);
    }
    try {
        $tag = zahl($_POST, 'wochentag');
        if (!isset(WOCHENTAGE[$tag])) {
            throw new Eingabefehler('Wähl bitte einen Wochentag aus.');
        }
        $bad = feld('bad', 'Das Bad', 100, false, true);
        [$von, $bis] = uhrzeitFelder();
        $ab = datumFeld('gueltig_von', '„Gültig ab“');
        $ende = feld('gueltig_bis', '„Gültig bis“', 10) === '' ? null : datumFeld('gueltig_bis', '„Gültig bis“');
        if ($ende !== null && $ende < $ab) {
            throw new Eingabefehler('„Gültig bis“ liegt vor „Gültig ab“.');
        }
    } catch (Eingabefehler $e) {
        zeitFormular(['id' => $id, 'wochentag' => zahl($_POST, 'wochentag')] + rohwerte(['bad', 'von', 'bis', 'gueltig_von', 'gueltig_bis']), $e->getMessage());
        return;
    }
    $werte = [$tag, $bad, $von, $bis, $ab, $ende];
    if ($id) {
        abfrage('UPDATE tp_trainingszeit SET wochentag = ?, bad = ?, von = ?, bis = ?, gueltig_von = ?, gueltig_bis = ? WHERE id = ?', [...$werte, $id]);
    } else {
        abfrage('INSERT INTO tp_trainingszeit (wochentag, bad, von, bis, gueltig_von, gueltig_bis) VALUES (?, ?, ?, ?, ?, ?)', $werte);
    }
    weiter(['s' => 'zeiten', 'ok' => 'gespeichert']);
}

function aktion_zeit_loeschen(): void
{
    abfrage('DELETE FROM tp_trainingszeit WHERE id = ?', [zahl($_POST, 'id')]);
    weiter(['s' => 'zeiten', 'ok' => 'geloescht']);
}

/** Prüft von und bis: ab heute, höchstens ein Jahr. @return array{string, string} */
function serienZeitraum(array $quelle): array
{
    $tage = [];
    foreach (['von' => 'Der erste Tag', 'bis' => 'Der letzte Tag'] as $name => $bezeichnung) {
        $wert = $quelle[$name] ?? '';
        $tage[] = zeitpunkt(is_string($wert) ? $wert : '', 'Y-m-d', $bezeichnung);
    }
    [$von, $bis] = $tage;
    if ($bis < $von) {
        throw new Eingabefehler('Der letzte Tag liegt vor dem ersten.');
    }
    if ($von->format('Y-m-d') < date('Y-m-d')) {
        throw new Eingabefehler('Der erste Tag liegt in der Vergangenheit.');
    }
    if ($von->diff($bis)->days > 366) {
        throw new Eingabefehler('Höchstens ein Jahr auf einmal.');
    }
    return [$von->format('Y-m-d'), $bis->format('Y-m-d')];
}

/** Übernimmt nur Ausgewähltes und liest die Daten dafür neu von Google, nicht aus dem Formular. */
function aktion_kalenderimport(): void
{
    kalenderAktiv() || nichtGefunden();
    $auswahl = is_array($_POST['termine'] ?? null) ? $_POST['termine'] : [];
    try {
        $trainings = kalenderTrainings(...serienZeitraum($_POST));
    } catch (Eingabefehler $e) {
        meldung('Das hat nicht geklappt', $e->getMessage(), 422);
        return;
    }
    $anzahl = 0;
    db()->beginTransaction();
    foreach ($trainings as $t) {
        if (in_array($t['id'], $auswahl, true)) {
            $anzahl += terminErgaenzen($t['datum'], $t['bad'], $t['von'], $t['bis'], $t['notiz']);
        }
    }
    db()->commit();
    weiter(['s' => 'training', 'ok' => 'serie', 'n' => $anzahl]);
}

/** Erzeugt aus den Trainingszeiten einzelne Termine. Überschneidet sich einer im selben Bad mit einem vorhandenen, bleibt der alte. */
function aktion_serie(): void
{
    try {
        [$von, $bis] = array_map(fn(string $d) => new DateTimeImmutable($d), serienZeitraum($_POST));
    } catch (Eingabefehler $e) {
        zeitenSeite($e->getMessage(), rohwerte(['von', 'bis']));
        return;
    }
    $zeiten = abfrage('SELECT * FROM tp_trainingszeit')->fetchAll();
    $anzahl = 0;
    db()->beginTransaction();
    for ($tag = $von; $tag <= $bis; $tag = $tag->modify('+1 day')) {
        $datum = $tag->format('Y-m-d');
        foreach ($zeiten as $z) {
            if ($z['wochentag'] === (int) $tag->format('N') && $z['gueltig_von'] <= $datum && ($z['gueltig_bis'] ?? $datum) >= $datum) {
                $anzahl += terminErgaenzen($datum, $z['bad'], $z['von'], $z['bis']);
            }
        }
    }
    db()->commit();
    weiter(['s' => 'training', 'ok' => 'serie', 'n' => $anzahl]);
}

function aktion_farben(): void
{
    $farben = rohwerte(array_keys(FARBEN_START));
    foreach ($farben as $farbe) {
        if (!preg_match('/^#[0-9a-f]{6}$/iD', $farbe)) {
            seite('trainer_farben', 'Farben', ['farben' => farben(), 'fehler' => 'Eine Farbe ist ungültig. Erlaubt ist nur das Format #RRGGBB.'], 422);
            return;
        }
    }
    foreach ($farben as $name => $farbe) {
        einstellungSetzen($name, strtoupper($farbe));
    }
    weiter(['s' => 'farben', 'ok' => 'gespeichert']);
}
