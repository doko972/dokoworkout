/* ==========================================================================
   DokoWorkout - Accès aux données
   Charge les données une seule fois au démarrage, puis fournit des fonctions
   de lecture et d'écriture aux écrans. Plus tard, l'app Android fera la même
   chose avec l'API Laravel à la place du fichier JSON.

   Le navigateur ne peut pas modifier db.json : après une séance, toutes les
   données (nouvelles charges, niveaux, historique) sont sauvegardées dans le
   localStorage du navigateur, et relues à la place de db.json.
   ========================================================================== */

const STORAGE_KEY = 'dokoworkout-db';

let db = null;

// Charge les données sauvegardées si elles existent, sinon db.json
// (appelée une seule fois par app.js)
export async function loadData() {
  const saved = localStorage.getItem(STORAGE_KEY);
  if (saved) {
    db = JSON.parse(saved);
    return;
  }
  const response = await fetch('data/db.json');
  db = await response.json();
}

// Sauvegarde toutes les données dans le navigateur
export function saveData() {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(db));
}

// Efface la sauvegarde et recharge les données d'origine de db.json
export async function resetData() {
  localStorage.removeItem(STORAGE_KEY);
  await loadData();
}

export function getUser() {
  return db.user;
}

// Toutes les séances réalisées, de la plus récente à la plus ancienne
export function getAllLogs() {
  return [...db.workout_logs].sort((a, b) => b.date.localeCompare(a.date));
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

export function getExercises() {
  return db.exercises;
}

export function getExercise(id) {
  return db.exercises.find((e) => e.id === id);
}

export function getSkills() {
  return db.skills;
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

// --- Écritures (appelées en fin de séance) -------------------------------

// Change la charge prévue d'un exercice dans le programme
// (line = une ligne de workout.exercises)
export function setLineLoad(line, loadKg) {
  line.load_kg = loadKg;
}

// Change le niveau en cours de l'utilisateur sur un skill
export function setSkillLevel(skillId, level) {
  const userLevel = db.user_skill_levels.find((l) => l.skill_id === skillId);
  if (userLevel) {
    userLevel.current_level = level;
  } else {
    db.user_skill_levels.push({ skill_id: skillId, current_level: level });
  }
}

// Ajoute une séance terminée à l'historique (l'id suit le plus grand existant)
export function addWorkoutLog(log) {
  const maxId = Math.max(0, ...db.workout_logs.map((l) => l.id));
  db.workout_logs.push({ id: maxId + 1, ...log });
}

// Record d'un exercice : la série avec la plus lourde charge (exercice chargé)
// ou le plus de répétitions / secondes (poids du corps). null si jamais fait.
export function getRecord(exerciseId) {
  const sets = getExerciseHistory(exerciseId).flatMap((entry) => entry.sets);
  if (sets.length === 0) {
    return null;
  }
  const score = (set) => (set.load_kg !== null ? set.load_kg : set.reps_done);
  return sets.reduce((best, set) => (score(set) > score(best) ? set : best));
}
