<h1>Passwort ändern</h1>
<?php require __DIR__ . '/fehler.php' ?>
<p>Dafür brauchst du den Setup-Code aus der Datei app/config.php. Danach müssen sich in diesem Bereich alle neu anmelden.</p>
<?= formular('passwort') ?>
  <label>Setup-Code
    <input name="setup_code" type="password" required autocomplete="off"></label>
  <label>Welches Passwort?
    <select name="bereich">
<?php foreach (BEREICHE as $wert => $text): ?>
      <option value="<?= e($wert) ?>"<?= $wert === $gewaehlt ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach ?>
    </select></label>
  <label>Neues Passwort
    <input name="passwort" required minlength="6" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false">
    <small>Mindestens 6 Zeichen</small></label>
  <button class="knopf">Passwort ändern</button>
</form>
