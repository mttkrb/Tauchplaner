<h1><?= $w['id'] ? 'Vorlage ändern' : 'Neue Vorlage' ?></h1>
<?php require __DIR__ . '/fehler.php' ?>
<?= formular('vorlage', ['id' => $w['id']]) ?>
  <label>See
    <input name="see" required maxlength="100" value="<?= e($w['see']) ?>"></label>
  <label>Treffpunkt
    <input name="treffpunkt" maxlength="200" value="<?= e($w['treffpunkt']) ?>"></label>
  <label>Link zum Tauchticket
    <input name="ticketlink" type="url" maxlength="500" value="<?= e($w['ticketlink']) ?>"></label>
  <label>Hinweise
    <textarea name="notizen" rows="5" maxlength="2000"><?= "\n" . e($w['notizen']) ?></textarea>
    <small>Landen im neuen Treffen bei den Notizen.</small></label>
  <button class="knopf">Speichern</button>
</form>
<?php if ($w['id']): ?>
<details>
  <summary>Löschen</summary>
  <p>Bestehende Treffen bleiben unverändert.</p>
  <?= formular('vorlage_loeschen', ['id' => $w['id']]) ?><button class="knopf rot">Vorlage löschen</button></form>
</details>
<?php endif ?>
