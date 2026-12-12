# DokoWorkout

Maquette fonctionnelle (HTML, CSS, JavaScript sans framework) d'une application de musculation et de street workout, pour un usage personnel.

Le dépôt contient aussi le back-office Laravel (`backoffice/`, API Sanctum) et l'application Android en Kotlin (`android/`) qui consomme cette API.

## Application Android (`android/`)

Kotlin, Jetpack Compose, Navigation Compose, Retrofit + kotlinx.serialization, DataStore (jeton). Ouvrir le dossier `android/` dans Android Studio.

1. Lancer le back-office joignable depuis le réseau : `php artisan serve --host=0.0.0.0 --port=8000` (dans `backoffice/`).
2. Ajouter l'adresse de l'API dans `android/local.properties` (fichier non versionné), avec l'IP du PC (`ipconfig`) :
   `api.base.url=http://192.168.1.20:8000/api/`
3. Téléphone sur le même Wi-Fi, débogage USB activé, puis ▶ Run dans Android Studio.

La version debug autorise le `http` non chiffré (`src/debug/res/xml/network_security_config.xml`) ; la version release l'interdit.

### Hors ligne

L'app reste utilisable sans le back-office (hors du Wi-Fi de la maison, PC éteint) :

- **Lecture** : chaque réponse de l'API est copiée dans `files/offline/*.json` (`data/OfflineCache.kt`). Sans réseau, l'app affiche cette copie avec un bandeau « Hors ligne · données du … ». À l'ouverture de l'Accueil en ligne, le détail des séances du programme et de l'historique récent est téléchargé à l'avance.
- **Séances terminées** : gardées dans `files/pending-logs.json` (`data/PendingLogs.kt`), avec leur date et un `client_id` (UUID), puis envoyées dans l'ordre à `POST /api/workouts/{id}/logs`. Le serveur ignore un `client_id` déjà reçu : jamais de doublon.
- **Envoi automatique** : `data/SyncWorker.kt` (WorkManager), dès qu'il y a du réseau et à chaque ouverture de l'app ; réessai de plus en plus espacé si le back-office ne répond pas.
- **Séance en cours** : enregistrée dans `files/active-session.json` à chaque série, reprise depuis l'Accueil après une fermeture de l'app.
- **En ligne uniquement** : connexion, inscription, choix du programme, saisie des max. La progression reste calculée par le serveur, à l'envoi.

## Lancer la maquette

Le projet est servi par WAMP : démarrer WAMP puis ouvrir http://localhost/dokoworkout

La maquette doit passer par un serveur web (WAMP ou Live Server) : en ouvrant `index.html` directement, le navigateur refuse de charger `data/db.json`.

## Données sauvegardées

Le navigateur ne peut pas modifier `data/db.json`. Après chaque séance terminée, toutes les données (nouvelles charges, niveaux, historique) sont sauvegardées dans le `localStorage` du navigateur, et relues à la place de `db.json`.

Pour repartir des données de `db.json` : Profil > « Réinitialiser les données ».

## Organisation

```
dokoworkout/
├── index.html                  point d'entrée unique (menu + zone des écrans)
├── data/
│   └── db.json                 données fictives (format de la future API Laravel)
└── assets/
    ├── css/
    │   ├── variables.css       charte graphique (couleurs, typos, espacements)
    │   ├── base.css            remise à zéro et typographie
    │   ├── components.css      boutons, cartes, anneaux, badges, sélecteurs...
    │   └── layout.css          mise en page responsive et écrans plein écran
    └── js/
        ├── app.js              démarrage et routeur (#/seances, #/seance/1...)
        ├── data.js             lecture / écriture des données + localStorage
        ├── session.js          séance en cours et fin de séance
        ├── progression.js      règles de progression
        ├── timer.js            compte à rebours
        ├── format.js           mise en forme française (nombres, dates, durées)
        └── views/              un fichier par écran
            ├── welcome.js      accueil
            ├── login.js        connexion (visuel)
            ├── register.js     inscription (visuel)
            ├── dashboard.js    tableau de bord
            ├── workout.js      détail d'une séance
            ├── exercise.js     exercice en cours
            ├── rest-overlay.js minuteur de repos
            ├── summary.js      fin de séance
            ├── skills.js       liste et détail des skills
            └── profile.js      profil, historique, records
```

## Progression

- **Exercices chargés** : chaque exercice du programme a un incrément (`increment_type` = `kg` ou `percent`, `increment_value`). Si toutes les séries prévues sont réussies, la charge de la séance suivante augmente de cet incrément (arrondi au 0,5 kg pour un pourcentage). Sinon elle reste identique.
- **Exercices au poids du corps** : chaque skill a une échelle de niveaux. L'objectif du niveau atteint débloque le niveau suivant.
