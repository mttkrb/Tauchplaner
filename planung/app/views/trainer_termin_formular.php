<h1><?= $w['id'] ? 'Termin ändern' : 'Neuer Termin' ?></h1>
<?php require __DIR__ . '/fehler.php' ?>
<?= formular('termin', ['id' => $w['id']]) ?>
  <label>Datum
    <input name="datum" type="date" required value="<?= e($w['datum']) ?>"></label>
  <label>Bad
    <input name="bad" required maxlength="100" list="baeder" value="<?= e($w['bad']) ?>"></label>
  <div class="paar gleich">
    <label>Von
      <input name="von" type="time" required value="<?= e(substr($w['von'], 0, 5)) ?>"></label>
    <label>Bis
      <input name="bis" type="time" required value="<?= e(substr($w['bis'], 0, 5)) ?>"></label>
  </div>
  <label>Notiz
    <textarea name="notiz" rows="3" maxlength="500"><?= "\n" . e($w['notiz']) ?></textarea></label>
  <label class="haken"><input type="checkbox" name="geschlossen" value="1"<?= $w['geschlossen'] ? ' checked' : '' ?>> Geschlossen, kein Training</label>
  <button class="knopf">Speichern</button>
</form>
<?php require __DIR__ . '/trainer_baeder.php' ?>
