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

// Nach „Ich übernehme“ und „Austragen“ bleibt der Termin an derselben Stelle auf dem Bildschirm.
// Ohne JavaScript springt die Seite über den Anker zum Termin.
document.addEventListener('submit', (ereignis) => {
  const termin = ereignis.target.closest('.termin');
  if (termin) sessionStorage.setItem('stelle', JSON.stringify([termin.id, termin.getBoundingClientRect().top]));
});
window.addEventListener('load', () => {
  const [id, oben] = JSON.parse(sessionStorage.getItem('stelle') || '[]');
  const termin = id && location.hash === '#' + id && document.getElementById(id);
  if (!termin) return; // etwa bei der Rückfrage zum Ablösen, danach geht es zurück zur Übersicht
  sessionStorage.removeItem('stelle');
  window.scrollBy(0, termin.getBoundingClientRect().top - oben);
});

// Übersicht der Trainingstermine: Einträge der anderen erscheinen von selbst.
// Ohne JavaScript oder ohne Netz bleibt der letzte Stand stehen.
const liste = document.querySelector('[data-aktuell]');
if (liste) {
  const aktualisieren = async () => {
    if (document.hidden) return;
    try {
      const antwort = await fetch(location.href);
      if (!antwort.ok) return;
      const neu = new DOMParser().parseFromString(await antwort.text(), 'text/html').querySelector('[data-aktuell]');
      // Wer gerade mit der Tastatur auf einem Knopf steht, soll ihn nicht verlieren.
      if (!neu || neu.innerHTML === liste.innerHTML || liste.contains(document.activeElement)) return;
      const oben = (t) => t.getBoundingClientRect().top;
      const sichtbar = [...liste.children].find((t) => oben(t) >= 0);
      const vorher = sichtbar && oben(sichtbar);
      liste.innerHTML = neu.innerHTML;
      const nachher = sichtbar && document.getElementById(sichtbar.id);
      if (nachher) window.scrollBy(0, oben(nachher) - vorher);
    } catch { /* kein Netz, nächster Versuch folgt */ }
  };
  setInterval(aktualisieren, 30000);
  document.addEventListener('visibilitychange', aktualisieren);
}
