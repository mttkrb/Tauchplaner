<?php
declare(strict_types=1);

// Überträgt Treffen in den Google-Kalender des Vereins, angemeldet als Dienstkonto.
// Nur See, Zeit, Treffpunkt, Tauchgangsart und Link. Nie Namen, Kontakte oder Notizen.

// Werte der Spalte tp_treffen.kalender
const KALENDER_NEIN = 0;
const KALENDER_JA = 1;
const KALENDER_VERALTET = 2; // Übertragung gewünscht, zuletzt aber fehlgeschlagen

function kalenderAktiv(): bool
{
    $c = config();
    return !empty($c['google_kalender_id']) && !empty($c['google_konto']) && !empty($c['google_schluessel']);
}

/** Legt den Termin an oder bringt ihn auf den aktuellen Stand. */
function kalenderUebertragen(int $treffenId): bool
{
    $t = treffenHolen($treffenId);
    try {
        $termin = kalenderTermin($t);
        // PUT stellt auch einen Termin wieder her, der im Kalender gelöscht wurde.
        [$status, $antwort] = kalenderAnfrage('PUT', '/' . $termin['id'], $termin);
        if ($status === 404) {
            [$status, $antwort] = kalenderAnfrage('POST', '', $termin);
        }
        if ($status !== 200) {
            throw new RuntimeException("Status $status: " . ($antwort['error']['message'] ?? ''));
        }
        $stand = KALENDER_JA;
    } catch (RuntimeException $e) {
        error_log('Planungs-App, Google-Kalender: ' . $e->getMessage());
        $stand = KALENDER_VERALTET;
    }
    abfrage('UPDATE tp_treffen SET kalender = ? WHERE id = ?', [$stand, $treffenId]);
    return $stand === KALENDER_JA;
}

function kalenderEntfernen(int $treffenId): bool
{
    try {
        [$status, $antwort] = kalenderAnfrage('DELETE', '/' . kalenderTerminId($treffenId));
        // 404 und 410: Der Termin ist schon weg.
        if (!in_array($status, [200, 204, 404, 410], true)) {
            throw new RuntimeException("Status $status: " . ($antwort['error']['message'] ?? ''));
        }
    } catch (RuntimeException $e) {
        error_log('Planungs-App, Google-Kalender: ' . $e->getMessage());
        return false;
    }
    abfrage('UPDATE tp_treffen SET kalender = ? WHERE id = ?', [KALENDER_NEIN, $treffenId]);
    return true;
}

/** Immer dieselbe Kennung je Treffen, dadurch nie doppelte Termine. Google erlaubt nur 0-9 und a-v. */
function kalenderTerminId(int $treffenId): string
{
    return 'tp' . substr(signatur("kalender|$treffenId"), 0, 40);
}

function kalenderTermin(array $t): array
{
    $beginn = new DateTimeImmutable($t['beginn']);
    $zeit = fn(DateTimeImmutable $d) => ['dateTime' => $d->format(DATE_RFC3339), 'timeZone' => 'Europe/Berlin'];
    return [
        'id' => kalenderTerminId($t['id']),
        'status' => 'confirmed',
        'summary' => ($t['abgesagt'] ? 'ABGESAGT: ' : '') . 'Tauchtreffen ' . $t['see'],
        'location' => $t['treffpunkt'],
        'description' => ($t['art'] === '' ? '' : 'Tauchgangsart: ' . $t['art'] . "\n\n")
            . "Infos und Anmeldung:\nhttps://" . hostName() . url(['s' => 'treffen', 'id' => $t['id']]),
        'start' => $zeit($beginn),
        'end' => $zeit($beginn->modify('+' . ABLAUF_STUNDEN . ' hours')),
    ];
}

/** Liest alle Termine von Tag bis Tag, Serien einzeln aufgelöst. Nur lesend. */
function kalenderLesen(string $von, string $bis): array
{
    $termine = [];
    $weiter = '';
    do {
        [$status, $antwort] = kalenderAnfrage('GET', '?' . http_build_query([
            'singleEvents' => 'true',
            'orderBy' => 'startTime',
            'maxResults' => 2500,
            'timeMin' => (new DateTimeImmutable($von))->format(DATE_RFC3339),
            'timeMax' => (new DateTimeImmutable($bis))->modify('+1 day')->format(DATE_RFC3339),
            'fields' => 'nextPageToken,items(id,summary,location,start,end)',
        ] + ($weiter === '' ? [] : ['pageToken' => $weiter])));
        if ($status !== 200) {
            throw new RuntimeException("Status $status: " . ($antwort['error']['message'] ?? ''));
        }
        array_push($termine, ...($antwort['items'] ?? []));
        $weiter = $antwort['nextPageToken'] ?? '';
    } while ($weiter !== '');
    return $termine;
}

/** @return array{int, array} Status und Antwort */
function kalenderAnfrage(string $methode, string $pfad, ?array $daten = null): array
{
    static $token;
    $token ??= googleToken();
    $url = (config()['google_test_url'] ?? 'https://www.googleapis.com')
        . '/calendar/v3/calendars/' . rawurlencode(config()['google_kalender_id']) . '/events' . $pfad;
    $kopf = ['Authorization: Bearer ' . $token];
    if ($daten === null) {
        return httpAnfrage($methode, $url, $kopf);
    }
    $kopf[] = 'Content-Type: application/json';
    return httpAnfrage($methode, $url, $kopf, json_encode($daten, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}

/** Meldet das Dienstkonto an: selbst signiertes JWT gegen Zugangstoken. */
function googleToken(): string
{
    $url = (config()['google_test_url'] ?? 'https://oauth2.googleapis.com') . '/token';
    $b64 = fn(string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $jwt = $b64('{"alg":"RS256","typ":"JWT"}') . '.' . $b64(json_encode([
        'iss' => config()['google_konto'],
        'scope' => 'https://www.googleapis.com/auth/calendar.events',
        'aud' => $url,
        'iat' => time(),
        'exp' => time() + 600,
    ], JSON_THROW_ON_ERROR));
    // Auch einfach kopierte Schlüssel mit \n als Text annehmen
    $schluessel = openssl_pkey_get_private(str_replace('\n', "\n", config()['google_schluessel']));
    if (!$schluessel || !openssl_sign($jwt, $signatur, $schluessel, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('google_schluessel in config.php ist kein gültiger Schlüssel.');
    }
    [$status, $antwort] = httpAnfrage('POST', $url, [], http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt . '.' . $b64($signatur),
    ]));
    if ($status !== 200 || !is_string($antwort['access_token'] ?? null)) {
        throw new RuntimeException("Anmeldung abgelehnt, Status $status: " . ($antwort['error_description'] ?? ''));
    }
    return $antwort['access_token'];
}

/** @return array{int, array} */
function httpAnfrage(string $methode, string $url, array $kopf, ?string $inhalt = null): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Die PHP-Erweiterung curl fehlt.');
    }
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_CUSTOMREQUEST => $methode,
        CURLOPT_HTTPHEADER => $kopf,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
    ]);
    if ($inhalt !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, $inhalt);
    }
    $text = curl_exec($c);
    if (!is_string($text)) {
        throw new RuntimeException('Keine Verbindung: ' . curl_error($c));
    }
    $antwort = json_decode($text, true);
    return [curl_getinfo($c, CURLINFO_RESPONSE_CODE), is_array($antwort) ? $antwort : []];
}
