<h1>Einrichtung</h1>
<?php require __DIR__ . '/fehler.php' ?>
<p>Leg zwei verschiedene Passwörter fest: eines zum Anlegen und Ändern der Tauchtreffen, eines für den Trainerbereich.</p>
<form method="post" action="<?= e(url()) ?>">
  <label>Setup-Code aus app/config.php
    <input name="setup_code" type="password" required autocomplete="off"></label>
  <label>Neues Treffen-Passwort
    <input name="passwort" required minlength="6" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false">
    <small>Mindestens 6 Zeichen. Nimm keines, das du woanders verwendest.</small></label>
  <label>Neues Trainer-Passwort
    <input name="trainer_passwort" required minlength="6" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false"></label>
  <button class="knopf">Einrichten</button>
</form>
