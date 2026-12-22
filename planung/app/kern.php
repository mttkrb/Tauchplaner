<?php
declare(strict_types=1);

const ABLAUF_STUNDEN = 3;   // So lange nach Beginn wandert ein Treffen ins Archiv.
const AUFBEWAHRUNG_MONATE = 12;
const URLAUB_MONATE = 3;    // So lange nach dem Ende bleibt ein Urlaub gespeichert.
const COOKIE_TAGE = 365;

const BEREICHE = ['treffen' => 'Treffen-Passwort', 'trainer' => 'Trainer-Passwort'];

const ANTWORTEN = ['ja' => 'Dabei', 'vielleicht' => 'Vielleicht', 'nein' => 'Nicht dabei'];

const HINWEISE = [
    'eingerichtet' => 'Fertig eingerichtet. Du kannst dich jetzt anmelden und das erste Treffen anlegen.',
    'eingetragen'  => 'Deine Antwort ist gespeichert.',
    'zurueck'      => 'Der Eintrag ist zurückgezogen.',
    'angemeldet'   => 'Du bist angemeldet.',
    'abgemeldet'   => 'Du bist abgemeldet.',
    'gespeichert'  => 'Gespeichert.',
    'abgesagt'     => 'Das Treffen ist abgesagt.',
    'findetstatt'  => 'Das Treffen findet wieder statt.',
    'geloescht'    => 'Gelöscht.',
    'kalender'     => 'Das Treffen steht im Vereinskalender.',
    'kalenderweg'  => 'Das Treffen ist aus dem Vereinskalender entfernt.',
    'besetzt'      => 'Eingetragen.',
    'freigegeben'  => 'Eintrag entfernt.',
    'serie'        => 'Neu angelegte Termine: %d',
    'passwort'     => 'Das Passwort ist geändert. Alle müssen sich neu anmelden.',
];

/** Fehler, dessen Text der Nutzer sehen darf. */
class Eingabefehler extends Exception
{
}

// ---------- Datenbank ----------

function config(): array
{
    static $config;
    return $config ??= require __DIR__ . '/config.php';
}

/** Auch ohne config.php aufrufbar, etwa für die Meldung, dass sie fehlt. */
function vereinName(): string
{
    return is_file(__DIR__ . '/config.php') ? (string) (config()['verein_name'] ?? '') : '';
}

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $c = config();
        $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_benutzer'], $c['db_passwort'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
    }
    return $pdo;
}

function abfrage(string $sql, array $werte = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($werte);
    return $st;
}

function einstellung(string $name): string
{
    return (string) abfrage('SELECT wert FROM tp_einstellung WHERE name = ?', [$name])->fetchColumn();
}

function einstellungSetzen(string $name, string $wert): void
{
    abfrage('REPLACE INTO tp_einstellung (name, wert) VALUES (?, ?)', [$name, $wert]);
}

function istEingerichtet(): bool
{
    try {
        return einstellung('treffen_hash') !== '';
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') { // Tabelle fehlt
            return false;
        }
        throw $e;
    }
}

// ---------- Anfrage ----------

function istHttps(): bool
{
    return strtolower($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

/** Ordner der App mit Schrägstrich am Ende, zur Laufzeit ermittelt. */
function pfad(): string
{
    return rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
}

function url(array $parameter = []): string
{
    return pfad() . ($parameter ? '?' . http_build_query($parameter) : '');
}

function hostName(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    return preg_match('/^[a-z0-9.-]+(:\d+)?$/i', $host) ? $host : 'localhost';
}

function kopfzeilen(): void
{
    header_remove('X-Powered-By');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
}

function weiter(array $parameter = [], string $anker = ''): never
{
    header('Location: ' . url($parameter) . ($anker === '' ? '' : "#$anker"), true, 303);
    exit;
}

function zahl(array $quelle, string $name): int
{
    return (int) filter_var($quelle[$name] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => 0]]);
}

/** Textfeld aus $_POST: geprüft, ohne Steuerzeichen, höchstens $max Zeichen. */
function feld(string $name, string $bezeichnung, int $max, bool $mehrzeilig = false, bool $pflicht = false): string
{
    $wert = $_POST[$name] ?? '';
    if (!is_string($wert) || !mb_check_encoding($wert, 'UTF-8')) {
        throw new Eingabefehler("$bezeichnung: Eingabe ist ungültig.");
    }
    $wert = str_replace(["\r\n", "\r"], "\n", $wert);
    if (!$mehrzeilig) {
        $wert = preg_replace('/\s+/u', ' ', $wert);
    }
    $wert = trim(preg_replace('/[^\P{Cc}\n]/u', '', $wert));
    if ($pflicht && $wert === '') {
        throw new Eingabefehler("$bezeichnung fehlt.");
    }
    if (mb_strlen($wert) > $max) {
        throw new Eingabefehler("$bezeichnung ist zu lang, höchstens $max Zeichen.");
    }
    return $wert;
}

// ---------- Cookies, Name, Anmeldung ----------

function signatur(string $text): string
{
    static $schluessel;
    $schluessel ??= einstellung('schluessel');
    return hash_hmac('sha256', $text, $schluessel);
}

function cookieSetzen(string $name, string $wert): void
{
    setcookie("tp_$name", $wert, [
        'expires' => $wert === '' ? 1 : time() + COOKIE_TAGE * 86400,
        'path' => pfad(),
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function cookieLesen(string $name): string
{
    $wert = $_COOKIE["tp_$name"] ?? '';
    return is_string($wert) ? $wert : '';
}

/** Zufällige Kennung dieses Geräts. Grundlage für CSRF-Token und „Bist du das?“. */
function geraet(): string
{
    static $id;
    if ($id === null) {
        $id = cookieLesen('geraet');
        if (!preg_match('/^[0-9a-f]{32}$/', $id)) {
            $id = bin2hex(random_bytes(16));
            cookieSetzen('geraet', $id);
        }
    }
    return $id;
}

function csrfToken(): string
{
    return signatur('csrf|' . geraet());
}

function meinName(): string
{
    [$name, $sig] = explode('.', cookieLesen('name'), 2) + ['', ''];
    $name = (string) base64_decode(strtr($name, '-_', '+/'));
    return $name !== '' && hash_equals(signatur("name|$name"), $sig) ? $name : '';
}

function nameMerken(string $name): void
{
    cookieSetzen('name', rtrim(strtr(base64_encode($name), '+/', '-_'), '=') . '.' . signatur("name|$name"));
}

// Der Passwort-Hash steckt in der Signatur: Neues Passwort, alte Anmeldungen verfallen.
function anmeldungSignatur(string $bereich, string $ablauf): string
{
    return signatur("$bereich|$ablauf|" . einstellung($bereich . '_hash'));
}

function anmeldungMerken(string $bereich): void
{
    $ablauf = (string) (time() + COOKIE_TAGE * 86400);
    cookieSetzen($bereich, $ablauf . '.' . anmeldungSignatur($bereich, $ablauf));
}

/** $bereich: treffen oder trainer. Die beiden Anmeldungen gelten nie füreinander. */
function istAngemeldet(string $bereich = 'treffen'): bool
{
    static $ja = [];
    if (!isset($ja[$bereich])) {
        [$ablauf, $sig] = explode('.', cookieLesen($bereich), 2) + ['', ''];
        $ja[$bereich] = ctype_digit($ablauf) && (int) $ablauf > time() && hash_equals(anmeldungSignatur($bereich, $ablauf), $sig);
    }
    return $ja[$bereich];
}

/** Kommentare und Ansprechpartner. Die Namen der Teilnehmer sind immer sichtbar. */
function darfDetailsSehen(): bool
{
    return meinName() !== '' || istAngemeldet();
}

function setupCodePruefen(): void
{
    $soll = (string) (config()['setup_code'] ?? '');
    if (strlen($soll) < 16) {
        throw new Eingabefehler('Der setup_code in app/config.php braucht mindestens 16 Zeichen.');
    }
    $ist = $_POST['setup_code'] ?? '';
    if (!is_string($ist) || !hash_equals($soll, trim($ist))) {
        throw new Eingabefehler('Der Setup-Code stimmt nicht.');
    }
}

function neuesPasswort(string $feld = 'passwort', string $bezeichnung = 'Das Passwort'): string
{
    $passwort = feld($feld, $bezeichnung, 60, false, true);
    if (mb_strlen($passwort) < 6) {
        throw new Eingabefehler("$bezeichnung braucht mindestens 6 Zeichen.");
    }
    return $passwort;
}

// ---------- Begrenzung und Aufräumen ----------

function ipKennung(): string
{
    $ip = inet_pton($_SERVER['REMOTE_ADDR'] ?? '') ?: '';
    // Bei IPv6 zählt das /64-Netz, sonst hätte ein Anschluss beliebig viele Adressen.
    return signatur('ip|' . bin2hex(strlen($ip) === 16 ? substr($ip, 0, 8) : $ip));
}

function versuchZaehlen(string $art, int $max, int $minuten): void
{
    $seit = date('Y-m-d H:i:s', time() - $minuten * 60);
    $anzahl = abfrage('SELECT COUNT(*) FROM tp_versuch WHERE art = ? AND ip = ? AND zeit > ?', [$art, ipKennung(), $seit])->fetchColumn();
    if ((int) $anzahl >= $max) {
        throw new Eingabefehler("Zu viele Versuche. Warte bitte $minuten Minuten.", 429);
    }
    abfrage('INSERT INTO tp_versuch (art, ip, zeit) VALUES (?, ?, ?)', [$art, ipKennung(), date('Y-m-d H:i:s')]);
}

function versucheVergessen(string $art): void
{
    abfrage('DELETE FROM tp_versuch WHERE art = ? AND ip = ?', [$art, ipKennung()]);
}

/** Löschfristen, höchstens einmal täglich. */
function aufraeumen(): void
{
    $heute = date('Y-m-d');
    if (einstellung('aufgeraeumt') === $heute) {
        return;
    }
    abfrage('DELETE FROM tp_versuch WHERE zeit < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    abfrage('DELETE FROM tp_treffen WHERE beginn < ?', [date('Y-m-d H:i:s', strtotime('-' . AUFBEWAHRUNG_MONATE . ' months'))]);
    abfrage('DELETE FROM tp_termin WHERE datum < ?', [date('Y-m-d', strtotime('-' . AUFBEWAHRUNG_MONATE . ' months'))]);
    abfrage('DELETE FROM tp_urlaub WHERE bis < ?', [date('Y-m-d', strtotime('-' . URLAUB_MONATE . ' months'))]);
    einstellungSetzen('aufgeraeumt', $heute);
}

// ---------- Datum ----------

/** Liest eine Eingabe streng nach Format. Der 30. Februar ist ein Fehler, kein 2. März. */
function zeitpunkt(string $text, string $format, string $bezeichnung): DateTimeImmutable
{
    $d = DateTimeImmutable::createFromFormat("!$format", $text);
    if (!$d || $d->format($format) !== $text || ($format !== 'H:i' && ($d->format('Y') < '2000' || $d->format('Y') > '2100'))) {
        throw new Eingabefehler("$bezeichnung ist ungültig.");
    }
    return $d;
}

/** Treffen, die bis zu diesem Zeitpunkt begonnen haben, gehören ins Archiv. */
function archivGrenze(DateTimeImmutable $jetzt = new DateTimeImmutable()): string
{
    return $jetzt->modify('-' . ABLAUF_STUNDEN . ' hours')->format('Y-m-d H:i:s');
}

function istVorbei(array $treffen): bool
{
    return $treffen['beginn'] <= archivGrenze();
}

function datumLang(string $datum): string
{
    $tage = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
    $monate = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    $d = new DateTimeImmutable($datum);
    return $tage[(int) $d->format('w')] . ', ' . $d->format('j') . '. ' . $monate[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

function uhrzeit(string $datum): string
{
    return (new DateTimeImmutable($datum))->format('H:i') . ' Uhr';
}

// ---------- Ausgabe ----------

function e(string|int|null $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escapt den Text, macht Links anklickbar und erhält Zeilenumbrüche. */
function textMitLinks(string $text): string
{
    $html = '';
    foreach (preg_split('~(https?://[^\s<>"]*[^\s<>".,;:!?)\'])~i', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $teil) {
        $html .= $i % 2 ? '<a href="' . e($teil) . '" rel="noopener noreferrer">' . e($teil) . '</a>' : nl2br(e($teil), false);
    }
    return $html;
}

/** Kleines Markdown für den Datenschutzhinweis: Überschriften, Absätze, Listen, Tabellen, fett. */
function markdown(string $text): string
{
    $html = '';
    foreach (preg_split('/\n\s*\n/', trim(e($text))) as $block) {
        $block = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $block);
        if (preg_match('/^(#{1,2}) (.+)$/', $block, $m)) {
            $h = 'h' . strlen($m[1]);
            $html .= "<$h>$m[2]</$h>";
        } elseif (str_starts_with($block, '- ')) {
            $html .= '<ul><li>' . implode('</li><li>', explode("\n- ", substr($block, 2))) . '</li></ul>';
        } elseif (str_starts_with($block, '|')) {
            $html .= '<table>';
            foreach (explode("\n", $block) as $i => $zeile) {
                if ($i !== 1) {
                    $z = $i === 0 ? 'th' : 'td';
                    $html .= "<tr><$z>" . implode("</$z><$z>", array_map('trim', explode('|', trim($zeile, '| ')))) . "</$z></tr>";
                }
            }
            $html .= '</table>';
        } else {
            $html .= '<p>' . str_replace("\\\n", '<br>', $block) . '</p>';
        }
    }
    return $html;
}

function kartenLink(array $treffen): string
{
    return 'https://www.google.com/maps/search/?' . http_build_query(['api' => 1, 'query' => $treffen['treffpunkt']]);
}

function whatsappText(array $t): string
{
    $zeilen = [
        ($t['abgesagt'] ? 'ABGESAGT: ' : '') . 'Tauchtreffen ' . $t['see'],
        datumLang($t['beginn']) . ', ' . uhrzeit($t['beginn']),
    ];
    if ($t['treffpunkt'] !== '') {
        $zeilen[] = 'Treffpunkt: ' . $t['treffpunkt'];
    }
    if ($t['art'] !== '') {
        $zeilen[] = 'Tauchgangsart: ' . $t['art'];
    }
    $zeilen[] = '';
    $zeilen[] = $t['abgesagt'] ? 'Mehr dazu:' : 'Bist du dabei? Trag dich hier ein:';
    $zeilen[] = 'https://' . hostName() . url(['s' => 'treffen', 'id' => $t['id']]);
    return implode("\n", $zeilen);
}

function kalenderDatei(array $t): string
{
    $utc = fn(string $plus) => (new DateTimeImmutable($t['beginn']))->modify($plus)->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    $text = fn(string $s) => str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $s);
    $link = 'https://' . hostName() . url(['s' => 'treffen', 'id' => $t['id']]);
    $zeilen = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Tauchtreffen//DE',
        'BEGIN:VEVENT',
        'UID:tauchtreffen-' . $t['id'] . '@' . preg_replace('/:\d+$/', '', hostName()),
        'DTSTAMP:' . gmdate('Ymd\THis\Z'),
        'DTSTART:' . $utc('+0 hours'),
        'DTEND:' . $utc('+' . ABLAUF_STUNDEN . ' hours'),
        'SUMMARY:' . $text(($t['abgesagt'] ? 'Abgesagt: ' : '') . 'Tauchtreffen ' . $t['see']),
        'LOCATION:' . $text($t['treffpunkt']),
        'DESCRIPTION:' . $text(trim($t['notizen'] . "\n\n" . $link)),
        'URL:' . $link,
        'STATUS:' . ($t['abgesagt'] ? 'CANCELLED' : 'CONFIRMED'),
        'END:VEVENT',
        'END:VCALENDAR',
    ];
    $datei = '';
    foreach ($zeilen as $zeile) {
        // Höchstens 75 Bytes je Zeile, ohne Umlaute zu zerteilen
        while (strlen($zeile) > 73) {
            $teil = mb_strcut($zeile, 0, 73, 'UTF-8');
            $datei .= $teil . "\r\n ";
            $zeile = substr($zeile, strlen($teil));
        }
        $datei .= $zeile . "\r\n";
    }
    return $datei;
}

/** Zeigt eine Seite aus views/. $nav = false: ohne Datenbankzugriff im Rahmen. */
function seite(string $view, string $titel, array $daten = [], int $status = 200, bool $nav = true): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    $inhalt = (function () use ($view, $daten): string {
        extract($daten);
        ob_start();
        require __DIR__ . "/views/$view.php";
        return (string) ob_get_clean();
    })();
    require __DIR__ . '/views/rahmen.php';
}

function meldung(string $titel, string $text, int $status, bool $nav = true): void
{
    seite('meldung', $titel, ['titel' => $titel, 'text' => $text], $status, $nav);
}

/** Beginn jedes Formulars mit Token und Aktion. */
function formular(string $aktion, array $versteckt = []): string
{
    $html = '<form method="post" action="' . e(url()) . '">';
    foreach (['token' => csrfToken(), 'aktion' => $aktion] + $versteckt as $name => $wert) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($wert) . '">';
    }
    return $html;
}
