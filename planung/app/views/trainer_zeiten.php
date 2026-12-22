<h1>Trainingszeiten</h1>
<?php require __DIR__ . '/fehler.php' ?>
<ul class="liste">
<?php foreach ($zeiten as $z): ?>
  <li><a class="tipp" href="<?= e(url(['s' => 'zeit', 'id' => $z['id']])) ?>"><span><strong><?= e(WOCHENTAGE[$z['wochentag']]) ?></strong>, <?= e($z['bad']) ?>, <?= e(zeitraum($z)) ?><br>
    ab <?= e(datumKurz($z['gueltig_von'])) ?><?= $z['gueltig_bis'] ? ' bis ' . e(datumKurz($z['gueltig_bis'])) : '' ?></span></a></li>
<?php endforeach ?>
</ul>
<p><a class="knopf<?= $zeiten ? ' zweit' : '' ?>" href="<?= e(url(['s' => 'zeit'])) ?>">Neue Trainingszeit</a></p>
<?php if ($zeiten): ?>
<section class="feld">
  <h2>Termine erzeugen</h2>
  <p>Aus den Trainingszeiten entstehen einzelne Termine. Vorhandene Termine bleiben unverändert.</p>
  <?= formular('serie') ?>
    <div class="paar gleich">
      <label>Erster Tag
        <input name="von" type="date" required value="<?= e($w['von']) ?>"></label>
      <label>Letzter Tag
        <input name="bis" type="date" required value="<?= e($w['bis']) ?>"></label>
    </div>
    <button class="knopf">Termine erzeugen</button>
  </form>
</section>
<?php endif ?>
