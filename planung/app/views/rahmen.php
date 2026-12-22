<?php
$ok = is_string($_GET['ok'] ?? null) ? sprintf(HINWEISE[$_GET['ok']] ?? '', zahl($_GET, 'n')) : '';
$trainerbereich = ($daten['bereich'] ?? '') === 'trainer' || str_starts_with($view, 'trainer_');
$start = url($trainerbereich ? ['s' => 'training'] : []);
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titel) ?><?= vereinName() === '' ? '' : ' – ' . e(vereinName()) ?></title>
<link rel="stylesheet" href="<?= e(url()) ?>stil.css?v=<?= filemtime(__DIR__ . '/../../stil.css') ?>">
<?php if ($trainerbereich && istAngemeldet('trainer')): ?>
<link rel="stylesheet" href="<?= e(url(['s' => 'farbstil'])) ?>">
<?php endif ?>
<script src="<?= e(url()) ?>app.js?v=<?= filemtime(__DIR__ . '/../../app.js') ?>" defer></script>
</head>
<body<?= empty($daten['liste']) ? '' : ' class="breit"' ?>>
<header class="kopf">
  <div class="spalte">
    <a class="marke" href="<?= e($start) ?>"><?php if (is_file(__DIR__ . '/../../logo.png')): ?><img src="<?= e(url()) ?>logo.png" height="56" alt="<?= e(vereinName()) ?>"><?php else: ?><span><?= e(vereinName()) ?></span><?php endif ?><strong><?= $trainerbereich ? 'Trainerplanung' : 'Tauchtreffen' ?></strong></a>
<?php if ($nav): ?>
    <nav aria-label="Hauptmenü">
<?php if ($trainerbereich): ?>
<?php if (istAngemeldet('trainer')): ?>
      <a href="<?= e(url(['s' => 'training'])) ?>">Termine</a>
      <a href="<?= e(url(['s' => 'urlaub'])) ?>">Urlaub</a>
      <a href="<?= e(url(['s' => 'verwalten'])) ?>">Verwalten</a>
<?php endif ?>
<?php else: ?>
      <a href="<?= e(url()) ?>">Treffen</a>
      <a href="<?= e(url(['s' => 'archiv'])) ?>">Archiv</a>
<?php if (istAngemeldet()): ?>
      <a href="<?= e(url(['s' => 'neu'])) ?>">Neu</a>
      <a href="<?= e(url(['s' => 'vorlagen'])) ?>">Vorlagen</a>
<?php endif ?>
<?php endif ?>
    </nav>
<?php endif ?>
  </div>
</header>
<main class="spalte">
<?php if ($ok !== ''): ?>
  <p class="hinweis gut" role="status"><?= e($ok) ?></p>
<?php endif ?>
<?= $inhalt ?>
</main>
<?php if ($nav): ?>
<footer class="fuss"><div class="spalte">
<?php if ($trainerbereich): ?>
  <a href="<?= e(url()) ?>">Tauchtreffen</a>
<?php if (istAngemeldet('trainer')): ?>
  <?= formular('abmelden', ['bereich' => 'trainer']) ?><button class="alslink">Abmelden</button></form>
<?php endif ?>
<?php else: ?>
<?php if (meinName() !== ''): ?>
  <a href="<?= e(url(['s' => 'name'])) ?>">Du bist <?= e(meinName()) ?></a>
<?php endif ?>
<?php if (istAngemeldet()): ?>
  <?= formular('abmelden') ?><button class="alslink">Abmelden</button></form>
<?php else: ?>
  <a href="<?= e(url(['s' => 'anmelden'])) ?>">Treffen verwalten</a>
<?php endif ?>
  <a href="<?= e(url(['s' => 'training'])) ?>">Trainerbereich</a>
<?php endif ?>
  <a href="<?= e(url(['s' => 'datenschutz'])) ?>">Datenschutz</a>
</div></footer>
<?php endif ?>
</body>
</html>
