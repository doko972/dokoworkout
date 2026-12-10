/* ==========================================================================
   Écran d'inscription (visuel seulement : aucun compte n'est créé).
   ========================================================================== */

export function renderRegister() {
  return `
    <section class="screen screen--auth">
      <a class="back-link" href="#/accueil">← Retour</a>

      <h1 class="logo">DokoWorkout</h1>
      <h2>Inscription</h2>

      <form class="stack" data-redirect="/seances">
        <div class="field">
          <label class="field__label" for="register-name">Nom</label>
          <input class="field__input" id="register-name" type="text" autocomplete="name" placeholder="David">
        </div>

        <div class="field">
          <label class="field__label" for="register-email">E-mail</label>
          <input class="field__input" id="register-email" type="email" autocomplete="email" placeholder="david@exemple.fr">
        </div>

        <div class="field">
          <label class="field__label" for="register-password">Mot de passe</label>
          <input class="field__input" id="register-password" type="password" autocomplete="new-password">
        </div>

        <div class="field">
          <label class="field__label" for="register-password-confirm">Confirmer le mot de passe</label>
          <input class="field__input" id="register-password-confirm" type="password" autocomplete="new-password">
        </div>

        <button class="btn btn--primary btn--block" type="submit">Créer mon compte</button>
      </form>

      <p class="screen__footer">
        Déjà un compte ? <a class="text-link" href="#/connexion">Se connecter</a>
      </p>
    </section>
  `;
}
