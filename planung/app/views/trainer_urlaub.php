<h1>Urlaub</h1>
<?php require __DIR__ . '/fehler.php' ?>
<?php if ($trainer): ?>
<?= formular('urlaub') ?>
  <label>Trainer<?php $gewaehlt = $w['trainer_id']; require __DIR__ . '/trainer_auswahl.php' ?></label>
  <div class="paar gleich">
    <label>Erster Tag
      <input name="von" type="date" required value="<?= e($w['von']) ?>"></label>
    <label>Letzter Tag
      <input name="bis" type="date" required value="<?= e($w['bis']) ?>"></label>
  </div>
  <button class="knopf">Urlaub eintragen</button>
</form>
<?php else: ?>
<p>Leg zuerst in der <a href="<?= e(url(['s' => 'trainer'])) ?>">Trainerliste</a> Namen an.</p>
<?php endif ?>
<section>
  <h2>Eingetragen</h2>
<?php if (!$urlaube): ?>
  <p>Gerade ist kein Urlaub eingetragen.</p>
<?php endif ?>
  <ul class="namen">
<?php foreach ($urlaube as $u): ?>
    <li class="mitknopf"><span><strong><?= e($u['name']) ?></strong><br><?= e(datumKurz($u['von'])) ?> bis <?= e(datumKurz($u['bis'])) ?></span>
      <?= formular('urlaub_loeschen', ['id' => $u['id']]) ?><button class="knopf zweit" aria-label="Urlaub von <?= e($u['name']) ?> entfernen">Entfernen</button></form></li>
<?php endforeach ?>
  </ul>
</section>
