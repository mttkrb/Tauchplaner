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

// Nach „Ich übernehme“ bleibt der Termin an derselben Stelle auf dem Bildschirm.
// Ohne JavaScript springt die Seite über den Anker zum Termin.
document.querySelectorAll('.termin form').forEach((form) => {
  form.addEventListener('submit', () => {
    const termin = form.closest('.termin');
    sessionStorage.setItem('stelle', JSON.stringify([termin.id, termin.getBoundingClientRect().top]));
  });
});
window.addEventListener('load', () => {
  const [id, oben] = JSON.parse(sessionStorage.getItem('stelle') || '[]');
  sessionStorage.removeItem('stelle');
  const termin = id && location.hash === '#' + id && document.getElementById(id);
  if (termin) window.scrollBy(0, termin.getBoundingClientRect().top - oben);
});
