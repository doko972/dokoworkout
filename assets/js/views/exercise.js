/* ==========================================================================
   Exercice en cours (plein écran) : objectif, record, dernière perf,
   saisie des répétitions / de la charge, validation de la série.
   Adresse : #/seance/:id/exercice/:n  (n = position de l'exercice, de 1 à 5)
   ========================================================================== */

import { getWorkout, getExercise, getSortedLines, getTarget, getExerciseHistory } from '../data.js';
import { ensureSession, recordSet, getSetsDone, getElapsedSeconds, finishSession } from '../session.js';
import { formatNumber, formatDate, formatValue, formatClock } from '../format.js';
import { showRestOverlay } from './rest-overlay.js';

const LOAD_STEP = 0.5;   // pas du bouton − / + pour la charge, en kg

// Infos de l'écran affiché, partagées entre renderExercise et mountExercise
let screen = null;

// Record : charge la plus lourde (exercice chargé) ou meilleure série (poids du corps)
function recordText(history, measure) {
  const sets = history.flatMap((entry) => entry.sets);
  if (sets.length === 0) return '—';

  if (sets[0].load_kg !== null) {
    const best = sets.reduce((a, b) => (b.load_kg > a.load_kg ? b : a));
    return `${formatNumber(best.load_kg)} kg × ${best.reps_done}`;
  }
  const best = Math.max(...sets.map((s) => s.reps_done));
  return formatValue(best, measure);
}

// Dernière perf : "5 – 5 – 5 – 5 à 115 kg · 4 déc."
function lastPerfText(history, measure) {
  const last = history[0];
  if (!last) return '—';

  const values = last.sets.map((s) => formatValue(s.reps_done, measure)).join(' – ');
  const load = last.sets[0].load_kg !== null ? ` à ${formatNumber(last.sets[0].load_kg)} kg` : '';
  return `${values}${load} · ${formatDate(last.date)}`;
}

// Bloc "− valeur +" ; field = "reps" ou "load"
function stepper(label, field, value) {
  return `
    <div class="stack exercise-screen__input">
      <span class="field__label">${label}</span>
      <div class="stepper">
        <button class="stepper__btn" data-field="${field}" data-delta="-1" aria-label="Diminuer">−</button>
        <span class="stepper__value" data-value="${field}">${formatNumber(value)}</span>
        <button class="stepper__btn" data-field="${field}" data-delta="1" aria-label="Augmenter">+</button>
      </div>
    </div>
  `;
}

export function renderExercise(params) {
  const workout = getWorkout(Number(params.id));
  const lines = workout ? getSortedLines(workout) : [];
  const position = Number(params.n);
  const line = lines[position - 1];

  if (!line) {
    screen = null;
    return `
      <a class="back-link" href="#/seances">← Séances</a>
      <h1>Exercice introuvable</h1>
    `;
  }

  ensureSession(workout.id);
  const exercise = getExercise(line.exercise_id);
  const target = getTarget(line);
  const done = getSetsDone(exercise.id);
  const history = getExerciseHistory(exercise.id);
  const isFinished = done.length >= target.sets;

  // Valeurs de départ des − / + : la série précédente si elle existe, sinon l'objectif
  const previous = done[done.length - 1];
  const nextLine = lines[position];   // undefined après le dernier exercice
  screen = {
    workoutId: workout.id,
    exerciseId: exercise.id,
    exerciseName: exercise.name,
    nextExerciseName: nextLine ? getExercise(nextLine.exercise_id).name : null,
    position,
    total: lines.length,
    sets: target.sets,
    restSeconds: line.rest_seconds,
    reps: previous ? previous.reps_done : target.value,
    load: previous ? previous.load_kg : target.load_kg,
  };

  const unitLabel = target.measure === 'seconds' ? 'Secondes' : 'Répétitions';
  const counter = target.measure === 'seconds' ? formatValue(target.value, 'seconds') : `${target.value}x`;

  // Séries déjà validées : "8 × 80 kg"
  const doneList = done.map((s) => `
    <li class="badge badge--success">S${s.set_number} : ${formatValue(s.reps_done, target.measure)}${s.load_kg !== null ? ` × ${formatNumber(s.load_kg)} kg` : ''}</li>
  `).join('');

  // Saisie et bouton, ou passage à la suite si toutes les séries sont faites
  const actions = isFinished
    ? `
      <p>Toutes les séries sont faites.</p>
      <button class="btn btn--primary btn--block" data-action="next">${position < lines.length ? 'Exercice suivant' : 'Terminer la séance'}</button>
    `
    : `
      <div class="exercise-screen__inputs">
        ${stepper(unitLabel, 'reps', screen.reps)}
        ${target.load_kg !== null ? stepper('Charge (kg)', 'load', screen.load) : ''}
      </div>
      <button class="btn btn--primary btn--block" data-action="validate">Valider la série</button>
    `;

  return `
    <section class="screen exercise-screen">
      <div class="exercise-screen__top">
        <a class="exercise-screen__close" href="#/seance/${workout.id}" aria-label="Quitter la séance">✕</a>
        <span class="exercise-screen__clock" data-clock>${formatClock(getElapsedSeconds())}</span>
        <span>Exercice ${position}/${lines.length}</span>
      </div>

      <div class="placeholder exercise-screen__media"></div>

      <div class="dark-panel exercise-screen__panel">
        <h1>${exercise.name}</h1>
        ${target.level ? `<p class="exercise-screen__muted">Niv. ${target.level.level} : ${target.level.name}</p>` : ''}
        <p class="exercise-screen__muted">Série ${Math.min(done.length + 1, target.sets)} / ${target.sets}</p>

        <p class="counter">${counter}</p>
        ${target.load_kg !== null ? `<p class="exercise-screen__load">à ${formatNumber(target.load_kg)} kg</p>` : ''}

        <dl class="stats">
          <div>
            <dt>Record</dt>
            <dd>${recordText(history, target.measure)}</dd>
          </div>
          <div>
            <dt>Dernière perf</dt>
            <dd>${lastPerfText(history, target.measure)}</dd>
          </div>
        </dl>

        ${actions}

        ${doneList ? `<ul class="row exercise-screen__done">${doneList}</ul>` : ''}
      </div>
    </section>
  `;
}

// Passe à l'exercice suivant, ou termine la séance après le dernier
function goToNextExercise() {
  if (screen.position < screen.total) {
    location.hash = `/seance/${screen.workoutId}/exercice/${screen.position + 1}`;
    return;
  }
  finishSession();
  location.hash = `/seance/${screen.workoutId}/fin`;
}

// Réaffiche l'écran (nouvelle série) : le routeur relit la même adresse
function refreshScreen() {
  window.dispatchEvent(new HashChangeEvent('hashchange'));
}

// Après une série validée : repos, puis série suivante ou exercice suivant
function afterSet() {
  const setsDone = getSetsDone(screen.exerciseId).length;
  const exerciseFinished = setsDone >= screen.sets;

  // Dernière série du dernier exercice : pas de repos, la séance est finie
  if (exerciseFinished && !screen.nextExerciseName) {
    goToNextExercise();
    return null;
  }

  const nextLabel = exerciseFinished
    ? screen.nextExerciseName
    : `${screen.exerciseName} · Série ${setsDone + 1} / ${screen.sets}`;

  return showRestOverlay(screen.restSeconds, nextLabel, exerciseFinished ? goToNextExercise : refreshScreen);
}

// Branche les boutons et le chrono une fois le HTML affiché (appelée par le routeur).
// Renvoie la fonction de nettoyage qui arrête les minuteurs quand on quitte l'écran.
export function mountExercise() {
  if (!screen) return null;

  const panel = document.querySelector('.exercise-screen__panel');
  let stopRest = null;

  // Chrono de la séance, mis à jour chaque seconde
  const clock = document.querySelector('[data-clock]');
  const chrono = setInterval(() => {
    clock.textContent = formatClock(getElapsedSeconds());
  }, 1000);

  panel.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;

    // Boutons − / + : on modifie la valeur et on met à jour l'affichage
    if (button.dataset.field) {
      const field = button.dataset.field;
      const step = field === 'load' ? LOAD_STEP : 1;
      screen[field] = Math.max(0, screen[field] + Number(button.dataset.delta) * step);
      panel.querySelector(`[data-value="${field}"]`).textContent = formatNumber(screen[field]);
    }

    // Valider la série : on l'enregistre puis on lance le repos
    if (button.dataset.action === 'validate') {
      recordSet(screen.exerciseId, screen.reps, screen.load ?? null);
      stopRest = afterSet();
    }

    if (button.dataset.action === 'next') {
      goToNextExercise();
    }
  });

  return () => {
    clearInterval(chrono);
    if (stopRest) stopRest();
  };
}
