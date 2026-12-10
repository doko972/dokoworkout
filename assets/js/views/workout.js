/* ==========================================================================
   Détail d'une séance : liste des exercices avec leur objectif du jour.
   Adresse : #/seance/:id  (ex. #/seance/1 pour Tirage)
   ========================================================================== */

import { getWorkout, getExercise, getSkill, getCurrentLevel } from '../data.js';

// 2.5 -> "2,5" (virgule française)
function formatNumber(value) {
  return value.toLocaleString('fr-FR');
}

// 150 -> "2 min 30", 120 -> "2 min", 45 -> "45 s"
function formatRest(seconds) {
  const min = Math.floor(seconds / 60);
  const sec = seconds % 60;
  if (min === 0) return `${sec} s`;
  return sec === 0 ? `${min} min` : `${min} min ${sec}`;
}

// Objectif et badge d'un exercice, selon son type
function describeLine(line, exercise) {
  // Poids du corps : l'objectif vient du niveau en cours du skill
  if (exercise.type === 'poids_du_corps') {
    const skill = getSkill(exercise.skill_id);
    const level = getCurrentLevel(exercise.skill_id);
    const unit = skill.measure === 'seconds' ? '&nbsp;s' : '';
    return {
      target: `${level.name} · ${level.target_sets} × ${level.target_value}${unit}`,
      badge: `<span class="badge">Niv. ${level.level}</span>`,
    };
  }

  // Charge : séries × répétitions à la charge prévue, badge = incrément
  const increment = line.increment_type === 'kg'
    ? `+${formatNumber(line.increment_value)} kg`
    : `+${formatNumber(line.increment_value)} %`;
  return {
    target: `${line.sets} × ${line.reps} à ${formatNumber(line.load_kg)} kg`,
    badge: `<span class="badge badge--success">${increment}</span>`,
  };
}

function exerciseCard(line) {
  const exercise = getExercise(line.exercise_id);
  const { target, badge } = describeLine(line, exercise);

  return `
    <article class="card exercise-card">
      <div class="placeholder"></div>
      <div class="exercise-card__body stack">
        <h3 class="exercise-card__title">${exercise.name}</h3>
        <p class="exercise-card__subtitle">${target}</p>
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

  // Les exercices sont affichés dans l'ordre défini par le programme
  const lines = [...workout.exercises].sort((a, b) => a.order - b.order);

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
