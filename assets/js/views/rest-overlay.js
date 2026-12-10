/* ==========================================================================
   Minuteur de repos : panneau plein écran affiché par-dessus l'exercice
   après chaque série validée.
   ========================================================================== */

import { startCountdown } from '../timer.js';
import { formatClock } from '../format.js';

const EXTRA_SECONDS = 15;   // bouton "+15 s"

// seconds : durée du repos, nextLabel : texte "À suivre", onDone : suite
// Renvoie une fonction qui arrête le minuteur (si on quitte l'écran).
export function showRestOverlay(seconds, nextLabel, onDone) {
  const overlay = document.createElement('div');
  overlay.className = 'rest-overlay dark-panel';
  overlay.innerHTML = `
    <p class="field__label">Repos</p>
    <div class="progress-ring progress-ring--large" style="--value: 100">
      <span data-rest-clock>${formatClock(seconds)}</span>
    </div>
    <div class="row">
      <button class="btn btn--outline" data-rest="add">+${EXTRA_SECONDS} s</button>
      <button class="btn btn--primary" data-rest="skip">Passer</button>
    </div>
    <div>
      <p class="exercise-screen__muted">À suivre</p>
      <p><strong>${nextLabel}</strong></p>
    </div>
  `;
  document.getElementById('app').append(overlay);

  const ring = overlay.querySelector('.progress-ring');
  const clock = overlay.querySelector('[data-rest-clock]');

  const countdown = startCountdown(
    seconds,
    // À chaque tic : l'anneau se vide au fil du repos
    (remaining, total) => {
      clock.textContent = formatClock(remaining);
      ring.style.setProperty('--value', (remaining / total) * 100);
    },
    // Fin du repos : petite vibration (sur téléphone), puis la suite
    () => {
      navigator.vibrate?.(300);
      overlay.remove();
      onDone();
    },
  );

  overlay.addEventListener('click', (event) => {
    const action = event.target.closest('button')?.dataset.rest;
    if (action === 'add') countdown.addSeconds(EXTRA_SECONDS);
    if (action === 'skip') countdown.skip();
  });

  return countdown.stop;
}
