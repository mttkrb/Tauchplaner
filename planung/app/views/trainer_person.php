<h1>Trainer ändern</h1>
<?php require __DIR__ . '/fehler.php' ?>
<?= formular('trainer', ['id' => $w['id']]) ?>
  <label>Name
    <input name="name" required minlength="2" maxlength="50" autocomplete="off" value="<?= e($w['name']) ?>">
    <small>Der neue Name gilt überall, auch bei alten Terminen.</small></label>
  <label class="haken"><input type="checkbox" name="aktiv" value="1"<?= $w['aktiv'] ? ' checked' : '' ?>> Aktiv</label>
  <p>Wer nicht aktiv ist, lässt sich nicht mehr eintragen, bleibt aber an bisherigen Terminen stehen.</p>
  <button class="knopf">Speichern</button>
</form>
<details>
  <summary>Löschen</summary>
  <p>Auch alle Einträge und Urlaube dieser Person verschwinden. Das lässt sich nicht rückgängig machen.</p>
  <?= formular('trainer_loeschen', ['id' => $w['id']]) ?><button class="knopf rot">Endgültig löschen</button></form>
</details>
