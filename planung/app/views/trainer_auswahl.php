<select name="trainer_id" required>
  <option value="">Bitte wählen</option>
<?php foreach ($trainer as $p): ?>
  <option value="<?= $p['id'] ?>"<?= $p['id'] === ($gewaehlt ?? 0) ? ' selected' : '' ?>><?= e($p['name']) ?><?= isset($imUrlaub[$p['id']]) ? ' (Urlaub)' : '' ?></option>
<?php endforeach ?>
</select>
