/* ==========================================================================
   DokoWorkout - Point d'entrée et routeur
   L'écran affiché dépend de la partie de l'adresse après le # :
   http://localhost/dokoworkout/#/demo  ->  route "/demo"
   Changer le # ne recharge pas la page : on remplace juste le contenu de <main>.
   ========================================================================== */

import { renderDemo } from './views/demo.js';

// Table des routes : adresse -> fonction qui renvoie le HTML de l'écran.
// Les autres écrans seront ajoutés ici au fil des étapes.
const routes = {
  '/demo': renderDemo,
};

const DEFAULT_ROUTE = '/demo';

function router() {
  // "#/demo" -> "/demo" (route par défaut si l'adresse n'a pas de #)
  const path = location.hash.slice(1) || DEFAULT_ROUTE;

  // Route inconnue (écran pas encore créé) -> écran par défaut
  const render = routes[path] || routes[DEFAULT_ROUTE];
  document.getElementById('app').innerHTML = render();

  // Met en surbrillance le lien du menu correspondant à l'écran affiché
  document.querySelectorAll('.nav__link').forEach((link) => {
    link.classList.toggle('is-active', link.getAttribute('href') === '#' + path);
  });

  window.scrollTo(0, 0);
}

// Relance le routeur à chaque changement de # et au premier chargement
window.addEventListener('hashchange', router);
router();
