<ul class="karten">
<?php foreach ($treffen as $t): ?>
  <li class="karte<?= $t['abgesagt'] ? ' abgesagt' : '' ?>">
    <p class="wann"><?= e(datumLang($t['beginn'])) ?><br><?= e(uhrzeit($t['beginn'])) ?></p>
    <h2><a href="<?= e(url(['s' => 'treffen', 'id' => $t['id']])) ?>"><?= e($t['see']) ?></a></h2>
<?php if ($t['abgesagt']): ?>
    <p class="marker rot">Abgesagt</p>
<?php endif ?>
<?php if ($t['art'] !== ''): ?>
    <p><?= e($t['art']) ?></p>
<?php endif ?>
    <p class="stand"><strong><?= (int) $t['ja'] ?> dabei</strong><?= $t['vielleicht'] > 0 ? ', ' . (int) $t['vielleicht'] . ' vielleicht' : '' ?></p>
<?php if (!$t['abgesagt'] && !istVorbei($t) && (int) $t['ja'] === 1): ?>
    <p class="marker gelb">Erst eine Zusage, es fehlt noch jemand</p>
<?php endif ?>
<?php if ($t['meine'] !== null): ?>
    <p class="marker blau">Deine Antwort: <?= e(ANTWORTEN[$t['meine']]) ?></p>
<?php endif ?>
  </li>
<?php endforeach ?>
</ul>
