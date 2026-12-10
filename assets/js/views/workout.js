/* ==========================================================================
   Détail d'une séance : liste des exercices avec leur objectif du jour.
   Adresse : #/seance/:id  (ex. #/seance/1 pour Tirage)
   ========================================================================== */

import { getWorkout, getExercise, getSortedLines, getTarget } from '../data.js';
import { formatNumber, formatRest, formatValue } from '../format.js';

// Objectif et badge d'un exercice, selon son type
function describeLine(line) {
  const target = getTarget(line);
  const setsAndValue = `${target.sets} × ${formatValue(target.value, target.measure)}`;

  // Poids du corps : nom du niveau + badge du niveau
  if (target.level) {
    return {
      text: `${target.level.name} · ${setsAndValue}`,
      badge: `<span class="badge">Niv. ${target.level.level}</span>`,
    };
  }

  // Charge : séries × répétitions à la charge prévue, badge = incrément
  const unit = line.increment_type === 'kg' ? 'kg' : '%';
  return {
    text: `${setsAndValue} à ${formatNumber(target.load_kg)} kg`,
    badge: `<span class="badge badge--success">+${formatNumber(line.increment_value)} ${unit}</span>`,
  };
}

function exerciseCard(line) {
  const exercise = getExercise(line.exercise_id);
  const { text, badge } = describeLine(line);

  return `
    <article class="card exercise-card">
      <div class="placeholder"></div>
      <div class="exercise-card__body stack">
        <h3 class="exercise-card__title">${exercise.name}</h3>
        <p class="exercise-card__subtitle">${text}</p>
        <div class="row">
          ${badge}
          <span class="exercise-card__subtitle">Repos ${formatRest(line.rest_seconds)}</span>
        </div>
      </div>
    </article>
  `;
}

export function renderWorkout(params) {
  const workout = getWorkout(Number(params.id));

  if (!workout) {
    return `
      <a class="back-link" href="#/seances">← Séances</a>
      <h1>Séance introuvable</h1>
    `;
  }

  const lines = getSortedLines(workout);

  return `
    <header class="section stack page-header">
      <a class="back-link" href="#/seances">← Séances</a>
      <h1>${workout.name}</h1>
      <p class="exercise-card__subtitle">${lines.length} exercices</p>
      <a class="btn btn--primary" href="#/seance/${workout.id}/exercice/1">Démarrer la séance</a>
    </header>

    <section class="section">
      <div class="grid">
        ${lines.map(exerciseCard).join('')}
      </div>
    </section>
  `;
}
