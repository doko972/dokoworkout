/* ==========================================================================
   DokoWorkout - Séance en cours
   Garde en mémoire les séries validées pendant la séance.
   (La sauvegarde de la séance terminée viendra avec l'écran de fin.)
   ========================================================================== */

let current = null;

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
