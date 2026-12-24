<?php
declare(strict_types=1);

const SEITEN_TREFFEN = ['neu', 'bearbeiten', 'kalender', 'vorlagen', 'vorlage'];
const AKTIONEN_OFFEN = ['name', 'antwort', 'anmelden', 'abmelden', 'passwort'];
const AKTIONEN_TREFFEN = ['treffen', 'absagen', 'loeschen', 'antwort_loeschen', 'kalender', 'vorlage', 'vorlage_loeschen'];

// ---------- Seiten (GET) ----------

function seiteZeigen(): void
{
    $s = is_string($_GET['s'] ?? '') ? ($_GET['s'] ?? '') : '';
    $id = zahl($_GET, 'id');

    if (in_array($s, SEITEN_TREFFEN, true) && !istAngemeldet()) {
        anmeldeSeite('treffen');
        return;
    }
    if (in_array($s, SEITEN_TRAINER, true)) {
        istAngemeldet('trainer') ? trainingSeiteZeigen($s, $id) : anmeldeSeite('trainer');
        return;
    }

    switch ($s) {
        case '':
            seite('start', 'Tauchtreffen', ['treffen' => treffenListe('t.beginn > ?', 'ASC')]);
            break;
        case 'archiv':
            seite('archiv', 'Archiv', ['treffen' => treffenListe('t.beginn <= ?', 'DESC')]);
            break;
        case 'treffen':
            treffenSeite(treffenHolen($id));
            break;
        case 'ics':
            $t = treffenHolen($id);
            header('Content-Type: text/calendar; charset=UTF-8');
            header('Content-Disposition: attachment; filename="tauchtreffen.ics"');
            echo kalenderDatei($t);
            break;
        case 'name':
            seite('name', 'Dein Name');
            break;
        case 'anmelden':
            anmeldeSeite('treffen', '', 200);
            break;
        case 'passwort':
            seite('passwort', 'Passwort ändern', ['fehler' => '', 'gewaehlt' => ($_GET['bereich'] ?? '') === 'trainer' ? 'trainer' : 'treffen']);
            break;
        case 'datenschutz':
            seite('datenschutz', 'Datenschutz');
            break;
        case 'neu':
            treffenFormular(treffenVorbelegung());
            break;
        case 'bearbeiten':
            $t = treffenHolen($id);
            treffenFormular(['datum' => substr($t['beginn'], 0, 10), 'zeit' => substr($t['beginn'], 11, 5)] + $t);
            break;
        case 'kalender':
            kalenderAktiv() || nichtGefunden();
            seite('kalender', 'Vereinskalender', ['t' => treffenHolen($id)]);
            break;
        case 'vorlagen':
            seite('vorlagen', 'Vorlagen', ['vorlagen' => vorlagen()]);
            break;
        case 'vorlage':
            vorlageFormular($id ? vorlageHolen($id) : ['id' => 0]);
            break;
        default:
            nichtGefunden();
    }
}

function nichtGefunden(): never
{
    meldung('Nicht gefunden', 'Das gibt es nicht oder nicht mehr.', 404);
    exit;
}

function treffenListe(string $bedingung, string $richtung): array
{
    return abfrage("SELECT t.*, COALESCE(SUM(a.antwort = 'ja'), 0) AS ja, COALESCE(SUM(a.antwort = 'vielleicht'), 0) AS vielleicht,
            MAX(CASE WHEN a.name = ? THEN a.antwort END) AS meine
        FROM tp_treffen t LEFT JOIN tp_antwort a ON a.treffen_id = t.id
        WHERE $bedingung GROUP BY t.id ORDER BY t.beginn $richtung, t.id", [meinName(), archivGrenze()])->fetchAll();
}

function treffenHolen(int $id): array
{
    return abfrage('SELECT * FROM tp_treffen WHERE id = ?', [$id])->fetch() ?: nichtGefunden();
}

function vorlagen(): array
{
    return abfrage('SELECT * FROM tp_vorlage ORDER BY see, id')->fetchAll();
}

function vorlageHolen(int $id): array
{
    return abfrage('SELECT * FROM tp_vorlage WHERE id = ?', [$id])->fetch() ?: nichtGefunden();
}

/** $eingabe: Werte, die nach einem Fehler wieder im Formular stehen sollen. */
function treffenSeite(array $t, string $fehler = '', ?array $eingabe = null, int $status = 200): void
{
    $antworten = abfrage('SELECT * FROM tp_antwort WHERE treffen_id = ? ORDER BY antwort, id', [$t['id']])->fetchAll();
    $eigene = meinName() === '' ? false : abfrage('SELECT name, antwort, kommentar FROM tp_antwort WHERE treffen_id = ? AND name = ?', [$t['id'], meinName()])->fetch();
    $eingabe ??= $eigene ?: ['name' => meinName(), 'antwort' => '', 'kommentar' => ''];
    seite('treffen', $t['see'] . ', ' . datumLang($t['beginn']), [
        't' => $t,
        'antworten' => $antworten,
        'fehler' => $fehler,
        'eingabe' => $eingabe,
        'hatEintrag' => (bool) $eigene,
    ], $status);
}

function anmeldeSeite(string $bereich, string $fehler = '', int $status = 403): void
{
    $s = $_GET['s'] ?? '';
    $ziel = $_POST['ziel'] ?? (is_string($s) ? $s : '') . '|' . zahl($_GET, 'id');
    seite('anmelden', 'Anmelden', [
        'bereich' => $bereich,
        'fehler' => $fehler,
        'ziel' => is_string($ziel) ? $ziel : '',
        'festgelegt' => einstellung($bereich . '_hash') !== '',
    ], $status);
}

function treffenVorbelegung(): array
{
    $leer = ['id' => 0];
    if ($id = zahl($_GET, 'kopie')) {
        $t = treffenHolen($id);
        return ['id' => 0, 'zeit' => substr($t['beginn'], 11, 5)] + $t;
    }
    if ($id = zahl($_GET, 'vorlage')) {
        return $leer + vorlageHolen($id);
    }
    return $leer;
}

function treffenFormular(array $werte, string $fehler = ''): void
{
    seite('treffen_formular', $werte['id'] ? 'Treffen ändern' : 'Neues Treffen', [
        'w' => $werte + ['datum' => '', 'zeit' => '', 'see' => '', 'treffpunkt' => '', 'art' => '', 'notizen' => '', 'kontakt1' => '', 'kontakt2' => '', 'ticketlink' => ''],
        'vorlagen' => $werte['id'] ? [] : vorlagen(),
        'fehler' => $fehler,
    ], $fehler === '' ? 200 : 422);
}

function vorlageFormular(array $werte, string $fehler = ''): void
{
    seite('vorlage', $werte['id'] ? 'Vorlage ändern' : 'Neue Vorlage', [
        'w' => $werte + ['see' => '', 'treffpunkt' => '', 'ticketlink' => '', 'notizen' => ''],
        'fehler' => $fehler,
    ], $fehler === '' ? 200 : 422);
}

// ---------- Aktionen (POST) ----------

function aktionAusfuehren(): void
{
    $token = $_POST['token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        meldung('Bitte noch einmal', 'Die Seite war zu lange offen oder dein Browser blockiert Cookies. Lade sie neu und versuch es noch einmal.', 403);
        return;
    }
    $aktion = $_POST['aktion'] ?? '';
    if (in_array($aktion, AKTIONEN_TREFFEN, true)) {
        if (!istAngemeldet()) {
            anmeldeSeite('treffen', 'Dafür brauchst du das Treffen-Passwort.');
            return;
        }
    } elseif (in_array($aktion, AKTIONEN_TRAINER, true)) {
        if (!istAngemeldet('trainer')) {
            anmeldeSeite('trainer', 'Dafür brauchst du das Trainer-Passwort.');
            return;
        }
    } elseif (!in_array($aktion, AKTIONEN_OFFEN, true)) {
        nichtGefunden();
    }
    ('aktion_' . $aktion)();
}

/** Eingaben unverändert zurück ins Formular, nur Texte. */
function rohwerte(array $felder): array
{
    $werte = [];
    foreach ($felder as $f) {
        $werte[$f] = is_string($_POST[$f] ?? '') ? ($_POST[$f] ?? '') : '';
    }
    return $werte;
}

function nameAusFormular(string $bezeichnung = 'Dein Name'): string
{
    $name = feld('name', $bezeichnung, 50, false, true);
    if (mb_strlen($name) < 2) {
        throw new Eingabefehler("$bezeichnung ist zu kurz.");
    }
    return $name;
}

function linkAusFormular(): string
{
    $link = feld('ticketlink', 'Der Link zum Tauchticket', 500);
    if ($link !== '' && !preg_match('~^https?://[^\s<>"]+$~i', $link)) {
        throw new Eingabefehler('Der Link zum Tauchticket muss mit https:// beginnen.');
    }
    return $link;
}

function aktion_name(): void
{
    if (isset($_POST['vergessen'])) {
        cookieSetzen('name', '');
        weiter();
    }
    try {
        nameMerken(nameAusFormular());
    } catch (Eingabefehler $e) {
        seite('name', 'Dein Name', ['fehler' => $e->getMessage()], 422);
        return;
    }
    $id = zahl($_POST, 'id');
    weiter($id ? ['s' => 'treffen', 'id' => $id] : []);
}

function aktion_antwort(): void
{
    $t = treffenHolen(zahl($_POST, 'id'));
    $eingabe = rohwerte(['name', 'antwort', 'kommentar']);
    $zurueck = isset($_POST['zurueck']);
    $bestaetigt = $_POST['bestaetigt'] ?? '';
    try {
        if ($t['abgesagt'] || istVorbei($t)) {
            throw new Eingabefehler('Hier kannst du dich nicht mehr eintragen.');
        }
        $name = nameAusFormular();
        $kommentar = feld('kommentar', 'Der Kommentar', 200);
        if (!$zurueck && !isset(ANTWORTEN[$eingabe['antwort']])) {
            throw new Eingabefehler('Wähl bitte aus, ob du dabei bist.');
        }
        if ($bestaetigt === 'nein') {
            throw new Eingabefehler('Den Namen gibt es hier schon. Ergänze bitte deinen Nachnamen.');
        }
        versuchZaehlen('antwort', 60, 60);

        $geraet = signatur('geraet|' . geraet());
        $da = abfrage('SELECT * FROM tp_antwort WHERE treffen_id = ? AND name = ?', [$t['id'], $name])->fetch();
        if ($da && $da['geraet'] !== $geraet && $bestaetigt !== 'ja') {
            bistDuDas($t, $da, $eingabe, $zurueck);
            return;
        }
        if ($zurueck) {
            if (!$da) {
                throw new Eingabefehler('Unter diesem Namen gibt es hier keinen Eintrag.');
            }
            abfrage('DELETE FROM tp_antwort WHERE id = ?', [$da['id']]);
        } elseif ($da) {
            abfrage('UPDATE tp_antwort SET antwort = ?, kommentar = ?, geraet = ? WHERE id = ?', [$eingabe['antwort'], $kommentar, $geraet, $da['id']]);
        } else {
            try {
                abfrage('INSERT INTO tp_antwort (treffen_id, name, antwort, kommentar, geraet) VALUES (?, ?, ?, ?, ?)', [$t['id'], $name, $eingabe['antwort'], $kommentar, $geraet]);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                // Im selben Moment von einem anderen Gerät eingetragen
                bistDuDas($t, ['name' => $name], $eingabe, false);
                return;
            }
        }
    } catch (Eingabefehler $e) {
        treffenSeite($t, $e->getMessage(), $eingabe, $e->getCode() ?: 422);
        return;
    }
    if (meinName() === '') {
        nameMerken($name);
    }
    weiter(['s' => 'treffen', 'id' => $t['id'], 'ok' => $zurueck ? 'zurueck' : 'eingetragen']);
}

function bistDuDas(array $t, array $vorhanden, array $eingabe, bool $zurueck): void
{
    seite('bist_du_das', 'Bist du das?', [
        't' => $t,
        'name' => $vorhanden['name'],
        'versteckt' => ['id' => $t['id']] + $eingabe + ($zurueck ? ['zurueck' => 1] : []),
    ]);
}

function bereichAusFormular(): string
{
    return ($_POST['bereich'] ?? '') === 'trainer' ? 'trainer' : 'treffen';
}

function aktion_anmelden(): void
{
    $bereich = bereichAusFormular();
    try {
        // Je Bereich getrennt zählen, sonst setzt eine Anmeldung hier die Sperre dort zurück.
        versuchZaehlen("passwort_$bereich", 10, 15);
        if (!password_verify(feld('passwort', 'Das Passwort', 60, false, true), einstellung($bereich . '_hash'))) {
            throw new Eingabefehler('Das Passwort stimmt nicht.');
        }
    } catch (Eingabefehler $e) {
        anmeldeSeite($bereich, $e->getMessage(), $e->getCode() ?: 403);
        return;
    }
    versucheVergessen("passwort_$bereich");
    anmeldungMerken($bereich);
    $ziele = $bereich === 'trainer' ? SEITEN_TRAINER : [...SEITEN_TREFFEN, 'treffen'];
    if (preg_match('/^(\w+)\|(\d+)$/', rohwerte(['ziel'])['ziel'], $m) && in_array($m[1], $ziele, true)) {
        weiter(['s' => $m[1]] + ((int) $m[2] ? ['id' => $m[2]] : []));
    }
    weiter(($bereich === 'trainer' ? ['s' => 'training'] : []) + ['ok' => 'angemeldet']);
}

function aktion_abmelden(): void
{
    cookieSetzen(bereichAusFormular(), '');
    weiter(['ok' => 'abgemeldet']);
}

function aktion_passwort(): void
{
    $bereich = bereichAusFormular();
    try {
        versuchZaehlen('setup', 10, 15);
        setupCodePruefen();
        $passwort = neuesPasswort();
        if (password_verify($passwort, einstellung($bereich === 'trainer' ? 'treffen_hash' : 'trainer_hash'))) {
            throw new Eingabefehler('Dieses Passwort gilt schon für den anderen Bereich. Nimm bitte ein anderes.');
        }
    } catch (Eingabefehler $e) {
        seite('passwort', 'Passwort ändern', ['fehler' => $e->getMessage(), 'gewaehlt' => $bereich], $e->getCode() ?: 422);
        return;
    }
    einstellungSetzen($bereich . '_hash', password_hash($passwort, PASSWORD_DEFAULT));
    versucheVergessen('setup');
    weiter(['ok' => 'passwort']);
}

function aktion_treffen(): void
{
    $id = zahl($_POST, 'id');
    $bisher = $id ? treffenHolen($id) : null;
    try {
        $text = feld('datum', 'Das Datum', 10, false, true) . ' ' . substr(feld('zeit', 'Die Uhrzeit', 8, false, true), 0, 5);
        $beginn = zeitpunkt($text, 'Y-m-d H:i', 'Datum oder Uhrzeit')->format('Y-m-d H:i:s');
        if (!$id && $beginn <= archivGrenze()) {
            throw new Eingabefehler('Das Datum liegt in der Vergangenheit.');
        }
        $werte = [
            $beginn,
            feld('see', 'Der See', 100, false, true),
            feld('treffpunkt', 'Der Treffpunkt', 200),
            feld('art', 'Die Tauchgangsart', 50),
            feld('notizen', 'Die Notizen', 2000, true),
            feld('kontakt1', 'Ansprechpartner 1', 100),
            feld('kontakt2', 'Ansprechpartner 2', 100),
            linkAusFormular(),
        ];
    } catch (Eingabefehler $e) {
        treffenFormular(['id' => $id] + rohwerte(['datum', 'zeit', 'see', 'treffpunkt', 'art', 'notizen', 'kontakt1', 'kontakt2', 'ticketlink']), $e->getMessage());
        return;
    }
    if ($id) {
        abfrage('UPDATE tp_treffen SET beginn = ?, see = ?, treffpunkt = ?, art = ?, notizen = ?, kontakt1 = ?, kontakt2 = ?, ticketlink = ? WHERE id = ?', [...$werte, $id]);
    } else {
        abfrage('INSERT INTO tp_treffen (beginn, see, treffpunkt, art, notizen, kontakt1, kontakt2, ticketlink) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', $werte);
        $id = (int) db()->lastInsertId();
        if (kalenderAktiv()) {
            weiter(['s' => 'kalender', 'id' => $id]); // Rückfrage
        }
    }
    kalenderNachziehen($bisher);
    weiter(['s' => 'treffen', 'id' => $id, 'ok' => 'gespeichert']);
}

function aktion_absagen(): void
{
    $t = treffenHolen(zahl($_POST, 'id'));
    $abgesagt = zahl($_POST, 'abgesagt') ? 1 : 0;
    abfrage('UPDATE tp_treffen SET abgesagt = ? WHERE id = ?', [$abgesagt, $t['id']]);
    kalenderNachziehen($t);
    weiter(['s' => 'treffen', 'id' => $t['id'], 'ok' => $abgesagt ? 'abgesagt' : 'findetstatt']);
}

function aktion_loeschen(): void
{
    $t = treffenHolen(zahl($_POST, 'id'));
    if ($t['kalender'] && kalenderAktiv() && !isset($_POST['trotzdem']) && !kalenderEntfernen($t['id'])) {
        seite('loeschen_kalender', 'Noch nicht gelöscht', ['t' => $t], 502);
        return;
    }
    abfrage('DELETE FROM tp_treffen WHERE id = ?', [$t['id']]);
    weiter(['ok' => 'geloescht']);
}

function aktion_antwort_loeschen(): void
{
    $id = zahl($_POST, 'id');
    abfrage('DELETE FROM tp_antwort WHERE id = ? AND treffen_id = ?', [zahl($_POST, 'antwort_id'), $id]);
    weiter(['s' => 'treffen', 'id' => $id, 'ok' => 'freigegeben']);
}

/** Änderungen nur übertragen, wenn das Treffen schon für den Kalender bestätigt wurde. */
function kalenderNachziehen(?array $bisher): void
{
    if ($bisher && $bisher['kalender'] && kalenderAktiv()) {
        kalenderUebertragen($bisher['id']);
    }
}

function aktion_kalender(): void
{
    $t = treffenHolen(zahl($_POST, 'id'));
    kalenderAktiv() || nichtGefunden();
    if (zahl($_POST, 'eintragen')) {
        // Bei einem Fehler zeigt die Treffen-Seite selbst einen Hinweis.
        $ok = kalenderUebertragen($t['id']) ? 'kalender' : null;
    } elseif (kalenderEntfernen($t['id'])) {
        $ok = 'kalenderweg';
    } else {
        meldung('Das hat nicht geklappt', 'Google ist gerade nicht erreichbar. Das Treffen steht noch im Vereinskalender.', 502);
        return;
    }
    weiter(['s' => 'treffen', 'id' => $t['id'], 'ok' => $ok]);
}

function aktion_vorlage(): void
{
    $id = zahl($_POST, 'id');
    if ($id) {
        vorlageHolen($id);
    }
    try {
        $werte = [
            feld('see', 'Der See', 100, false, true),
            feld('treffpunkt', 'Der Treffpunkt', 200),
            linkAusFormular(),
            feld('notizen', 'Die Hinweise', 2000, true),
        ];
    } catch (Eingabefehler $e) {
        vorlageFormular(['id' => $id] + rohwerte(['see', 'treffpunkt', 'ticketlink', 'notizen']), $e->getMessage());
        return;
    }
    if ($id) {
        abfrage('UPDATE tp_vorlage SET see = ?, treffpunkt = ?, ticketlink = ?, notizen = ? WHERE id = ?', [...$werte, $id]);
    } else {
        abfrage('INSERT INTO tp_vorlage (see, treffpunkt, ticketlink, notizen) VALUES (?, ?, ?, ?)', $werte);
    }
    weiter(['s' => 'vorlagen', 'ok' => 'gespeichert']);
}

function aktion_vorlage_loeschen(): void
{
    abfrage('DELETE FROM tp_vorlage WHERE id = ?', [zahl($_POST, 'id')]);
    weiter(['s' => 'vorlagen', 'ok' => 'geloescht']);
}
