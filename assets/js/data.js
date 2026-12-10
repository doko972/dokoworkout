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

// Une séance du programme par son id (null si elle n'existe pas)
export function getWorkout(id) {
  return getWorkouts().find((w) => w.id === id) || null;
}

export function getExercise(id) {
  return db.exercises.find((e) => e.id === id);
}

export function getSkill(id) {
  return db.skills.find((s) => s.id === id);
}

// Niveau en cours de l'utilisateur sur un skill (objet du tableau "levels")
export function getCurrentLevel(skillId) {
  const skill = getSkill(skillId);
  const userLevel = db.user_skill_levels.find((l) => l.skill_id === skillId);
  const levelNumber = userLevel ? userLevel.current_level : 1;
  return skill.levels.find((l) => l.level === levelNumber);
}

// Historique d'un exercice : séances passées où il a été fait, de la plus
// récente à la plus ancienne, avec seulement les séries de cet exercice.
// -> [{ date: "2026-12-06", sets: [{ reps_done: 8, load_kg: 78, ... }] }, ...]
export function getExerciseHistory(exerciseId) {
  return [...db.workout_logs]
    .sort((a, b) => b.date.localeCompare(a.date))
    .map((log) => ({
      date: log.date,
      sets: log.sets.filter((s) => s.exercise_id === exerciseId),
    }))
    .filter((entry) => entry.sets.length > 0);
}

// Exercices d'une séance dans l'ordre défini par le programme
export function getSortedLines(workout) {
  return [...workout.exercises].sort((a, b) => a.order - b.order);
}

// Objectif du jour pour une ligne du programme.
// - charge : séries, répétitions et charge viennent du programme
// - poids du corps : ils viennent du niveau en cours du skill
export function getTarget(line) {
  const exercise = getExercise(line.exercise_id);

  if (exercise.type === 'poids_du_corps') {
    const skill = getSkill(exercise.skill_id);
    const level = getCurrentLevel(exercise.skill_id);
    return {
      sets: level.target_sets,
      value: level.target_value,
      measure: skill.measure,      // "reps" ou "seconds"
      load_kg: null,
      level,
    };
  }

  return {
    sets: line.sets,
    value: line.reps,
    measure: 'reps',
    load_kg: line.load_kg,
    level: null,
  };
}
