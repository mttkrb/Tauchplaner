<h1>Trainings aus Google</h1>
<?php require __DIR__ . '/fehler.php' ?>
<p>Sucht im Google-Kalender des Vereins alle Termine mit „Training“ im Titel. Im Google-Kalender ändert sich nichts.</p>
<form method="get" action="<?= e(url()) ?>">
  <input type="hidden" name="s" value="kalenderimport">
  <div class="paar gleich">
    <label>Erster Tag
      <input name="von" type="date" required value="<?= e($von) ?>"></label>
    <label>Letzter Tag
      <input name="bis" type="date" required value="<?= e($bis) ?>"></label>
  </div>
  <button class="knopf<?= $trainings ? ' zweit' : '' ?>">Trainings suchen</button>
</form>
<?php if ($trainings === []): ?>
<p class="hinweis">Keine neuen Trainings gefunden. Vorhandene Termine zeigt die Suche nicht noch einmal an.</p>
<?php elseif ($trainings): ?>
<section>
  <h2><?= count($trainings) ?> neue Trainings</h2>
  <?= formular('kalenderimport', ['von' => $von, 'bis' => $bis]) ?>
    <ul class="namen">
<?php foreach ($trainings as $t): ?>
      <li><label class="haken"><input type="checkbox" name="termine[]" value="<?= e($t['id']) ?>"<?= $t['konflikt'] ? '' : ' checked' ?>>
        <span><?= e(datumLang($t['datum'])) ?><br><small><?= e($t['bad']) ?>, <?= e(zeitraum($t)) ?><?= $t['notiz'] !== '' ? '<br>' . e($t['notiz']) : '' ?></small>
<?php if ($t['konflikt']): ?>
          <em class="marker gelb">Zur selben Zeit gibt es schon einen Termin</em>
<?php endif ?>
        </span></label></li>
<?php endforeach ?>
    </ul>
    <button class="knopf">Ausgewählte übernehmen</button>
  </form>
</section>
<?php endif ?>
