<h1><?= $w['id'] ? 'Trainingszeit ändern' : 'Neue Trainingszeit' ?></h1>
<?php require __DIR__ . '/fehler.php' ?>
<?php if ($w['id']): ?>
<p>Änderungen gelten nur für Termine, die du danach erzeugst.</p>
<?php endif ?>
<?= formular('zeit', ['id' => $w['id']]) ?>
  <label>Wochentag
    <select name="wochentag">
<?php foreach (WOCHENTAGE as $nr => $tag): ?>
      <option value="<?= $nr ?>"<?= $nr === $w['wochentag'] ? ' selected' : '' ?>><?= e($tag) ?></option>
<?php endforeach ?>
    </select></label>
  <label>Bad
    <input name="bad" required maxlength="100" list="baeder" value="<?= e($w['bad']) ?>"></label>
  <div class="paar gleich">
    <label>Von
      <input name="von" type="time" required value="<?= e(substr($w['von'], 0, 5)) ?>"></label>
    <label>Bis
      <input name="bis" type="time" required value="<?= e(substr($w['bis'], 0, 5)) ?>"></label>
    <label>Gültig ab
      <input name="gueltig_von" type="date" required value="<?= e($w['gueltig_von']) ?>"></label>
    <label>Gültig bis
      <input name="gueltig_bis" type="date" value="<?= e($w['gueltig_bis']) ?>"></label>
  </div>
  <p>„Gültig bis“ darf leer bleiben.</p>
  <button class="knopf">Speichern</button>
</form>
<?php require __DIR__ . '/trainer_baeder.php' ?>
<?php if ($w['id']): ?>
<details>
  <summary>Löschen</summary>
  <p>Schon erzeugte Termine bleiben bestehen.</p>
  <?= formular('zeit_loeschen', ['id' => $w['id']]) ?><button class="knopf rot">Trainingszeit löschen</button></form>
</details>
<?php endif ?>
