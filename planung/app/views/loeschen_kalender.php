<h1>Noch nicht gelöscht</h1>
<p class="hinweis schlecht" role="alert">Google ist gerade nicht erreichbar. Das Treffen steht noch im Vereinskalender und hier in der App.</p>
<p>Versuch es später noch einmal. Oder lösch es nur hier und entfern den Termin im Google-Kalender von Hand.</p>
<div class="reihe">
  <a class="knopf" href="<?= e(url(['s' => 'treffen', 'id' => $t['id']])) ?>">Zurück zum Treffen</a>
  <?= formular('loeschen', ['id' => $t['id'], 'trotzdem' => 1]) ?><button class="knopf rot">Nur hier löschen</button></form>
</div>
