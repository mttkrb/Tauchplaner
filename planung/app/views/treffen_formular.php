<h1><?= $w['id'] ? 'Treffen ändern' : 'Neues Treffen' ?></h1>
<?php require __DIR__ . '/fehler.php' ?>
<?php if ($vorlagen): ?>
<p>Vorlage übernehmen:</p>
<div class="reihe">
<?php foreach ($vorlagen as $v): ?>
  <a class="knopf zweit" href="<?= e(url(['s' => 'neu', 'vorlage' => $v['id']])) ?>"><?= e($v['see']) ?></a>
<?php endforeach ?>
</div>
<?php endif ?>
<?= formular('treffen', ['id' => $w['id']]) ?>
  <div class="paar">
    <label>Datum
      <input name="datum" type="date" required value="<?= e($w['datum']) ?>"></label>
    <label>Uhrzeit
      <input name="zeit" type="time" required value="<?= e($w['zeit']) ?>"></label>
  </div>
  <label>See
    <input name="see" required maxlength="100" value="<?= e($w['see']) ?>"></label>
  <label>Treffpunkt
    <input name="treffpunkt" maxlength="200" value="<?= e($w['treffpunkt']) ?>">
    <small>Am besten die Adresse, sie öffnet die Karten-App.</small></label>
  <label>Tauchgangsart
    <input name="art" maxlength="50" value="<?= e($w['art']) ?>">
    <small>Zum Beispiel DTG</small></label>
  <label>Ansprechpartner 1
    <input name="kontakt1" maxlength="100" value="<?= e($w['kontakt1']) ?>"></label>
  <label>Ansprechpartner 2
    <input name="kontakt2" maxlength="100" value="<?= e($w['kontakt2']) ?>"></label>
  <label>Link zum Tauchticket
    <input name="ticketlink" type="url" maxlength="500" value="<?= e($w['ticketlink']) ?>"></label>
  <label>Notizen
    <textarea name="notizen" rows="5" maxlength="2000"><?= "\n" . e($w['notizen']) ?></textarea>
    <small>Sehen alle, die den Link haben. Namen und Telefonnummern gehören zu den Ansprechpartnern.</small></label>
  <button class="knopf">Speichern</button>
</form>
