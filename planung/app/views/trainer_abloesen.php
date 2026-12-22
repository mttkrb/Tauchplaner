<h1>Wen löst du ab?</h1>
<p><strong><?= e(AUFGABEN[$aufgabe]) ?></strong> am <?= e(datumLang($t['datum'])) ?>, <?= e($t['bad']) ?>, <?= e(zeitraum($t)) ?></p>
<p>Die Person wird ausgetragen, und du stehst dort. Die App sagt ihr nicht Bescheid.</p>
<?php foreach ($t['besetzung'][$aufgabe] as $b): ?>
<?= formular('abloesen', ['id' => $t['id'], 'aufgabe' => $aufgabe, 'besetzung_id' => $b['id'], 'seite' => $nr]) ?><p><button class="knopf"><?= e($b['name']) ?> ablösen</button></p></form>
<?php endforeach ?>
<p><a class="knopf zweit" href="<?= e(url(['s' => 'training', 'seite' => $nr]) . '#t' . $t['id']) ?>">Abbrechen</a></p>
