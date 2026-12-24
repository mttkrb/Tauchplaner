<?php
$offen = !$t['abgesagt'] && !istVorbei($t);
$gruppen = array_fill_keys(array_keys(ANTWORTEN), []);
foreach ($antworten as $a) {
    $gruppen[$a['antwort']][] = $a;
}
$zusagen = count($gruppen['ja']);
$kontakte = array_filter([$t['kontakt1'], $t['kontakt2']], fn($k) => $k !== '');
?>
<p class="wann gross"><?= e(datumLang($t['beginn'])) ?><br><?= e(uhrzeit($t['beginn'])) ?></p>
<h1><?= e($t['see']) ?></h1>
<?php if ($t['abgesagt']): ?>
<p class="hinweis schlecht"><strong>Abgesagt.</strong> Dieses Treffen findet nicht statt.</p>
<?php elseif (!$offen): ?>
<p class="hinweis">Dieses Treffen ist vorbei.</p>
<?php endif ?>
<?php $kalender = istAngemeldet() && kalenderAktiv(); ?>
<?php if ($kalender && $t['kalender'] === KALENDER_VERALTET): ?>
<div class="hinweis warnung" role="alert">
  <p><strong>Der Vereinskalender ist nicht aktuell.</strong> Hier in der App ist alles gespeichert, aber Google hat es nicht angenommen.</p>
  <?= formular('kalender', ['id' => $t['id'], 'eintragen' => 1]) ?><button class="knopf">Noch einmal übertragen</button></form>
</div>
<?php endif ?>

<dl>
<?php if ($t['treffpunkt'] !== ''): ?>
  <dt>Treffpunkt</dt><dd><a class="tipp" href="<?= e(kartenLink($t)) ?>" rel="noopener noreferrer"><?= e($t['treffpunkt']) ?></a></dd>
<?php endif ?>
<?php if ($t['art'] !== ''): ?>
  <dt>Tauchgangsart</dt><dd><?= e($t['art']) ?></dd>
<?php endif ?>
<?php if ($t['ticketlink'] !== ''): ?>
  <dt>Tauchticket</dt><dd><a class="tipp" href="<?= e($t['ticketlink']) ?>" rel="noopener noreferrer">Ticket und Infos</a></dd>
<?php endif ?>
<?php if ($kontakte): ?>
  <dt>Ansprechpartner</dt>
<?php if (darfDetailsSehen()): ?>
<?php foreach ($kontakte as $k): ?>
  <dd><?= e($k) ?></dd>
<?php endforeach ?>
<?php else: ?>
  <dd>Siehst du, sobald du deinen Namen eingegeben hast</dd>
<?php endif ?>
<?php endif ?>
<?php if ($t['notizen'] !== ''): ?>
  <dt>Notizen</dt><dd><?= textMitLinks($t['notizen']) ?></dd>
<?php endif ?>
</dl>

<?php if ($offen || $fehler !== ''): ?>
<section class="feld" id="antwort">
  <h2>Bist du dabei?</h2>
<?php require __DIR__ . '/fehler.php' ?>
<?php if ($offen): ?>
  <?= formular('antwort', ['id' => $t['id']]) ?>
    <label>Dein Name
      <input name="name" required minlength="2" maxlength="50" autocomplete="name" value="<?= e($eingabe['name']) ?>">
      <small>Sehen alle, die den Link haben.</small></label>
    <fieldset class="wahl">
      <legend>Antwort</legend>
<?php foreach (ANTWORTEN as $wert => $text): ?>
      <label class="<?= e($wert) ?>"><input type="radio" name="antwort" value="<?= e($wert) ?>" required<?= $eingabe['antwort'] === $wert ? ' checked' : '' ?>><span><?= e($text) ?></span></label>
<?php endforeach ?>
    </fieldset>
    <label>Kommentar (freiwillig)
      <input name="kommentar" maxlength="200" autocomplete="off" value="<?= e($eingabe['kommentar']) ?>"></label>
    <div class="reihe">
      <button class="knopf"><?= $hatEintrag ? 'Antwort ändern' : 'Antwort speichern' ?></button>
<?php if ($hatEintrag): ?>
      <button class="knopf zweit" name="zurueck" value="1" formnovalidate>Eintrag zurückziehen</button>
<?php endif ?>
    </div>
  </form>
<?php endif ?>
</section>
<?php endif ?>

<section>
  <h2><?= $zusagen ?> dabei</h2>
<?php if ($offen && $zusagen === 1): ?>
  <p class="hinweis warnung"><strong>Bisher nur eine Zusage.</strong> Wir tauchen nie alleine.</p>
<?php endif ?>
<?php if (!$antworten): ?>
  <p>Noch keine Antworten.</p>
<?php else: ?>
<?php foreach ($gruppen as $wert => $liste): if ($liste): ?>
  <h3><?= e(ANTWORTEN[$wert]) ?> (<?= count($liste) ?>)</h3>
  <ul class="namen <?= e($wert) ?>">
<?php foreach ($liste as $a): ?>
    <li><strong><?= e($a['name']) ?></strong><?= $a['kommentar'] !== '' && darfDetailsSehen() ? '<br>' . e($a['kommentar']) : '' ?></li>
<?php endforeach ?>
  </ul>
<?php endif; endforeach ?>
<?php if (!darfDetailsSehen() && array_filter(array_column($antworten, 'kommentar'))): ?>
  <p>Kommentare siehst du, sobald du deinen Namen eingegeben hast.</p>
  <p><a class="knopf zweit" href="<?= e(url(['s' => 'name', 'id' => $t['id']])) ?>">Namen eingeben</a></p>
<?php endif ?>
<?php endif ?>
</section>

<section>
  <h2>Weitersagen</h2>
  <div class="reihe">
    <a class="knopf zweit" href="https://wa.me/?<?= e(http_build_query(['text' => whatsappText($t)], '', '&', PHP_QUERY_RFC3986)) ?>" rel="noopener noreferrer">In WhatsApp teilen</a>
    <a class="knopf zweit" href="<?= e(url(['s' => 'ics', 'id' => $t['id']])) ?>">In den Kalender</a>
  </div>
  <details>
    <summary>Text zum Kopieren</summary>
    <textarea id="wa-text" readonly rows="8" aria-label="WhatsApp-Text"><?= e(whatsappText($t)) ?></textarea>
    <button type="button" class="knopf zweit" data-kopieren="wa-text" hidden>Kopieren</button>
  </details>
</section>

<?php if (istAngemeldet()): ?>
<section>
  <h2>Verwalten</h2>
  <div class="reihe">
    <a class="knopf zweit" href="<?= e(url(['s' => 'bearbeiten', 'id' => $t['id']])) ?>">Ändern</a>
    <a class="knopf zweit" href="<?= e(url(['s' => 'neu', 'kopie' => $t['id']])) ?>">Als Kopie neu anlegen</a>
  </div>
<?php if ($kalender && !$t['kalender']): ?>
  <p><a class="knopf zweit" href="<?= e(url(['s' => 'kalender', 'id' => $t['id']])) ?>">In den Vereinskalender</a></p>
<?php elseif ($kalender): ?>
  <details>
    <summary>Aus dem Vereinskalender entfernen</summary>
    <p>Das Treffen bleibt in der App.</p>
    <?= formular('kalender', ['id' => $t['id'], 'eintragen' => 0]) ?><button class="knopf zweit">Entfernen</button></form>
  </details>
<?php endif ?>
<?php if ($antworten): ?>
  <details>
    <summary>Teilnehmer entfernen</summary>
    <p>Der Eintrag verschwindet samt Kommentar.</p>
    <ul class="namen">
<?php foreach ($antworten as $a): ?>
      <li class="mitknopf"><span><strong><?= e($a['name']) ?></strong><br><?= e(ANTWORTEN[$a['antwort']]) ?></span>
        <?= formular('antwort_loeschen', ['id' => $t['id'], 'antwort_id' => $a['id']]) ?><button class="knopf zweit" aria-label="<?= e($a['name']) ?> entfernen">Entfernen</button></form></li>
<?php endforeach ?>
    </ul>
  </details>
<?php endif ?>
<?php if ($t['abgesagt']): ?>
  <?= formular('absagen', ['id' => $t['id'], 'abgesagt' => 0]) ?><button class="knopf zweit">Findet doch statt</button></form>
<?php else: ?>
  <details>
    <summary>Absagen</summary>
    <p>Das Treffen bleibt sichtbar und wird als abgesagt markiert.</p>
    <?= formular('absagen', ['id' => $t['id'], 'abgesagt' => 1]) ?><button class="knopf rot">Treffen absagen</button></form>
  </details>
<?php endif ?>
  <details>
    <summary>Löschen</summary>
    <p>Das Treffen verschwindet mit allen Antworten. Das lässt sich nicht rückgängig machen.</p>
    <?= formular('loeschen', ['id' => $t['id']]) ?><button class="knopf rot">Endgültig löschen</button></form>
  </details>
</section>
<?php endif ?>
