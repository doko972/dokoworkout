/* ==========================================================================
   DokoWorkout - Séance en cours
   Garde en mémoire les séries validées pendant la séance, puis, à la fin,
   applique la progression et sauvegarde la séance dans l'historique.
   ========================================================================== */

import { getWorkout, addWorkoutLog, saveData } from './data.js';
import { applyProgression } from './progression.js';

let current = null;
let lastResult = null;   // bilan de la dernière séance terminée (écran de fin)

// Démarre une séance, sauf si cette séance est déjà en cours
export function ensureSession(workoutId) {
  if (!current || current.workout_id !== workoutId) {
    current = {
      workout_id: workoutId,
      started_at: Date.now(),
      sets: [],
    };
  }
  return current;
}

// Enregistre une série : même format que "sets" dans workout_logs (db.json)
export function recordSet(exerciseId, repsDone, loadKg) {
  const setNumber = getSetsDone(exerciseId).length + 1;
  current.sets.push({
    exercise_id: exerciseId,
    set_number: setNumber,
    reps_done: repsDone,
    load_kg: loadKg,
  });
}

// Séries déjà validées pour un exercice pendant cette séance
export function getSetsDone(exerciseId) {
  return current ? current.sets.filter((s) => s.exercise_id === exerciseId) : [];
}

// Temps écoulé depuis le début de la séance, en secondes
export function getElapsedSeconds() {
  return current ? Math.floor((Date.now() - current.started_at) / 1000) : 0;
}

// Date du jour au format de db.json : "2026-12-10"
function todayIso() {
  const d = new Date();
  const month = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${d.getFullYear()}-${month}-${day}`;
}

// Termine la séance : progression, ajout à l'historique, sauvegarde
export function finishSession() {
  const workout = getWorkout(current.workout_id);
  const duration = getElapsedSeconds();
  const { completion, results } = applyProgression(workout, current.sets);

  addWorkoutLog({
    workout_id: workout.id,
    date: todayIso(),
    duration_seconds: duration,
    completion,
    sets: current.sets,
  });
  saveData();

  lastResult = {
    workoutId: workout.id,
    workoutName: workout.name,
    duration,
    completion,
    setsCount: current.sets.length,
    results,
  };
  current = null;
}

// Bilan de la dernière séance terminée (null si aucune depuis l'ouverture)
export function getLastResult() {
  return lastResult;
}
