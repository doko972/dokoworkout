/* ==========================================================================
   Écran de connexion (visuel seulement : aucune vérification).
   Le bouton mène à l'écran indiqué dans data-redirect (voir app.js).
   ========================================================================== */

export function renderLogin() {
  return `
    <section class="screen screen--auth">
      <a class="back-link" href="#/accueil">← Retour</a>

      <h1 class="logo">DokoWorkout</h1>
      <h2>Connexion</h2>

      <form class="stack" data-redirect="/seances">
        <div class="field">
          <label class="field__label" for="login-email">E-mail</label>
          <input class="field__input" id="login-email" type="email" autocomplete="email" placeholder="david@exemple.fr">
        </div>

        <div class="field">
          <label class="field__label" for="login-password">Mot de passe</label>
          <input class="field__input" id="login-password" type="password" autocomplete="current-password">
        </div>

        <a class="text-link" href="#/connexion">Mot de passe oublié ?</a>

        <button class="btn btn--primary btn--block" type="submit">Se connecter</button>
      </form>

      <p class="screen__footer">
        Pas encore de compte ? <a class="text-link" href="#/inscription">S'inscrire</a>
      </p>
    </section>
  `;
}
