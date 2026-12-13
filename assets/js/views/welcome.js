/* ==========================================================================
   Écran d'accueil : visuel, nom de l'app, accès connexion / inscription.
   Les 3 points du carrousel sont décoratifs dans la maquette.
   ========================================================================== */

export function renderWelcome() {
  return `
    <section class="screen screen--welcome">
      <div class="placeholder placeholder--circle welcome__visual"></div>

      <div class="welcome__text">
        <img class="welcome__logo" src="assets/img/logo.svg" alt="">
        <h1 class="logo">Doko Saiyan</h1>
        <p>Progresse en musculation et en street workout.</p>
      </div>

      <div class="welcome__actions">
        <a class="btn btn--text" href="#/connexion">Connexion</a>
        <div class="dots" aria-hidden="true">
          <span class="dots__dot is-active"></span>
          <span class="dots__dot"></span>
          <span class="dots__dot"></span>
        </div>
        <a class="btn btn--primary" href="#/inscription">Inscription</a>
      </div>
    </section>
  `;
}
