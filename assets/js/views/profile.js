/* ==========================================================================
   Profil : informations, historique des séances, records par exercice,
   et réinitialisation des données de la maquette.
   Adresse : #/profil
   ========================================================================== */

import { getUser, getAllLogs, getWorkout, getExercises, getSkill, getRecord, resetData } from '../data.js';
import { formatDate, formatDuration, formatRecord } from '../format.js';

function historyItem(log) {
  const workout = getWorkout(log.workout_id);

  return `
    <li class="card history__item">
      <div>
        <p><strong>${workout ? workout.name : 'Séance'}</strong></p>
        <p class="exercise-card__subtitle">${formatDate(log.date)} · ${formatDuration(log.duration_seconds)}</p>
      </div>
      <div class="progress-ring" style="--value: ${log.completion}"><span>${log.completion}%</span></div>
    </li>
  `;
}

// Une ligne par exercice déjà réalisé au moins une fois
function recordRows() {
  return getExercises()
    .map((exercise) => {
      const record = getRecord(exercise.id);
      if (!record) return '';
      const measure = exercise.skill_id ? getSkill(exercise.skill_id).measure : 'reps';
      return `
        <li class="records__row">
          <span>${exercise.name}</span>
          <strong>${formatRecord(record, measure)}</strong>
        </li>
      `;
    })
    .join('');
}

export function renderProfile() {
  const user = getUser();
  const logs = getAllLogs();

  return `
    <div class="narrow">
      <header class="section profile-header">
        <div class="placeholder placeholder--circle profile-header__avatar"></div>
        <div>
          <h1>${user.name}</h1>
          <p class="exercise-card__subtitle">${user.email}</p>
        </div>
      </header>

      <section class="section">
        <h2 class="section__title">Historique (${logs.length} séances)</h2>
        <ul class="stack">
          ${logs.map(historyItem).join('')}
        </ul>
      </section>

      <section class="section">
        <h2 class="section__title">Records</h2>
        <ul class="card records">
          ${recordRows()}
        </ul>
      </section>

      <section class="section stack">
        <h2 class="section__title">Données de la maquette</h2>
        <p class="exercise-card__subtitle">Efface les séances, charges et niveaux enregistrés dans ce navigateur et repart des données d'origine.</p>
        <button class="btn btn--outline btn--danger" data-action="reset">Réinitialiser les données</button>
      </section>
    </div>
  `;
}

// Branche le bouton de réinitialisation (appelée par le routeur)
export function mountProfile() {
  document.querySelector('[data-action="reset"]').addEventListener('click', async () => {
    if (!confirm('Réinitialiser toutes les données de la maquette ?')) {
      return;
    }
    await resetData();
    location.hash = '/seances';
  });
}
