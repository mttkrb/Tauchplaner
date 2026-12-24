"""Prüft die laufende Testinstallation. Wird von test.sh gestartet, braucht nur die Standardbibliothek."""
import json, re, subprocess, urllib.error, urllib.request
from datetime import datetime, timedelta
from hilfen import *

# ---------- Einrichtung ----------
a = Geraet()
ok('Setup-Code' in a.hole(), 'Vor der Einrichtung erscheint die Einrichtungsseite')
ok('stimmt nicht' in a.hole('', {'setup_code': 'falsch', 'passwort': PW, 'trainer_passwort': TRAINER_PW}) and a.status == 422, 'Falscher Setup-Code wird abgelehnt')
ok('verschiedene Passwörter' in a.hole('', {'setup_code': CODE, 'passwort': PW, 'trainer_passwort': PW}) and a.status == 422, 'Beide Passwörter gleich wird abgelehnt')
ok('Fertig eingerichtet' in a.hole('', {'setup_code': CODE, 'passwort': PW, 'trainer_passwort': TRAINER_PW}), 'Einrichtung klappt')
a.hole('', {'setup_code': CODE, 'passwort': 'uebernommen'})
ok(a.status == 403, 'Zweite Einrichtung geht nicht')
ok(sql("SELECT wert FROM tp_einstellung WHERE name='treffen_hash'").startswith('$'), 'Passwort liegt nur als Hash vor')

# ---------- Kopfzeilen, Sperren ----------
a = Geraet(); a.hole()
ok("default-src 'none'" in a.kopf['Content-Security-Policy'] and a.kopf['Referrer-Policy'] == 'no-referrer' and 'noindex' in a.kopf['X-Robots-Tag'], 'Sicherheits-Kopfzeilen')
c = next(iter(a.cookies))
ok(c.secure and c.path == '/anderer-ordner/' and c.has_nonstandard_attr('HttpOnly') and c.get_nonstandard_attr('SameSite') == 'Lax', 'Cookie: Secure, HttpOnly, Lax, Pfad der App')
for pfad in ('app/config.php', 'app/kern.php', 'app/', 'app/datenschutz.md', 'app/views/start.php'):
    a.hole(pfad); ok(a.status == 403, pfad + ' ist gesperrt')
def abruf_als(kennung, pfad=''):
    try:
        return urllib.request.urlopen(urllib.request.Request(BASIS + pfad, headers={'User-Agent': kennung})).status
    except urllib.error.HTTPError as e:
        return e.code
for kennung in ('Mozilla/5.0 (compatible; ClaudeBot/1.0)', 'Claude-User/1.0', 'Mozilla/5.0 (compatible; gptbot/1.2)', 'ChatGPT-User/1.0', 'PerplexityBot/1.0'):
    ok(abruf_als(kennung) == 403 and abruf_als(kennung, 'stil.css') == 403, f'KI-Dienst „{kennung}“ ist ausgesperrt')
for kennung in ('Mozilla/5.0 (Linux; Android 16) Chrome/140.0 Mobile Safari/537.36', 'WhatsApp/2.23', 'facebookexternalhit/1.1'):
    ok(abruf_als(kennung) == 200, f'„{kennung}“ kommt durch')
class Nicht(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *x): return None
try:
    urllib.request.build_opener(Nicht).open('http://localhost:8481/anderer-ordner/?s=archiv'); ziel = ''
except urllib.error.HTTPError as e:
    ziel = (e.status, e.headers['Location'])
ok(ziel == (301, 'https://localhost:8481/anderer-ordner/?s=archiv'), 'HTTP wird auf HTTPS umgeleitet')

# ---------- Rechte ----------
morgen = in_stunden(24)
neu = dict(id=0, datum=morgen.strftime('%Y-%m-%d'), zeit='11:00', see='Übungssee <b>Süd</b>', treffpunkt='Seestraße 1, Musterstadt', art='DTG',
           notizen='Infos: https://example.org/a?b=1&c=2.\nBitte <script>alert(1)</script> pünktlich', kontakt1='Käthe Kontakt 0221-000', kontakt2='', ticketlink='https://example.org/ticket')
for aktion in ('treffen', 'absagen', 'loeschen', 'kalender', 'vorlage', 'vorlage_loeschen'):
    a.sende(aktion, **neu); ok(a.status == 403, f'„{aktion}“ ohne Passwort wird abgelehnt')
ok(sql('SELECT COUNT(*) FROM tp_treffen') == '0' and sql('SELECT COUNT(*) FROM tp_vorlage') == '0', 'Ohne Passwort wurde nichts geändert')
for s in ('neu', 'bearbeiten&id=1', 'kalender&id=1', 'vorlagen', 'vorlage&id=1'):
    a.hole('?s=' + s); ok(a.status == 403, f'Seite „{s}“ ohne Passwort gesperrt')
chef = Geraet()
chef.hole('', {'aktion': 'anmelden', 'passwort': PW, 'trainer_passwort': TRAINER_PW}); ok(chef.status == 403, 'POST ohne CSRF-Token wird abgelehnt')
chef.sende('anmelden', passwort='falsch'); ok(chef.status == 403, 'Falsches Passwort wird abgelehnt')
ok('Neues Treffen' in chef.sende('anmelden', passwort=PW, ziel='neu|0'), 'Anmelden führt zur gewünschten Seite')

# ---------- Treffen ----------
s = chef.sende('treffen', **neu)
tid = re.search(r'id=(\d+)', chef.url).group(1)
ok('s=kalender' in chef.url and 'Ja, übernehmen' in s and termine() == {}, 'Nach dem Anlegen kommt die Kalender-Rückfrage, noch nichts übertragen')
s = chef.hole('?s=treffen&id=' + tid)
ok('<b>Süd' not in chef.roh and '<script>alert' not in chef.roh and 'Übungssee <b>Süd</b>' in s, 'Ausgaben sind escapt, Umlaute stimmen')
ok('href="https://example.org/a?b=1&amp;c=2"' in chef.roh, 'Links in Notizen sind anklickbar, ohne Satzzeichen')
ok(php("echo datumLang('2026-12-30');") == 'Mittwoch, 30. Dezember 2026', 'Datumsformat')
for feld, wert in (('datum', '2027-02-30'), ('datum', '2020-01-01'), ('zeit', '25:00'), ('see', ''), ('ticketlink', 'javascript:alert(1)'), ('art', 'x' * 51)):
    s = chef.sende('treffen', **{**neu, feld: wert})
    ok(chef.status == 422 and 'Käthe Kontakt' in s, f'Ungültig: {feld}={wert[:20]!r}, Eingaben bleiben erhalten')
ok('value="Seestraße 1, Musterstadt"' in chef.hole('?s=neu&kopie=' + tid), 'Kopie füllt vor')
ok('Mustersee' in chef.sende('vorlage', id=0, see='Mustersee', treffpunkt='Parkplatz 1', ticketlink='', notizen='') and 'value="Parkplatz 1"' in chef.hole('?s=neu&vorlage=1'), 'Vorlage füllt vor')

# ---------- Eintragen ----------
T = '?s=treffen&id=' + tid
gast = Geraet()
s = gast.hole(T)
ok('Käthe' not in s and 'Übungssee' in s, 'Kontaktdaten ohne Namen nicht sichtbar')
s = gast.sende('antwort', id=tid, name='Jürgen', antwort='ja', kommentar='Bringe Blei mit')
ok('Deine Antwort ist gespeichert' in s and 'Bringe Blei mit' in s and 'Käthe' in s, 'Eintragen ohne Passwort')
ok('nur eine Zusage' in s, 'Hinweis bei nur einer Zusage')
fremd = Geraet()
s = fremd.hole(T); ok('Jürgen' in s and '1 dabei' in s and 'Bringe Blei mit' not in s and 'Käthe' not in s, 'Teilnehmer immer sichtbar, Kommentare und Kontakte erst mit Namen')
s = fremd.sende('antwort', id=tid, name='juergen', antwort='nein', kommentar='')
ok('Bist du das?' in s and sql('SELECT antwort FROM tp_antwort') == 'ja', 'Vorhandener Name: Rückfrage, nichts geändert')
s = fremd.sende('antwort', id=tid, name='juergen', antwort='nein', kommentar='', bestaetigt='nein')
ok('Nachnamen' in s and 'value="juergen"' in s, 'Bei Nein: Nachname ergänzen')
s = fremd.sende('antwort', id=tid, name='Jürgen Zwei', antwort='ja', kommentar='')
ok('2 dabei' in s and 'nur eine Zusage' not in s, 'Zweite Person, Hinweis verschwindet')
s = gast.sende('antwort', id=tid, name='Jürgen', antwort='vielleicht', kommentar='')
ok('Bist du das?' not in s and 'Vielleicht (1)' in s, 'Eigene Antwort ändern ohne Rückfrage')
s = fremd.sende('antwort', id=tid, name='Jürgen', antwort='ja', kommentar='', bestaetigt='ja')
ok('2 dabei' in s, 'Bei Ja: Antwort von anderem Gerät ändern')
s = fremd.sende('antwort', id=tid, name='Jürgen Zwei', zurueck=1)
ok('zurückgezogen' in s and sql('SELECT COUNT(*) FROM tp_antwort') == '1', 'Zurückziehen')
fremd.sende('antwort', id=tid, name='Störer', antwort='ja', kommentar='')
aid = sql("SELECT id FROM tp_antwort WHERE name='Störer'")
fremd.sende('antwort_loeschen', id=tid, antwort_id=aid)
ok(fremd.status == 403 and 'Teilnehmer entfernen' not in fremd.hole(T) and sql('SELECT COUNT(*) FROM tp_antwort') == '2', 'Teilnehmer entfernen ohne Passwort wird abgelehnt')
chef.sende('antwort_loeschen', id=0, antwort_id=aid); ok(sql('SELECT COUNT(*) FROM tp_antwort') == '2', 'Eintrag wird nur beim passenden Treffen entfernt')
ok('Teilnehmer entfernen' in chef.hole(T) and 'Eintrag entfernt' in chef.sende('antwort_loeschen', id=tid, antwort_id=aid) and sql('SELECT name FROM tp_antwort') == 'Jürgen', 'Teilnehmer entfernen mit Passwort')
fremd.sende('antwort', id=tid, name='Neu', antwort='quatsch'); ok(fremd.status == 422, 'Ungültige Antwort wird abgelehnt')
ok('Deine Antwort: Dabei' in gast.hole(), 'Startseite zeigt eigene Antwort')

# ---------- Teilen ----------
s = gast.hole(T)
wa = re.search(r'<textarea id="wa-text"[^>]*>(.*?)</textarea>', s, re.S).group(1)
ok('https://localhost:8480/anderer-ordner/?s=treffen&id=' + tid in wa and 'Käthe' not in wa and 'Jürgen' not in wa, 'WhatsApp-Text mit Link, ohne Personendaten')
ics = gast.hole('?s=ics&id=' + tid)
ok(gast.kopf['Content-Type'].startswith('text/calendar') and all(len(z.encode()) <= 75 for z in gast.roh.split('\r\n')) and 'Käthe' not in ics, 'Kalenderdatei gültig gefaltet, ohne Personendaten')
ok('DTSTART:20270701T090000Z' in php("$_SERVER['SCRIPT_NAME']='/p/index.php'; echo kalenderDatei(['id'=>1,'beginn'=>'2027-07-01 11:00:00','see'=>'S','treffpunkt'=>'','notizen'=>'','abgesagt'=>0]);"), 'Kalenderzeit in UTC, auch Sommerzeit')

# ---------- Absagen ----------
chef.sende('absagen', id=tid, abgesagt=1)
s = gast.hole(); ok('Abgesagt' in s and 'Übungssee' in s, 'Abgesagtes Treffen bleibt sichtbar')
gast.sende('antwort', id=tid, name='Jürgen', antwort='nein'); ok(gast.status == 422, 'Kein Eintragen bei abgesagtem Treffen')
ok('findet wieder statt' in chef.sende('absagen', id=tid, abgesagt=0), 'Absage zurücknehmen')

# ---------- Google-Kalender (Attrappe) ----------
def einer():
    liste = [t for t in termine().values() if t['status'] == 'confirmed']
    assert len(liste) == 1, liste
    return liste[0]
chef.sende('treffen', **{**neu, 'id': tid, 'see': 'Unbestätigt'})
ok(termine() == {}, 'Ohne Bestätigung wird nichts übertragen')
s = chef.sende('kalender', id=tid, eintragen=1); t = einer()
ok('steht im Vereinskalender' in s and t['summary'] == 'Tauchtreffen Unbestätigt' and t['start']['dateTime'].startswith(neu['datum'] + 'T11:00:00+0'), 'Bestätigen legt den Termin an')
ok(re.fullmatch('[0-9a-v]{5,1024}', t['id']) and 's=treffen&id=' + tid in t['description'], 'Termin-Kennung erlaubt, Link enthalten')
ok(not re.search('Käthe|Jürgen|Infos: https', json.dumps(t, ensure_ascii=False)), 'Keine Namen, Kontakte oder Notizen an Google')
chef.sende('treffen', **{**neu, 'id': tid, 'zeit': '12:30'})
ok('T12:30:00' in einer()['start']['dateTime'], 'Änderung kommt im Kalender an')
chef.sende('absagen', id=tid, abgesagt=1); ok(einer()['summary'].startswith('ABGESAGT: '), 'Absage kommt im Kalender an')
chef.sende('absagen', id=tid, abgesagt=0); ok(einer()['summary'].startswith('Tauchtreffen'), 'Zurückgenommene Absage auch')
web('touch /tmp/google-kaputt')
s = chef.sende('treffen', **{**neu, 'id': tid, 'zeit': '13:00'})
ok('nicht aktuell' in s and '13:00 Uhr' in s and 'T12:30' in einer()['start']['dateTime'], 'Google gestört: in der App gespeichert, Hinweis erscheint')
ok('nicht aktuell' not in gast.hole(T), 'Der Hinweis ist nur für Angemeldete')
s = chef.sende('loeschen', id=tid); ok(chef.status == 502 and 'Noch nicht gelöscht' in s and sql(f'SELECT COUNT(*) FROM tp_treffen WHERE id={tid}') == '1', 'Google gestört: Löschen fragt nach')
web('rm /tmp/google-kaputt')
s = chef.sende('kalender', id=tid, eintragen=1); ok('nicht aktuell' not in s and 'T13:00' in einer()['start']['dateTime'], 'Noch einmal übertragen klappt')
chef.sende('kalender', id=tid, eintragen=0); ok(not [t for t in termine().values() if t['status'] == 'confirmed'], 'Aus dem Kalender entfernen')
chef.sende('kalender', id=tid, eintragen=1); einer(); ok(True, 'Entfernten Termin wieder eintragen')

# ---------- Archiv ----------
def anlegen(see, beginn):
    sql(f"INSERT INTO tp_treffen (beginn,see,treffpunkt,art,notizen,kontakt1,kontakt2,ticketlink) VALUES ('{beginn:%Y-%m-%d %H:%M:%S}','{see}','','','','','','')")
    return sql(f"SELECT id FROM tp_treffen WHERE see='{see}'")
anlegen('Laeuftnoch', in_stunden(-3) + timedelta(minutes=2))
alt = anlegen('Geradevorbei', in_stunden(-3) - timedelta(minutes=2))
start, archiv = gast.hole(), gast.hole('?s=archiv')
ok('Laeuftnoch' in start and 'Laeuftnoch' not in archiv, 'Kurz vor Ablauf noch auf der Startseite')
ok('Geradevorbei' in archiv and 'Geradevorbei' not in start, 'Kurz nach Ablauf im Archiv')
gast.sende('antwort', id=alt, name='Jürgen', antwort='ja'); ok(gast.status == 422, 'Kein Eintragen im Archiv')
ok(php("echo archivGrenze(new DateTimeImmutable('2027-01-01 01:00'));") == '2026-12-31 22:00:00', 'Archivgrenze über Mitternacht')

# ---------- Löschfristen ----------
uralt = anlegen('Uralt', datetime.now() - timedelta(days=368))
anlegen('Elfmonate', datetime.now() - timedelta(days=330))
sql(f"INSERT INTO tp_antwort (treffen_id,name,antwort,kommentar,geraet) VALUES ({uralt},'Weg','ja','','x')")
sql("INSERT INTO tp_versuch (art,ip,zeit) VALUES ('alt','x',NOW() - INTERVAL 3 DAY)")
gast.hole(); ok(sql("SELECT COUNT(*) FROM tp_treffen WHERE see='Uralt'") == '1', 'Aufräumen läuft nur einmal am Tag')
sql("UPDATE tp_einstellung SET wert='2000-01-01' WHERE name='aufgeraeumt'"); gast.hole()
ok(sql("SELECT GROUP_CONCAT(see) FROM tp_treffen WHERE see IN ('Uralt','Elfmonate')") == 'Elfmonate' and sql("SELECT COUNT(*) FROM tp_antwort WHERE name='Weg'") == '0', 'Nach 12 Monaten gelöscht, samt Antworten')
ok(sql("SELECT COUNT(*) FROM tp_versuch WHERE art='alt'") == '0', 'Alte Versuche gelöscht')

# ---------- Vorlagen, Löschen, Sonstiges ----------
ok('Baggersee' in chef.sende('vorlage', id=0, see='Baggersee', treffpunkt='', ticketlink='', notizen=''), 'Vorlage anlegen')
ok('Baggersee' not in chef.sende('vorlage_loeschen', id=2), 'Vorlage löschen')
chef.sende('loeschen', id=tid); ok(sql('SELECT COUNT(*) FROM tp_antwort') == '0' and not [t for t in termine().values() if t['status'] == 'confirmed'], 'Löschen entfernt Treffen samt Antworten und Kalendertermin')
gast.hole(T); ok(gast.status == 404, 'Gelöschtes Treffen: 404')
s = Geraet().hole('?s=datenschutz'); ok('[E-MAIL-ADRESSE]' in s and '**' not in s and '<table>' in s, 'Datenschutzhinweis ohne Namen lesbar')
s = a.hole('?s[]=x&id[]=1&ok[]=1'); ok(a.status == 200, 'Unsinnige Parameter führen nicht zu Fehlern')

# ---------- Passwort und Begrenzung ----------
g = Geraet(); g.sende('name', name='Jürgen')
for ck in g.cookies:
    if ck.name == 'tp_name': ck.value = 'S8OkdGhl.' + 'a' * 64
ok('Käthe' not in g.hole(), 'Gefälschtes Namens-Cookie wird ignoriert')
s = a.sende('passwort', setup_code='falsch', passwort='neues-passwort'); ok(a.status == 422, 'Passwort ändern nur mit Setup-Code')
a.sende('passwort', setup_code=CODE, passwort='neues-passwort')
chef.hole('?s=neu'); ok(chef.status == 403, 'Neues Passwort: alte Anmeldung verfällt')
s = gast.hole('?s=name'); ok('value="Jürgen"' in s, 'Gemerkter Name bleibt')
for _ in range(10): a.sende('anmelden', passwort='falsch')
a.sende('anmelden', passwort='neues-passwort'); ok(a.status == 429, 'Passwortversuche sind begrenzt')
tid = anlegen('Begrenzung', in_stunden(48))
sql('DELETE FROM tp_versuch')
for i in range(61): a.sende('antwort', id=tid, name=f'Test {i}', antwort='ja')
ok(a.status == 429 and sql('SELECT COUNT(*) FROM tp_antwort') == '60', 'Eintragen ist begrenzt')

# ---------- Fehler ----------
sql('RENAME TABLE tp_treffen TO tp_weg')
s = a.hole(); ok(a.status == 500 and 'tp_' not in s.replace('tp_treffen_', '') and 'SQL' not in s, 'Datenbankfehler ohne Details')
sql('RENAME TABLE tp_weg TO tp_treffen')
log = subprocess.run(['docker', 'logs', 'planer-test-web'], capture_output=True, text=True).stderr
ok(not re.search(r'PHP (Warning|Notice|Deprecated|Fatal)', log), 'Keine PHP-Warnungen im Log')
ok('– Testverein</title>' in a.hole() and 'alt="Testverein"' in a.roh, 'Vereinsname aus der Config, mit Logo')
web('mv /var/www/html/anderer-ordner/logo.png /tmp/'); a.hole(); ok('logo.png' not in a.roh and '<span>Testverein</span>' in a.roh, 'Ohne Logo steht der Vereinsname im Kopf')
web('mv /tmp/logo.png /var/www/html/anderer-ordner/')
print(f'\nAlle {len(geprueft)} Prüfungen bestanden.')
