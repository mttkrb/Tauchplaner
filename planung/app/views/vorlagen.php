<h1>Vorlagen</h1>
<p>Vorlagen füllen beim Anlegen Treffpunkt, Ticketlink und Hinweise vor.</p>
<ul class="liste">
<?php foreach ($vorlagen as $v): ?>
  <li><a class="tipp" href="<?= e(url(['s' => 'vorlage', 'id' => $v['id']])) ?>"><?= e($v['see']) ?></a></li>
<?php endforeach ?>
</ul>
<p><a class="knopf" href="<?= e(url(['s' => 'vorlage'])) ?>">Neue Vorlage</a></p>
