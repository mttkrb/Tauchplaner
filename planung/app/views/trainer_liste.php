<h1>Trainerliste</h1>
<?php require __DIR__ . '/fehler.php' ?>
<?= formular('trainer') ?>
  <label>Neuer Trainer
    <input name="name" required minlength="2" maxlength="50" autocomplete="off" value="<?= e($name) ?>"></label>
  <button class="knopf">Hinzufügen</button>
</form>
<section>
  <h2>Alle Trainer</h2>
  <ul class="liste">
<?php foreach ($trainer as $p): ?>
    <li><a class="tipp" href="<?= e(url(['s' => 'trainer_aendern', 'id' => $p['id']])) ?>"><?= e($p['name']) ?><?= $p['aktiv'] ? '' : ' (nicht aktiv)' ?></a></li>
<?php endforeach ?>
  </ul>
</section>
