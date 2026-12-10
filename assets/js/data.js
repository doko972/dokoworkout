/* ==========================================================================
   DokoWorkout - Accès aux données
   Charge data/db.json une seule fois au démarrage, puis fournit des fonctions
   de lecture aux écrans. Plus tard, l'app Android fera la même chose avec
   l'API Laravel à la place du fichier JSON.
   ========================================================================== */

let db = null;

// Charge le fichier JSON (appelée une seule fois par app.js)
export async function loadData() {
  const response = await fetch('data/db.json');
  db = await response.json();
}

export function getUser() {
  return db.user;
}

export function getWorkouts() {
  return db.program.workouts;
}

// Toutes les séances réalisées d'un type, de la plus récente à la plus ancienne
function getLogsOf(workoutId) {
  return db.workout_logs
    .filter((log) => log.workout_id === workoutId)
    .sort((a, b) => b.date.localeCompare(a.date));
}

// Dernière séance réalisée pour un type de séance (ou null si jamais faite)
export function getLastLog(workoutId) {
  return getLogsOf(workoutId)[0] || null;
}

// Prochaine séance : celle qui suit, dans l'ordre du programme,
// la dernière séance réalisée (Tirage -> Poussée -> Jambes -> Tirage...)
export function getNextWorkout() {
  const workouts = getWorkouts();
  const lastLog = [...db.workout_logs].sort((a, b) => b.date.localeCompare(a.date))[0];
  if (!lastLog) {
    return workouts[0];
  }
  const index = workouts.findIndex((w) => w.id === lastLog.workout_id);
  return workouts[(index + 1) % workouts.length];
}
