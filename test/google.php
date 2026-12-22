<?php
// Attrappe der Google-Schnittstelle für die Tests. Prüft die Anmeldung und merkt sich Termine in einer Datei.
function antwort(int $status, array $daten = []): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    exit($daten ? json_encode($daten) : '');
}
$fehler = fn(int $s, string $text) => antwort($s, ['error' => ['code' => $s, 'message' => $text]]);

if (is_file('/tmp/google-kaputt')) {
    $fehler(503, 'Attrappe gestört');
}
$pfad = $_SERVER['PATH_INFO'] ?? '';
if ($pfad === '/token') {
    [$k, $n, $s] = explode('.', $_POST['assertion'] ?? '..');
    $auf = fn($t) => base64_decode(strtr($t, '-_', '+/'));
    $c = json_decode($auf($n), true);
    $gut = openssl_verify("$k.$n", $auf($s), file_get_contents('/tmp/test.pub'), OPENSSL_ALGO_SHA256) === 1
        && json_decode($auf($k), true)['alg'] === 'RS256'
        && ($_POST['grant_type'] ?? '') === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
        && $c['iss'] === 'test@example.org' && $c['aud'] === 'http://localhost/google.php/token'
        && $c['scope'] === 'https://www.googleapis.com/auth/calendar.events'
        && $c['iat'] <= time() && $c['exp'] > time() && $c['exp'] - $c['iat'] <= 3600;
    $gut ? antwort(200, ['access_token' => 'attrappe', 'expires_in' => 3599]) : antwort(400, ['error' => 'invalid_grant', 'error_description' => 'JWT ungültig']);
}
if ((getallheaders()['Authorization'] ?? '') !== 'Bearer attrappe') {
    $fehler(401, 'Nicht angemeldet');
}
if (!preg_match('~^/calendar/v3/calendars/verein@group\.calendar\.google\.com/events(?:/([0-9a-v]{5,1024}))?$~', $pfad, $m)) {
    $fehler(404, 'Not Found');
}
$datei = '/tmp/termine.json';
$termine = is_file($datei) ? json_decode(file_get_contents($datei), true) : [];
$id = $m[1] ?? '';
$daten = json_decode(file_get_contents('php://input'), true);
switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET': // zwei Seiten, um das Blättern zu prüfen
        $alle = json_decode(file_get_contents('/tmp/trainings.json'), true);
        isset($_GET['pageToken']) ? antwort(200, ['items' => array_slice($alle, 2)]) : antwort(200, ['items' => array_slice($alle, 0, 2), 'nextPageToken' => 'zwei']);
    case 'POST':
        isset($termine[$daten['id']]) && $fehler(409, 'The requested identifier already exists.');
        $id = $daten['id'];
        $termine[$id] = $daten;
        break;
    case 'PUT':
        isset($termine[$id]) || $fehler(404, 'Not Found');
        $termine[$id] = $daten;
        break;
    case 'DELETE':
        isset($termine[$id]) || $fehler(404, 'Not Found');
        $termine[$id]['status'] === 'cancelled' && $fehler(410, 'Resource has been deleted');
        $termine[$id]['status'] = 'cancelled';
        break;
    default:
        $fehler(405, 'Attrappe kennt das nicht');
}
file_put_contents($datei, json_encode($termine));
$_SERVER['REQUEST_METHOD'] === 'DELETE' ? antwort(204) : antwort(200, $termine[$id]);
