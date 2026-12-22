<h1>In den Vereinskalender?</h1>
<p>Soll dieses Treffen in den Google-Kalender des Vereins übernommen werden?</p>
<p><strong><?= e($t['see']) ?></strong><br><?= e(datumLang($t['beginn'])) ?>, <?= e(uhrzeit($t['beginn'])) ?></p>
<p>Übertragen werden See, Zeit, Treffpunkt, Tauchgangsart und der Link zum Treffen. Änderungen und Absagen kommen danach automatisch mit.</p>
<div class="reihe">
  <?= formular('kalender', ['id' => $t['id'], 'eintragen' => 1]) ?><button class="knopf">Ja, übernehmen</button></form>
  <a class="knopf zweit" href="<?= e(url(['s' => 'treffen', 'id' => $t['id']])) ?>">Nein</a>
</div>
