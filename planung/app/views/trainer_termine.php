<h1><?= $archiv ? 'Vergangene Termine' : 'Nächste Termine' ?></h1>
<?php if (!$archiv && !$trainer): ?>
<p class="hinweis">Die Trainerliste ist noch leer. <a href="<?= e(url(['s' => 'trainer'])) ?>">Trainer anlegen</a></p>
<?php elseif (!$archiv && !$ich): ?>
<div class="feld wer">
  <?= formular('ich') ?>
    <label>Wer bist du?<?php require __DIR__ . '/trainer_auswahl.php' ?></label>
    <button class="knopf">Merken</button>
  </form>
</div>
<?php elseif (!$archiv): ?>
<?= formular('ich', ['trainer_id' => 0]) ?><p>Du bist <strong><?= e($ich['name']) ?></strong>. <button class="alslink dunkel">Ändern</button></p></form>
<?php endif ?>
<?php if ($termine): ?>
<div class="umschalter"><?= formular('ansicht', ['seite' => $nr] + ($liste ? [] : ['liste' => 1]) + ($archiv ? ['archiv' => 1] : [])) ?><button class="knopf zweit"><?= $liste ? 'Als Karten anzeigen' : 'Als Liste anzeigen' ?></button></form></div>
<?php else: ?>
<p><?= $archiv ? 'Hier gibt es keine vergangenen Termine.' : 'Hier gibt es keine Termine.' ?></p>
<?php if (!$archiv): ?>
<p><a class="knopf" href="<?= e(url(['s' => 'zeiten'])) ?>">Termine erzeugen</a></p>
<?php endif ?>
<?php endif ?>
<div<?= $archiv ? '' : ' data-aktuell' ?>>
<?php foreach ($termine as $t): ?>
<article class="termin" id="t<?= $t['id'] ?>">
  <h2 class="balken <?= farbKlasse($t) ?>"><a href="<?= e(url(['s' => 'termin', 'id' => $t['id']])) ?>"><?= e(datumLang($t['datum'])) ?><br>
    <span><?= e($t['bad']) ?>, <?= e(zeitraum($t)) ?></span><?php if ($t['geschlossen']): ?><br><strong>Geschlossen</strong><?php endif ?></a></h2>
<?php if ($t['notiz'] !== ''): ?>
  <p><?= textMitLinks($t['notiz']) ?></p>
<?php endif ?>
<?php if (!$t['geschlossen']): ?>
  <ul class="aufgaben">
<?php foreach (AUFGABEN as $aufgabe => $text): $leute = $t['besetzung'][$aufgabe]; ?>
    <li>
      <div class="wer-macht"><span class="aufgabe"><?= e($text) ?></span>
<?php if (!$leute): ?>
        <span class="marker <?= $archiv ? 'blau' : 'rot' ?>"><?= $archiv ? 'Nicht besetzt' : 'Offen' ?></span>
<?php endif ?>
<?php foreach ($leute as $b): ?>
        <span class="person"><?= e($b['name']) ?><?php if (isset($t['urlaub'][$b['trainer_id']])): ?> <em class="marker gelb">Urlaub</em><?php endif ?></span>
<?php endforeach ?>
      </div>
<?php $meins = $ich ? array_column($leute, 'id', 'trainer_id')[$ich['id']] ?? 0 : 0; ?>
<?php if (!$archiv && $meins): ?>
      <?= formular('freigeben', ['id' => $t['id'], 'besetzung_id' => $meins, 'seite' => $nr]) ?><button class="knopf zweit" aria-label="Austragen bei <?= e($text) ?>">Austragen</button></form>
<?php elseif (!$archiv && $ich && $leute): ?>
      <div class="knoepfe">
        <?= formular('abloesen', ['id' => $t['id'], 'aufgabe' => $aufgabe, 'seite' => $nr]) ?><button class="knopf zweit" aria-label="Ablösen bei <?= e($text) ?>">Ablösen</button></form>
        <?= formular('besetzen', ['id' => $t['id'], 'aufgabe' => $aufgabe, 'seite' => $nr]) ?><button class="knopf zweit" aria-label="Dazu eintragen bei <?= e($text) ?>">Dazu</button></form>
      </div>
<?php elseif (!$archiv && $ich): ?>
      <?= formular('besetzen', ['id' => $t['id'], 'aufgabe' => $aufgabe, 'seite' => $nr]) ?><button class="knopf zweit" aria-label="Ich übernehme <?= e($text) ?>">Ich übernehme</button></form>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
<?php if ($t['urlaub']): ?>
  <p class="leise">Im Urlaub: <?= e(implode(', ', $t['urlaub'])) ?></p>
<?php endif ?>
<?php endif ?>
</article>
<?php endforeach ?>
</div>
<div class="reihe">
<?php $s = $archiv ? 'training_archiv' : 'training'; ?>
<?php if ($nr > 1): ?>
  <a class="knopf zweit" href="<?= e(url(['s' => $s, 'seite' => $nr - 1])) ?>">Zurück</a>
<?php endif ?>
<?php if ($mehr): ?>
  <a class="knopf zweit" href="<?= e(url(['s' => $s, 'seite' => $nr + 1])) ?>">Weitere Termine</a>
<?php endif ?>
</div>
