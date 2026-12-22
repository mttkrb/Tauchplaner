<h1>Bist du das?</h1>
<p>Bei <?= e($t['see']) ?> am <?= e(datumLang($t['beginn'])) ?> gibt es schon einen Eintrag von <strong><?= e($name) ?></strong>.</p>
<?= formular('antwort', $versteckt) ?>
  <div class="reihe">
    <button class="knopf" name="bestaetigt" value="ja">Ja, das bin ich</button>
    <button class="knopf zweit" name="bestaetigt" value="nein">Nein, jemand anders</button>
  </div>
</form>
