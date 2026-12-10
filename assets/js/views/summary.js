/* ==========================================================================
   Fin de séance : réussite, durée, et progression de chaque exercice.
   Adresse : #/seance/:id/fin
   ========================================================================== */

import { getLastResult } from '../session.js';
import { formatClock } from '../format.js';

function resultItem(result) {
  return `
    <li class="result-list__item">
      <span class="badge ${result.reached ? 'badge--success' : 'badge--danger'}">${result.reached ? '✓' : '✗'}</span>
      <div>
        <p><strong>${result.name}</strong></p>
        <p class="exercise-screen__muted">${result.text}</p>
      </div>
    </li>
  `;
}

export function renderSummary(params) {
  const result = getLastResult();

  // Pas de bilan (page rechargée, ou mauvaise séance dans l'adresse)
  if (!result || result.workoutId !== Number(params.id)) {
    return `
      <section class="screen screen--auth">
        <h1>Aucune séance terminée</h1>
        <a class="btn btn--primary" href="#/seances">Retour aux séances</a>
      </section>
    `;
  }

  return `
    <section class="screen">
      <div class="dark-panel exercise-screen__panel summary">
        <p class="exercise-screen__muted">Séance terminée</p>
        <h1>${result.workoutName}</h1>

        <div class="progress-ring progress-ring--large" style="--value: ${result.completion}">
          <span>${result.completion}%</span>
        </div>

        <dl class="stats">
          <div>
            <dt>Durée</dt>
            <dd>${formatClock(result.duration)}</dd>
          </div>
          <div>
            <dt>Séries</dt>
            <dd>${result.setsCount}</dd>
          </div>
        </dl>

        <h2>Progression</h2>
        <ul class="result-list">
          ${result.results.map(resultItem).join('')}
        </ul>

        <a class="btn btn--primary btn--block" href="#/seances">Retour aux séances</a>
      </div>
    </section>
  `;
}
