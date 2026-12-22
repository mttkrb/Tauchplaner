'use strict';
// Nur Komfort: Ohne JavaScript bleibt der Text von Hand markierbar.
document.querySelectorAll('[data-kopieren]').forEach((knopf) => {
  if (!navigator.clipboard) return;
  knopf.hidden = false;
  knopf.addEventListener('click', async () => {
    const feld = document.getElementById(knopf.dataset.kopieren);
    try {
      await navigator.clipboard.writeText(feld.value);
      knopf.textContent = 'Kopiert';
    } catch {
      feld.select();
    }
  });
});
