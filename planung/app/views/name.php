<h1>Dein Name</h1>
<?php require __DIR__ . '/fehler.php' ?>
<p>Dieses Gerät merkt sich deinen Namen. Danach siehst du auch Kommentare und Ansprechpartner.</p>
<?= formular('name', ['id' => zahl($_GET, 'id')]) ?>
  <label>Name
    <input name="name" required minlength="2" maxlength="50" autocomplete="name" value="<?= e(meinName()) ?>"></label>
  <button class="knopf">Merken</button>
</form>
<?php if (meinName() !== ''): ?>
<p>Bestehende Einträge behalten den alten Namen.</p>
<?= formular('name', ['vergessen' => 1]) ?><button class="knopf zweit">Namen auf diesem Gerät vergessen</button></form>
<?php endif ?>
