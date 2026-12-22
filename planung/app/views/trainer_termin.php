<h1 class="balken <?= farbKlasse($t) ?>"><?= e(datumLang($t['datum'])) ?><br>
  <span><?= e($t['bad']) ?>, <?= e(zeitraum($t)) ?></span><?php if ($t['geschlossen']): ?><br><strong>Geschlossen</strong><?php endif ?></h1>
<?php if ($t['notiz'] !== ''): ?>
<p><?= textMitLinks($t['notiz']) ?></p>
<?php endif ?>
<?php if ($t['urlaub']): ?>
<p>Im Urlaub: <?= e(implode(', ', $t['urlaub'])) ?></p>
<?php endif ?>
<?php foreach (AUFGABEN as $aufgabe => $text): $leute = $t['besetzung'][$aufgabe]; ?>
<section>
  <h2><?= e($text) ?><?php if (!$leute && !$t['geschlossen']): ?> <span class="marker rot">Offen</span><?php endif ?></h2>
<?php if ($leute): ?>
  <ul class="namen">
<?php foreach ($leute as $b): ?>
    <li class="mitknopf"><span><strong><?= e($b['name']) ?></strong><?php if (isset($t['urlaub'][$b['trainer_id']])): ?> <em class="marker gelb">Urlaub</em><?php endif ?></span>
      <?= formular('freigeben', ['id' => $t['id'], 'besetzung_id' => $b['id']]) ?><button class="knopf zweit" aria-label="<?= e($b['name']) ?> entfernen">Entfernen</button></form></li>
<?php endforeach ?>
  </ul>
<?php endif ?>
<?php if (!$t['geschlossen']): ?>
<?php if ($ich && !in_array($ich['id'], array_column($leute, 'trainer_id'), true)): ?>
  <?= formular('besetzen', ['id' => $t['id'], 'aufgabe' => $aufgabe]) ?><button class="knopf"><?= $leute ? 'Dazu' : 'Ich übernehme' ?></button></form>
<?php endif ?>
<?php if ($trainer): ?>
  <details>
    <summary><?= $ich ? 'Jemand anderen eintragen' : 'Jemanden eintragen' ?></summary>
    <?= formular('besetzen', ['id' => $t['id'], 'aufgabe' => $aufgabe]) ?>
      <label>Trainer<?php $imUrlaub = $t['urlaub']; require __DIR__ . '/trainer_auswahl.php' ?></label>
      <button class="knopf">Eintragen</button>
    </form>
  </details>
<?php endif ?>
<?php endif ?>
</section>
<?php endforeach ?>
<section>
  <h2>Termin verwalten</h2>
  <p><a class="knopf zweit" href="<?= e(url(['s' => 'termin_aendern', 'id' => $t['id']])) ?>">Ändern oder schließen</a></p>
  <details>
    <summary>Löschen</summary>
    <p>Der Termin verschwindet mit allen Einträgen. Fällt das Training nur aus, markier ihn besser als geschlossen.</p>
    <?= formular('termin_loeschen', ['id' => $t['id']]) ?><button class="knopf rot">Endgültig löschen</button></form>
  </details>
</section>
