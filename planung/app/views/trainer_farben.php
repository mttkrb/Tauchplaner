<h1>Farben</h1>
<?php require __DIR__ . '/fehler.php' ?>
<p>Hintergrund der Termine. Die Schrift wird von selbst schwarz oder weiß.</p>
<?= formular('farben') ?>
<?php foreach ($farben as $name => $farbe): ?>
  <label class="farbwahl"><input type="color" name="<?= e($name) ?>" value="<?= e(strtolower($farbe)) ?>">
    <span class="balken <?= e($name) ?>"><?= e($name === 'farbe_zu' ? 'Geschlossen' : WOCHENTAGE[(int) substr($name, 6)]) ?></span></label>
<?php endforeach ?>
  <button class="knopf">Speichern</button>
</form>
