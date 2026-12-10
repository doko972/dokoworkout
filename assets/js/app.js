/* ==========================================================================
   DokoWorkout - Point d'entrée et routeur
   L'écran affiché dépend de la partie de l'adresse après le # :
   http://localhost/dokoworkout/#/seances  ->  route "/seances"
   Changer le # ne recharge pas la page : on remplace juste le contenu de <main>.
   ========================================================================== */

import { renderWelcome } from './views/welcome.js';
import { renderLogin } from './views/login.js';
import { renderRegister } from './views/register.js';
import { renderDashboard } from './views/dashboard.js';
import { renderWorkout } from './views/workout.js';
import { renderExercise, mountExercise } from './views/exercise.js';
import { renderSummary } from './views/summary.js';
import { renderSkills, renderSkill } from './views/skills.js';
import { renderProfile, mountProfile } from './views/profile.js';
import { loadData } from './data.js';

// Table des routes : adresse -> fonction qui renvoie le HTML de l'écran.
// - ":id" dans une adresse est un paramètre : "#/seance/2" donne params.id = "2"
// - fullscreen: true masque le menu (accueil, connexion, exercice en cours...)
// - nav : lien du menu à mettre en surbrillance (par défaut, l'adresse elle-même)
// - mount : fonction appelée après l'affichage, pour brancher les boutons.
//   Elle peut renvoyer une fonction de nettoyage (arrêt des minuteurs...)
//   appelée quand on quitte l'écran.
const routes = {
  '/accueil': { render: renderWelcome, fullscreen: true },
  '/connexion': { render: renderLogin, fullscreen: true },
  '/inscription': { render: renderRegister, fullscreen: true },
  '/seances': { render: renderDashboard },
  '/seance/:id': { render: renderWorkout, nav: '/seances' },
  '/seance/:id/exercice/:n': { render: renderExercise, mount: mountExercise, fullscreen: true },
  '/seance/:id/fin': { render: renderSummary, fullscreen: true },
  '/skills': { render: renderSkills },
  '/skill/:id': { render: renderSkill, nav: '/skills' },
  '/profil': { render: renderProfile, mount: mountProfile },
};

const DEFAULT_ROUTE = '/accueil';

// Cherche la route qui correspond à l'adresse, segment par segment.
// "/seance/2" et "/seance/:id" -> { pattern: "/seance/:id", params: { id: "2" } }
function matchRoute(path) {
  const pathParts = path.split('/');

  for (const pattern of Object.keys(routes)) {
    const patternParts = pattern.split('/');
    if (patternParts.length !== pathParts.length) {
      continue;
    }

    const params = {};
    const matches = patternParts.every((part, i) => {
      if (part.startsWith(':')) {
        params[part.slice(1)] = pathParts[i];
        return true;
      }
      return part === pathParts[i];
    });

    if (matches) {
      return { pattern, params };
    }
  }
  return null;
}

// Nettoyage de l'écran précédent (renvoyé par sa fonction mount)
let cleanup = null;

function router() {
  if (cleanup) {
    cleanup();
    cleanup = null;
  }

  // "#/seances" -> "/seances" (route par défaut si l'adresse n'a pas de #)
  const path = location.hash.slice(1) || DEFAULT_ROUTE;

  // Route inconnue (écran pas encore créé) -> écran par défaut
  const match = matchRoute(path) || { pattern: DEFAULT_ROUTE, params: {} };
  const route = routes[match.pattern];
  document.getElementById('app').innerHTML = route.render(match.params);
  if (route.mount) {
    cleanup = route.mount(match.params) || null;
  }

  // La classe is-fullscreen sur <body> cache le menu (voir layout.css)
  document.body.classList.toggle('is-fullscreen', route.fullscreen === true);

  // Met en surbrillance le lien du menu correspondant à l'écran affiché
  const activeLink = '#' + (route.nav || match.pattern);
  document.querySelectorAll('.nav__link').forEach((link) => {
    link.classList.toggle('is-active', link.getAttribute('href') === activeLink);
  });

  window.scrollTo(0, 0);
}

// Formulaires de la maquette : rien n'est envoyé, on va simplement à l'écran
// indiqué par l'attribut data-redirect du <form>.
document.addEventListener('submit', (event) => {
  const target = event.target.dataset.redirect;
  if (target) {
    event.preventDefault();
    location.hash = target;
  }
});

// On attend que db.json soit chargé avant d'afficher le premier écran
await loadData();

// Relance le routeur à chaque changement de # et au premier chargement
window.addEventListener('hashchange', router);
router();
