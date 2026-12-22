"""Gemeinsames für die Tests, nur Standardbibliothek."""
import html, http.cookiejar, json, re, subprocess, urllib.error, urllib.parse, urllib.request
from datetime import datetime, timedelta

BASIS = 'http://localhost:8480/anderer-ordner/'
CODE, PW, TRAINER_PW = 'nur-fuer-den-test-1234', 'test-passwort', 'test-trainer'
geprueft = []


def ok(bedingung, was):
    assert bedingung, 'FEHLER: ' + was
    geprueft.append(was)
    print('ok  ', was)


def sql(befehl):
    return subprocess.run(['docker', 'exec', '-i', 'planer-test-db', 'mariadb', '--default-character-set=utf8mb4', '-uplaner', '-pnur-test', 'planer', '-N'],
                          input=befehl, capture_output=True, text=True, check=True).stdout.strip()


def php(code):
    kopf = "date_default_timezone_set('Europe/Berlin'); require '/var/www/html/anderer-ordner/app/kern.php';"
    return subprocess.run(['docker', 'exec', 'planer-test-web', 'php', '-r', kopf + code], capture_output=True, text=True, check=True).stdout


class Geraet:
    def __init__(self):
        regeln = http.cookiejar.DefaultCookiePolicy(secure_protocols=('http', 'https'))
        self.cookies = http.cookiejar.CookieJar(regeln)
        self.web = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies))

    def hole(self, url='', daten=None):
        if daten is not None:
            daten = urllib.parse.urlencode(daten).encode()
        try:
            r = self.web.open(BASIS + url, daten)
        except urllib.error.HTTPError as e:
            r = e
        self.status, self.kopf, self.url = r.status, r.headers, r.url
        self.roh = r.read().decode()
        return html.unescape(self.roh)

    def sende(self, aktion, **daten):
        token = re.search(r'name="token" value="(\w+)"', self.hole('?s=name')).group(1)
        return self.hole('', {'token': token, 'aktion': aktion, **daten})


def web(befehl):
    return subprocess.run(['docker', 'exec', 'planer-test-web', 'sh', '-c', befehl], capture_output=True, text=True, check=True).stdout


def termine():
    return json.loads(web('cat /tmp/termine.json 2>/dev/null || echo {}') or '{}') or {}


def in_stunden(h):
    return datetime.now() + timedelta(hours=h)
