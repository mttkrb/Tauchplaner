<h1>Verwalten</h1>
<ul class="liste">
  <li><a class="tipp" href="<?= e(url(['s' => 'termin_neu'])) ?>">Einzelnen Termin anlegen</a></li>
  <li><a class="tipp" href="<?= e(url(['s' => 'zeiten'])) ?>">Trainingszeiten und Serientermine</a></li>
<?php if (kalenderAktiv()): ?>
  <li><a class="tipp" href="<?= e(url(['s' => 'kalenderimport'])) ?>">Trainings aus Google-Kalender übernehmen</a></li>
<?php endif ?>
  <li><a class="tipp" href="<?= e(url(['s' => 'trainer'])) ?>">Trainerliste</a></li>
  <li><a class="tipp" href="<?= e(url(['s' => 'farben'])) ?>">Farben</a></li>
  <li><a class="tipp" href="<?= e(url(['s' => 'training_archiv'])) ?>">Vergangene Termine</a></li>
  <li><a class="tipp" href="<?= e(url(['s' => 'csv'])) ?>">Alle Termine als CSV für Excel</a></li>
</ul>
