/* ==========================================================================
   Écran de démonstration des composants (validation visuelle).
   Les données sont écrites en dur ici : les vrais écrans liront db.json.
   ========================================================================== */

export function renderDemo() {
  return `
    <section class="section">
      <p class="logo">DokoWorkout</p>
      <h1>Démonstration des composants</h1>
      <p>Titre de carte, texte courant et grand compteur :</p>
      <p class="counter">8x</p>
    </section>

    <section class="section">
      <h2 class="section__title">Boutons</h2>
      <div class="row">
        <button class="btn btn--text">Connexion</button>
        <button class="btn btn--primary">Inscription</button>
      </div>
    </section>

    <section class="section">
      <h2 class="section__title">Cartes exercice et anneaux de progression</h2>
      <div class="grid">
        <article class="card exercise-card">
          <div class="placeholder"></div>
          <div class="exercise-card__body">
            <div class="exercise-card__header">
              <h3 class="exercise-card__title">Traction</h3>
              <div class="progress-ring" style="--value: 60"><span>60%</span></div>
            </div>
            <p class="exercise-card__subtitle">Niv. 3 : Traction stricte</p>
          </div>
        </article>

        <article class="card exercise-card">
          <div class="placeholder"></div>
          <div class="exercise-card__body">
            <div class="exercise-card__header">
              <h3 class="exercise-card__title">Développé couché</h3>
              <div class="progress-ring" style="--value: 100"><span>100%</span></div>
            </div>
            <p class="exercise-card__subtitle">4 × 8 à 80 kg</p>
          </div>
        </article>

        <article class="card exercise-card">
          <div class="placeholder"></div>
          <div class="exercise-card__body">
            <div class="exercise-card__header">
              <h3 class="exercise-card__title">Front lever</h3>
              <div class="progress-ring" style="--value: 0"><span>0%</span></div>
            </div>
            <p class="exercise-card__subtitle">Niv. 1 : Tuck front lever</p>
          </div>
        </article>
      </div>
    </section>

    <section class="section">
      <h2 class="section__title">Badges</h2>
      <div class="row">
        <span class="badge">Niv. 3</span>
        <span class="badge badge--success">+2 kg</span>
      </div>
    </section>

    <section class="section">
      <h2 class="section__title">Panneau sombre (écran d'exercice)</h2>
      <div class="card dark-panel stack" style="padding: var(--space-4); text-align: center;">
        <h3>Développé couché · Série 2/4</h3>
        <p class="counter">80 kg</p>
        <div class="stepper" style="justify-content: center;">
          <button class="stepper__btn" aria-label="Retirer une répétition">−</button>
          <span class="stepper__value">8</span>
          <button class="stepper__btn" aria-label="Ajouter une répétition">+</button>
        </div>
        <button class="btn btn--primary btn--block">Valider la série</button>
      </div>
    </section>
  `;
}
