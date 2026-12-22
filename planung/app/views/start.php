<h1>Nächste Treffen</h1>
<?php if ($treffen): ?>
<?php require __DIR__ . '/karten.php' ?>
<?php else: ?>
<p>Gerade ist kein Treffen geplant.</p>
<?php endif ?>
<?php if (istAngemeldet()): ?>
<p><a class="knopf" href="<?= e(url(['s' => 'neu'])) ?>">Neues Treffen</a></p>
<?php endif ?>
