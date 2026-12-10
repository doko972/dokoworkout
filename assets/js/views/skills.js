/* ==========================================================================
   Skills street workout : liste des skills (#/skills)
   et détail d'un skill avec son échelle de niveaux (#/skill/:id).
   ========================================================================== */

import { getSkills, getSkill, getCurrentLevel } from '../data.js';
import { formatValue } from '../format.js';

// Avancement sur l'échelle : niveaux déjà validés / nombre de niveaux.
// Ex. niveau 3 en cours sur 4 -> 2 niveaux validés -> 50 %
function skillProgress(skill) {
  const current = getCurrentLevel(skill.id);
  return Math.round(((current.level - 1) / skill.levels.length) * 100);
}

function progressRing(percent) {
  return `<div class="progress-ring" style="--value: ${percent}"><span>${percent}%</span></div>`;
}

function skillCard(skill) {
  const current = getCurrentLevel(skill.id);

  return `
    <a class="card exercise-card" href="#/skill/${skill.id}">
      <div class="placeholder"></div>
      <div class="exercise-card__body">
        <div class="exercise-card__header">
          <h3 class="exercise-card__title">${skill.name}</h3>
          ${progressRing(skillProgress(skill))}
        </div>
        <p class="exercise-card__subtitle">Niv. ${current.level} : ${current.name}</p>
      </div>
    </a>
  `;
}

export function renderSkills() {
  return `
    <header class="section">
      <h1>Skills</h1>
      <p class="exercise-card__subtitle">Progression au poids du corps, niveau par niveau.</p>
    </header>

    <section class="section">
      <div class="grid">
        ${getSkills().map(skillCard).join('')}
      </div>
    </section>
  `;
}

// Une marche de l'échelle : validée, en cours ou verrouillée
function ladderStep(level, currentLevel, measure) {
  let state = 'is-locked';
  let mark = '🔒';
  if (level.level < currentLevel) {
    state = 'is-done';
    mark = '✓';
  } else if (level.level === currentLevel) {
    state = 'is-current';
    mark = level.level;
  }

  return `
    <li class="card ladder__item ${state}">
      <span class="ladder__step">${mark}</span>
      <div>
        <p><strong>Niv. ${level.level} : ${level.name}</strong></p>
        <p class="exercise-card__subtitle">Objectif : ${level.target_sets} × ${formatValue(level.target_value, measure)}</p>
      </div>
      ${state === 'is-current' ? '<span class="badge">En cours</span>' : ''}
    </li>
  `;
}

export function renderSkill(params) {
  const skill = getSkill(Number(params.id));

  if (!skill) {
    return `
      <a class="back-link" href="#/skills">← Skills</a>
      <h1>Skill introuvable</h1>
    `;
  }

  const current = getCurrentLevel(skill.id);

  return `
    <div class="narrow">
    <header class="section stack page-header">
      <a class="back-link" href="#/skills">← Skills</a>
      <div class="exercise-card__header skill-header">
        <div>
          <h1>${skill.name}</h1>
          <p class="exercise-card__subtitle">Niveau ${current.level} sur ${skill.levels.length}</p>
        </div>
        ${progressRing(skillProgress(skill))}
      </div>
    </header>

    <section class="section">
      <div class="placeholder skill-visual"></div>
    </section>

    <section class="section">
      <h2 class="section__title">Échelle de progression</h2>
      <ol class="ladder">
        ${skill.levels.map((level) => ladderStep(level, current.level, skill.measure)).join('')}
      </ol>
    </section>
    </div>
  `;
}
