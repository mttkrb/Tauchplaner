"""Prüft die Trainerplanung. Läuft in test.sh nach test.py, dort wird die App eingerichtet."""
import json, re, subprocess
from datetime import date, datetime, timedelta
from hilfen import *
from hilfen import geprueft

heute = date.today()
tag = lambda n: (heute + timedelta(days=n)).isoformat()
kurz = lambda n: (heute + timedelta(days=n)).strftime('%d.%m.%Y')
zaehle = lambda tabelle, wo='1': int(sql(f'SELECT COUNT(*) FROM {tabelle} WHERE {wo}'))
sql('DELETE FROM tp_versuch')

# ---------- Migration ----------
sql("DROP TABLE tp_besetzung, tp_urlaub, tp_termin, tp_trainingszeit, tp_trainer; DELETE FROM tp_einstellung WHERE name IN ('schema', 'trainer_hash')")
vorher = zaehle('tp_treffen')
g = Geraet(); g.hole()
ok(g.status == 200 and zaehle('tp_trainer') == 0 and zaehle('tp_treffen') == vorher, 'Alte Datenbank wird beim ersten Aufruf erweitert, Treffen bleiben')
s = g.hole('?s=training'); ok(g.status == 403 and 'noch nicht festgelegt' in s, 'Ohne festgelegtes Trainer-Passwort kommt niemand hinein')
g.sende('anmelden', bereich='trainer', passwort='x'); ok(g.status == 403, 'Leerer Hash lässt sich nicht erraten')
g.sende('passwort', bereich='trainer', setup_code=CODE, passwort='neues-passwort'); ok(g.status == 422, 'Gleiches Passwort wie bei den Treffen wird abgelehnt')
g.sende('passwort', bereich='trainer', setup_code=CODE, passwort=TRAINER_PW); ok(g.status == 200, 'Trainer-Passwort mit Setup-Code festlegen')

# ---------- Rechte ----------
SEITEN = ['training', 'training_archiv', 'verwalten', 'termin&id=1', 'termin_neu', 'termin_aendern&id=1', 'urlaub', 'trainer', 'trainer_aendern&id=1', 'zeiten', 'zeit', 'farben', 'farbstil', 'csv', 'kalenderimport']
AKTIONEN = ['ich', 'ansicht', 'besetzen', 'abloesen', 'freigeben', 'termin', 'termin_loeschen', 'urlaub', 'urlaub_loeschen', 'trainer', 'trainer_loeschen', 'zeit', 'zeit_loeschen', 'serie', 'farben', 'kalenderimport']
quelle = open('../planung/app/training.php', encoding='utf-8').read()
liste = lambda name: re.findall(r"'(\w+)'", re.search(name + r' = \[(.*?)\];', quelle, re.S).group(1))
ok(sorted(liste('SEITEN_TRAINER')) == sorted(s.split('&')[0] for s in SEITEN) and sorted(liste('AKTIONEN_TRAINER')) == sorted(AKTIONEN), 'Der Rechtetest kennt alle Seiten und Aktionen')
ok(all(f'function aktion_{a}(' in quelle for a in AKTIONEN) and all(f in AKTIONEN for f in re.findall(r'function aktion_(\w+)\(', quelle)), 'Jede Aktion ist geschützt')
treffenchef = Geraet(); treffenchef.sende('anmelden', passwort='neues-passwort')
for wer, name in ((g, 'ohne Passwort'), (treffenchef, 'mit Treffen-Passwort')):
    ok(all((wer.hole('?s=' + s), wer.status)[1] == 403 for s in SEITEN), f'Trainerseiten {name} gesperrt')
    ok(all((wer.sende(a, name='Eindringling', id=1), wer.status)[1] == 403 for a in AKTIONEN) and zaehle('tp_trainer') == 0, f'Traineraktionen {name} gesperrt')
t = Geraet()
ok('Trainerliste ist noch leer' in t.sende('anmelden', bereich='trainer', passwort=TRAINER_PW), 'Anmelden mit Trainer-Passwort')
t.hole('?s=neu'); ok(t.status == 403, 'Trainer-Passwort gilt nicht für die Treffen')

# ---------- Trainerliste ----------
for n in ('Änne Beispiel', 'Björn <i>Muster</i>', 'Cem Probe'): t.sende('trainer', name=n)
s = t.hole('?s=trainer'); ok('Björn <i>Muster</i>' in s and '<i>Muster' not in t.roh, 'Trainer anlegen, Namen escapt')
t.sende('trainer', name='cem probe'); ok(t.status == 422 and zaehle('tp_trainer') == 3, 'Doppelter Name wird abgelehnt')
A, B, C = sql('SELECT id FROM tp_trainer ORDER BY id').split()

# ---------- Trainingszeiten und Serie ----------
wt = (heute + timedelta(days=7)).isoweekday()
zeit = dict(id=0, wochentag=wt, bad='Südbad', von='20:00', bis='21:15', gueltig_von=tag(0), gueltig_bis=tag(21))
t.sende('zeit', **{**zeit, 'bis': '19:00'}); ok(t.status == 422, 'Ende vor Beginn wird abgelehnt')
t.sende('zeit', **{**zeit, 'gueltig_bis': tag(-1)}); ok(t.status == 422, 'Gültigkeit rückwärts wird abgelehnt')
ok('20:00–21:15' in t.sende('zeit', **zeit), 'Trainingszeit anlegen')
t.sende('zeit', **{**zeit, 'von': '19:00', 'bis': '20:00', 'gueltig_von': tag(22), 'gueltig_bis': ''})
s = t.sende('serie', von=tag(1), bis=tag(35))
ok('Neu angelegte Termine: 5' in s and sql("SELECT GROUP_CONCAT(TIME_FORMAT(von,'%H') ORDER BY datum) FROM tp_termin") == '20,20,20,19,19', 'Serie beachtet Wochentag und beide Zeiträume')
erster = sql('SELECT MIN(id) FROM tp_termin')
sql(f"UPDATE tp_termin SET von='20:30' WHERE id={erster}")
ok('Neu angelegte Termine: 0' in t.sende('serie', von=tag(1), bis=tag(35)), 'Zweites Erzeugen legt nichts doppelt an, auch nicht bei geänderter Uhrzeit')
for v, b in ((tag(5), tag(1)), (tag(-1), tag(5)), (tag(1), tag(400)), ('2027-02-30', '2027-03-01')):
    t.sende('serie', von=v, bis=b); assert t.status == 422, (v, b)
ok(True, 'Ungültige Zeiträume werden abgelehnt')

# ---------- Besetzung ----------
s = t.hole('?s=training'); ok(s.count('>Offen<') == 15 and 'Ich übernehme' not in s and 'Wer bist du?' in s, 'Offene Aufgaben fallen auf, erst Namen wählen')
s = t.sende('ich', trainer_id=A); ok('Du bist <strong>Änne Beispiel' in s and s.count('Ich übernehme</button>') == 15, 'Trainer auf dem Gerät gemerkt')
s = t.sende('besetzen', id=erster, aufgabe='geraet', seite=1)
ok(s.count('>Offen<') == 14 and s.count('Ich übernehme</button>') == 14 and 'Eingetragen.' in s, '„Ich übernehme“ aus der Liste')
t.sende('besetzen', id=erster, aufgabe='geraet'); ok(zaehle('tp_besetzung') == 1, 'Doppelt antippen trägt nur einmal ein')
s = t.sende('besetzen', id=erster, aufgabe='geraet', trainer_id=B); ok('Änne Beispiel' in s and 'Björn' in s, 'Mehrere Personen je Aufgabe, auch andere eintragen')
ok(s.count('Austragen</button>') == 0 and t.hole('?s=training').count('Austragen</button>') == 1, '„Austragen“ nur beim eigenen Eintrag')
meins = re.search(r'name="besetzung_id" value="(\d+)"', t.roh).group(1)
s = t.sende('freigeben', id=erster, besetzung_id=meins, seite=1)
ok('s=training&seite=1' in t.url and s.count('Ich übernehme</button>') == 14 and sql('SELECT GROUP_CONCAT(trainer_id) FROM tp_besetzung') == B, 'Austragen aus der Übersicht, andere Einträge bleiben')
t.sende('besetzen', id=erster, aufgabe='geraet', trainer_id=C)
wer = lambda: sql(f"SELECT GROUP_CONCAT(trainer_id ORDER BY trainer_id) FROM tp_besetzung WHERE termin_id={erster} AND aufgabe='geraet'")
s = t.hole('?s=training'); ok(s.count('>Ablösen</button>') == 1 and s.count('>Dazu</button>') == 1 and s.count('Ich übernehme</button>') == 14, 'Bei besetzter Aufgabe stehen „Ablösen“ und „Dazu“')
s = t.sende('abloesen', id=erster, aufgabe='geraet', seite=1)
ok('Wen löst du ab?' in s and 'Björn <i>Muster</i> ablösen' in s and 'Cem Probe ablösen' in s and wer() == f'{B},{C}', 'Ablösen fragt erst nach')
weg = sql(f'SELECT id FROM tp_besetzung WHERE trainer_id={B}')
s = t.sende('abloesen', id=erster, aufgabe='geraet', besetzung_id=weg, seite=1); ok(wer() == f'{A},{C}' and 's=training&seite=1' in t.url, 'Ablösen ersetzt nur die bestätigte Person')
t.sende('abloesen', id=erster, aufgabe='geraet', besetzung_id=weg); ok(wer() == f'{A},{C}', 'Zweimal abgeschickt ändert nichts mehr')
andere = sql(f'SELECT id FROM tp_besetzung WHERE trainer_id={C}')
t.sende('abloesen', id=erster, aufgabe='apnoe', besetzung_id=andere); ok(wer() == f'{A},{C}', 'Ablösen entfernt niemanden aus einer anderen Aufgabe')
sql(f"DELETE FROM tp_besetzung WHERE trainer_id={C} OR aufgabe='apnoe'")
t.sende('besetzen', id=erster, aufgabe='geraet', trainer_id=B)
t.sende('besetzen', id=erster, aufgabe='quatsch', trainer_id=B); ok(t.status == 422, 'Unbekannte Aufgabe wird abgelehnt')
bid = sql(f'SELECT id FROM tp_besetzung WHERE trainer_id={B}')
t.sende('freigeben', id=erster, besetzung_id=bid); ok(zaehle('tp_besetzung') == 1, 'Eintrag entfernen')

s = t.sende('ansicht', liste=1, seite=1); ok('<body class="breit">' in s and 'Als Karten anzeigen' in s and 'class="breit"' in t.hole('?s=training_archiv'), 'Listenansicht einschalten, das Gerät merkt sie sich')
ok('class="breit"' not in t.hole('?s=urlaub') and 'class="breit"' not in Geraet().hole(), 'Listenansicht gilt nur für die Termine')
ok('class="breit"' not in t.sende('ansicht', seite=1) and 'Als Liste anzeigen' in t.hole('?s=training'), 'Zurück zu den Karten')

ok('<div data-aktuell>' in t.hole('?s=training') and "connect-src 'self'" in t.kopf['Content-Security-Policy'] and 'data-aktuell' not in t.hole('?s=training_archiv'), 'Übersicht darf sich selbst aktualisieren, das Archiv nicht')

# ---------- Urlaub ----------
datum = sql(f'SELECT datum FROM tp_termin WHERE id={erster}')
t.sende('urlaub', trainer_id=A, von=datum, bis=datum); t.sende('urlaub', trainer_id=C, von=tag(0), bis=datum)
s = t.hole('?s=training')
ok(s.count('Im Urlaub: ') == 1 and 'Im Urlaub: Änne Beispiel, Cem Probe' in s and s.count('>Urlaub<') == 2, 'Urlaub nur am betroffenen Termin, auch am ersten und letzten Tag')
t.sende('urlaub', trainer_id=A, von=tag(5), bis=tag(4)); ok(t.status == 422, 'Urlaub rückwärts wird abgelehnt')
t.sende('urlaub_loeschen', id=sql(f'SELECT id FROM tp_urlaub WHERE trainer_id={C}')); ok('Cem Probe' not in t.hole('?s=termin&id=' + erster).split('Im Urlaub')[1][:60], 'Urlaub entfernen')

# ---------- Termine ----------
termin = dict(id=erster, datum=datum, bad='Südbad', von='20:30', bis='21:15', notiz='Bahn 3 & 4')
s = t.sende('termin', **termin, geschlossen=1); ok('Geschlossen' in s and 'farbe_zu' in s and 'farbe_%d' % wt not in s, 'Geschlossen hat Vorrang vor der Tagesfarbe und steht als Text da')
t.sende('besetzen', id=erster, aufgabe='apnoe', trainer_id=B); ok(t.status == 422, 'Kein Eintragen bei geschlossenem Termin')
ok('Änne Beispiel' in t.sende('termin', **termin), 'Wieder öffnen, Einträge bleiben erhalten')
t.sende('termin', **{**termin, 'id': 0}); ok(t.status == 422, 'Doppelter Termin wird abgelehnt')
gestern = dict(id=0, datum=tag(-1), bad='Altbad', von='10:00', bis='11:00', notiz='')
t.sende('termin', **gestern)
ok('Altbad' not in t.hole('?s=training') and 'Altbad' in t.hole('?s=training_archiv'), 'Vergangene Termine stehen im Archiv')
for i in range(20): sql(f"INSERT INTO tp_termin (datum,bad,von,bis,notiz) VALUES ('{tag(100 + i)}','Bad','10:00','11:00','')")
ok('Weitere Termine' in t.hole('?s=training') and tag(119)[:4] in t.hole('?s=training&seite=2') and 'Weitere Termine' not in t.hole('?s=training&seite=2'), 'Blättern')

# ---------- Umbenennen, deaktivieren, löschen ----------
t.sende('trainer', id=A, name='Änne Neu', aktiv=1); ok('Änne Neu' in t.hole('?s=termin&id=' + erster), 'Umbenennen wirkt überall')
t.sende('trainer', id=A, name='Änne Neu')
s = t.hole('?s=termin&id=' + erster); ok('<strong>Änne Neu' in s and '>Änne Neu</option>' not in s, 'Deaktivierte bleiben stehen, sind aber nicht wählbar')
t.sende('besetzen', id=erster, aufgabe='kiju', trainer_id=A); ok(t.status == 422, 'Deaktivierte lassen sich nicht eintragen')
t.sende('trainer_loeschen', id=A); ok(zaehle('tp_besetzung') == 0 and zaehle('tp_urlaub') == 0 and zaehle('tp_termin') == 26, 'Löschen entfernt Einträge und Urlaube, nicht die Termine')

# ---------- Farben ----------
css = t.hole('?s=farbstil'); ok(t.kopf['Content-Type'].startswith('text/css') and '.farbe_1 { background: #92D050; color: #000000; }' in css and '.farbe_zu { background: #FF0000; color: #000000; }' in css, 'Startfarben aus Excel mit dunkler Schrift')
f = {f'farbe_{x}': '#d9d9d9' for x in '1234567'}
t.sende('farben', **f, farbe_zu='#660000'); ok('.farbe_zu { background: #660000; color: #FFFFFF; }' in t.hole('?s=farbstil'), 'Farbe ändern, helle Schrift auf dunklem Grund')
t.sende('farben', **f, farbe_zu='red;}body{display:none'); ok(t.status == 422 and '#660000' in t.hole('?s=farbstil'), 'Nur #RRGGBB wird angenommen')
ok('style=' not in t.hole('?s=training') and "style-src 'self';" in t.kopf['Content-Security-Policy'], 'Keine Inline-Styles')

# ---------- CSV ----------
sql(f"UPDATE tp_termin SET notiz='=1+1' WHERE id={erster}")
t.sende('besetzen', id=erster, aufgabe='kiju', trainer_id=C)
csv = t.hole('?s=csv')
ok(csv.startswith('\ufeffDatum;Wochentag;Bad') and "'=1+1" in csv and 'Cem Probe' in csv and 'Südbad' in csv, 'CSV mit Umlauten, Formeln entschärft')

# ---------- Übernahme aus Google (Attrappe) ----------
def g_termin(id, titel, ort, n, von, bis):
    return {'id': id, 'summary': titel, 'location': ort, 'start': {'dateTime': f'{tag(n)}T{von}:00Z'}, 'end': {'dateTime': f'{tag(n)}T{bis}:00Z'}}
im_sommer = lambda n: datetime.fromisoformat(tag(n) + 'T12:00').astimezone().utcoffset() == timedelta(hours=2)
def uhr(n, h): return f'{int(h[:2]) + (2 if im_sommer(n) else 1):02}{h[2:]}'
liste_g = [g_termin('a1', 'Training Hallenbad Ost', 'Ostweg 1', 200, '14:00', '15:30'), g_termin('a2', 'Kindertraining', 'Ostweg 1', 200, '13:00', '14:00'), g_termin('b2', 'Samstagstraining', 'Ostweg 1, 50000 Stadt', 201, '14:00', '15:30'),
           g_termin('c3', 'Zahnarzt privat', '', 202, '14:00', '15:30'), g_termin('d4', 'Training Westbad', '', 203, '14:00', '15:30'), g_termin('d5', 'Training Westbad', '', 203, '16:00', '17:00'),
           {'id': 'e5', 'summary': 'Trainingslager', 'start': {'date': tag(204)}, 'end': {'date': tag(205)}}]
liste_g.sort(key=lambda g: g['start'].get('dateTime') or g['start']['date'])  # wie Google
subprocess.run(['docker', 'exec', '-i', 'planer-test-web', 'sh', '-c', 'cat > /tmp/trainings.json; chmod 644 /tmp/trainings.json'], input=json.dumps(liste_g), text=True, check=True)
suche = f'?s=kalenderimport&von={tag(190)}&bis={tag(230)}'
vorher = zaehle('tp_termin')
s = t.hole(suche)
ok('4 neue Trainings' in s and s.count(' checked') == 4 and 'Trainingslager' not in s and zaehle('tp_termin') == vorher, 'Vorschau findet auch „Samstagstraining“, legt noch nichts an')
ok('Zahnarzt' not in s, 'Andere Termine aus dem Kalender erscheinen nicht')
ok(f'Hallenbad Ost, {uhr(200, "13:00")}–{uhr(200, "15:30")}' in s and f'Kindertraining {uhr(200, "13:00")}–{uhr(200, "14:00")}' in s, 'Direkt aufeinanderfolgende Trainings werden ein Termin, in Ortszeit')
ok(s.count('Westbad, ') == 2, 'Trainings mit Pause dazwischen bleiben getrennt')
s = t.sende('kalenderimport', von=tag(190), bis=tag(230), **{'termine[]': 'b2'})
s2 = t.sende('kalenderimport', von=tag(190), bis=tag(230), **{'termine[]': 'a2+a1'}); ok('Neu angelegte Termine: 1' in s2 and zaehle('tp_termin', f"datum='{tag(200)}'") == 1, 'Zusammengefasster Termin wird übernommen')
ok('Neu angelegte Termine: 1' in s and sql(f"SELECT CONCAT(bad,'|',notiz) FROM tp_termin WHERE datum='{tag(201)}'") == 'Hallenbad Ost|Samstagstraining', 'Nur Ausgewähltes, Bad vom selben Ort, Titel als Notiz')
sql(f"INSERT INTO tp_termin (datum,bad,von,bis,notiz) VALUES ('{tag(203)}','Anderes Bad','08:00','20:00','')")
s = t.hole(suche); ok('2 neue Trainings' in s and s.count(' checked') == 0 and 'gibt es schon einen Termin' in s, 'Vorhandene fehlen, Überschneidung ist nicht vorausgewählt')
subprocess.run(['docker', 'exec', 'planer-test-web', 'touch', '/tmp/google-kaputt'], check=True)
s = t.hole(suche); ok(t.status == 422 and 'nicht erreichbar' in s, 'Google gestört: verständliche Meldung')
subprocess.run(['docker', 'exec', 'planer-test-web', 'rm', '/tmp/google-kaputt'], check=True)

# ---------- Trennung, Fristen, Begrenzung ----------
s = Geraet().hole(); ok('Cem' not in s and 'Südbad' not in s, 'Startseite verrät nichts aus dem Trainerbereich')
sql(f"INSERT INTO tp_termin (datum,bad,von,bis,notiz) VALUES ('{tag(-368)}','Uralt','10:00','11:00','')")
sql(f"INSERT INTO tp_urlaub (trainer_id,von,bis) VALUES ({C},'{tag(-100)}','{tag(-95)}'),({C},'{tag(-100)}','{tag(-80)}')")
sql("UPDATE tp_einstellung SET wert='2000-01-01' WHERE name='aufgeraeumt'"); t.hole()
ok(zaehle('tp_termin', "bad='Uralt'") == 0 and zaehle('tp_urlaub') == 1, 'Löschfristen für Termine und Urlaube')
x = Geraet()
for _ in range(10): x.sende('anmelden', bereich='trainer', passwort='falsch')
x.sende('anmelden', passwort='neues-passwort'); assert x.status == 200
x.sende('anmelden', bereich='trainer', passwort=TRAINER_PW); ok(x.status == 429, 'Anmeldung bei den Treffen hebt die Trainer-Sperre nicht auf')
sql('DELETE FROM tp_versuch')
x.sende('passwort', bereich='trainer', setup_code=CODE, passwort='anderes-trainer')
t.hole('?s=training'); treffenchef.hole('?s=neu')
ok(t.status == 403 and treffenchef.status == 200, 'Neues Trainer-Passwort: nur Trainer müssen sich neu anmelden')
log = subprocess.run(['docker', 'logs', 'planer-test-web'], capture_output=True, text=True).stderr
ok(not re.search(r'PHP (Warning|Notice|Deprecated|Fatal)', log), 'Keine PHP-Warnungen im Log')
print(f'\nTrainerplanung: Alle {len(geprueft)} Prüfungen bestanden.')
