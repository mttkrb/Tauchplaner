<h1><?= $bereich === 'trainer' ? 'Trainerbereich' : 'Treffen verwalten' ?></h1>
<?php require __DIR__ . '/fehler.php' ?>
<?php if (istAngemeldet($bereich)): ?>
<p>Du bist schon angemeldet.</p>
<p><a class="knopf" href="<?= e(url(['s' => $bereich === 'trainer' ? 'training' : 'neu'])) ?>"><?= $bereich === 'trainer' ? 'Zu den Terminen' : 'Neues Treffen' ?></a></p>
<?php elseif (!$festgelegt): ?>
<p>Das <?= e(BEREICHE[$bereich]) ?> ist noch nicht festgelegt. Dafür brauchst du den Setup-Code.</p>
<p><a class="knopf" href="<?= e(url(['s' => 'passwort', 'bereich' => $bereich])) ?>">Passwort festlegen</a></p>
<?php else: ?>
<p><?= $bereich === 'trainer' ? 'Dieser Bereich ist nur für Trainer.' : 'Zum Anlegen, Ändern und Absagen brauchst du das Treffen-Passwort. Eintragen kannst du dich ohne.' ?></p>
<?= formular('anmelden', ['bereich' => $bereich, 'ziel' => $ziel]) ?>
  <label><?= e(BEREICHE[$bereich]) ?>
    <input name="passwort" type="password" required maxlength="60" autocomplete="current-password"></label>
  <button class="knopf">Anmelden</button>
</form>
<p><a class="tipp" href="<?= e(url(['s' => 'passwort', 'bereich' => $bereich])) ?>">Passwort ändern</a></p>
<?php endif ?>
