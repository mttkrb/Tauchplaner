<div class="lesetext"><?= markdown((string) file_get_contents(__DIR__ . (is_file(__DIR__ . '/../datenschutz.md') ? '/../datenschutz.md' : '/../datenschutz.beispiel.md'))) ?></div>
