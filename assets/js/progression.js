/* ==========================================================================
   DokoWorkout - Règles de progression (validées à l'étape 1)
   - Charge : objectif atteint -> charge + incrément (kg, ou % arrondi au 0,5 kg)
   - Poids du corps : objectif atteint -> niveau suivant débloqué
   - % de séance : répétitions faites / prévues, chaque série plafonnée à 100 %
   ========================================================================== */

import { getExercise, getSkill, getSortedLines, getTarget, setLineLoad, setSkillLevel } from './data.js';
import { formatNumber } from './format.js';

// 102.4 -> 102.5 ; 61.2 -> 61
function roundToHalfKg(kg) {
  return Math.round(kg * 2) / 2;
}

// Nouvelle charge après un objectif atteint
export function nextLoad(loadKg, incrementType, incrementValue) {
  if (incrementType === 'kg') {
    return loadKg + incrementValue;
  }
  return roundToHalfKg(loadKg * (1 + incrementValue / 100));
}

// Objectif atteint : toutes les séries prévues faites, chacune avec au moins
// le nombre de répétitions (ou secondes) visé, et au moins la charge prévue
export function isTargetReached(target, sets) {
  if (sets.length < target.sets) {
    return false;
  }
  return sets.slice(0, target.sets).every((set) =>
    set.reps_done >= target.value
    && (target.load_kg === null || set.load_kg >= target.load_kg));
}

// Réussite d'une séance en % (un exercice non fait compte pour 0)
function computeCompletion(lines, targets, allSets) {
  let done = 0;
  let planned = 0;

  lines.forEach((line, i) => {
    const target = targets[i];
    const sets = allSets.filter((s) => s.exercise_id === line.exercise_id);
    for (let n = 0; n < target.sets; n++) {
      const reps = sets[n] ? sets[n].reps_done : 0;
      done += Math.min(reps / target.value, 1);   // série plafonnée à 100 %
      planned += 1;
    }
  });

  return Math.round((done / planned) * 100);
}

// Applique la progression d'une séance terminée et renvoie le bilan :
// { completion, results: [{ name, reached, text }] }
export function applyProgression(workout, allSets) {
  const lines = getSortedLines(workout);

  // Les objectifs sont lus AVANT de modifier les charges et les niveaux
  const targets = lines.map(getTarget);
  const completion = computeCompletion(lines, targets, allSets);

  const results = lines.map((line, i) => {
    const target = targets[i];
    const exercise = getExercise(line.exercise_id);
    const sets = allSets.filter((s) => s.exercise_id === line.exercise_id);
    const reached = isTargetReached(target, sets);

    // Objectif manqué : rien ne change pour la prochaine séance
    if (!reached) {
      const kept = target.level ? 'niveau identique' : 'charge identique';
      return { name: exercise.name, reached, text: `Objectif non atteint : ${kept}` };
    }

    // Poids du corps : niveau suivant, s'il existe
    if (target.level) {
      const skill = getSkill(exercise.skill_id);
      const nextLevel = skill.levels.find((l) => l.level === target.level.level + 1);
      if (!nextLevel) {
        return { name: exercise.name, reached, text: 'Dernier niveau atteint, bravo !' };
      }
      setSkillLevel(skill.id, nextLevel.level);
      return { name: exercise.name, reached, text: `Niveau ${nextLevel.level} débloqué : ${nextLevel.name}` };
    }

    // Charge : nouvelle charge pour la prochaine séance
    const newLoad = nextLoad(target.load_kg, line.increment_type, line.increment_value);
    setLineLoad(line, newLoad);
    return {
      name: exercise.name,
      reached,
      text: `${formatNumber(target.load_kg)} kg → ${formatNumber(newLoad)} kg à la prochaine séance`,
    };
  });

  return { completion, results };
}
