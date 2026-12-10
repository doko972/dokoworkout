/* ==========================================================================
   Tableau de bord : prochaine séance mise en avant + les 3 séances du programme.
   ========================================================================== */

import { getUser, getWorkouts, getNextWorkout, getLastLog } from '../data.js';

// "2026-12-04" -> "4 déc."
function formatDate(isoDate) {
  return new Date(isoDate).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
}

// Texte "Dernière fois : 4 déc. · 95 %" ou "Jamais réalisée"
function lastTimeText(workoutId) {
  const log = getLastLog(workoutId);
  return log ? `Dernière fois : ${formatDate(log.date)} · ${log.completion}&nbsp;%` : 'Jamais réalisée';
}

// Carte d'une séance (même composant que les cartes exercice)
function workoutCard(workout) {
  const log = getLastLog(workout.id);
  const completion = log ? log.completion : 0;

  return `
    <a class="card exercise-card" href="#/seance/${workout.id}">
      <div class="placeholder"></div>
      <div class="exercise-card__body">
        <div class="exercise-card__header">
          <h3 class="exercise-card__title">${workout.name}</h3>
          <div class="progress-ring" style="--value: ${completion}"><span>${completion}%</span></div>
        </div>
        <p class="exercise-card__subtitle">${workout.exercises.length} exercices</p>
      </div>
    </a>
  `;
}

export function renderDashboard() {
  const user = getUser();
  const next = getNextWorkout();
  const today = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });

  return `
    <header class="section">
      <p class="page-date">${today}</p>
      <h1>Bonjour ${user.name}</h1>
    </header>

    <section class="section">
      <h2 class="section__title">Prochaine séance</h2>
      <article class="card hero-card">
        <div class="placeholder hero-card__media"></div>
        <div class="hero-card__body">
          <h3 class="exercise-card__title">${next.name}</h3>
          <p class="exercise-card__subtitle">${next.exercises.length} exercices · ${lastTimeText(next.id)}</p>
          <a class="btn btn--primary btn--block" href="#/seance/${next.id}">Voir la séance</a>
        </div>
      </article>
    </section>

    <section class="section">
      <h2 class="section__title">Mes séances</h2>
      <div class="grid">
        ${getWorkouts().map(workoutCard).join('')}
      </div>
    </section>
  `;
}
