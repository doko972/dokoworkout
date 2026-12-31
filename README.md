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
- **Séances terminées** : gardées dans `files/pending-logs.json` (`data/PendingQueue.kt`), avec leur date et un `client_id` (UUID), puis envoyées dans l'ordre à `POST /api/workouts/{id}/logs`. Le serveur ignore un `client_id` déjà reçu : jamais de doublon.
- **Cardio** : les protocoles du coach tapis terminés suivent le même chemin, dans `files/pending-cardio.json`, vers `POST /api/cardio`.
- **Envoi automatique** : `data/SyncWorker.kt` (WorkManager), dès qu'il y a du réseau et à chaque ouverture de l'app ; réessai de plus en plus espacé si le back-office ne répond pas.
- **Séance en cours** : enregistrée dans `files/active-session.json` à chaque série, reprise depuis l'Accueil après une fermeture de l'app.
- **En ligne uniquement** : connexion, inscription, choix du programme, saisie des max. La progression reste calculée par le serveur, à l'envoi.

## Back-office en ligne (Hostinger)

Le back-office tourne sur un hébergement mutualisé Hostinger, en HTTPS. Dans `android/local.properties`, l'app pointe vers lui :
`api.base.url=https://tamacoach.ateliernormandduweb.fr/api/` (le `/` final est obligatoire).

### Organisation sur le serveur

- Le dépôt entier est cloné **hors du dossier web**, dans `~/dokoworkout` : le `.env` n'est donc jamais accessible depuis le navigateur. Les seeders ont aussi besoin de `data/db.json`.
- Le dossier web du site `~/domains/<site>/public_html` est un **lien symbolique** vers `~/dokoworkout/backoffice/public`.
- La lecture du dépôt privé passe par une **clé de déploiement** en lecture seule (`~/.ssh/github_dokoworkout`, déclarée dans `~/.ssh/config` et dans GitHub › Settings › Deploy keys).
- Base MySQL créée dans hPanel. Le `.env` de production (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en https, `APP_LOCALE=fr`, `SESSION_SECURE_COOKIE=true`, accès MySQL, `ADMIN_*`) est protégé par `chmod 600 .env`.

### Particularités de Hostinger

| Problème | Cause | Solution |
|---|---|---|
| `composer install` s'arrête sur « relies on proc_open » | `proc_open` est désactivé, donc Composer ne peut pas lancer les scripts `@php artisan …` | `composer install … --no-scripts`, puis `php artisan package:discover --ansi` à la main |
| `php artisan storage:link` : « undefined function exec() » | `exec` est désactivé | `ln -s ~/dokoworkout/backoffice/storage/app/public ~/dokoworkout/backoffice/public/storage` |
| Navigateur : « Your Composer dependencies require a PHP version >= 8.3.0 » | Le choix de PHP fait dans hPanel ne s'applique pas, car `public_html` est un lien | Ajouter en tête de `public/.htaccess` **sur le serveur uniquement** le bloc ci-dessous, puis `git update-index --skip-worktree backoffice/public/.htaccess` |
| Pas de `npm` sur le serveur | Pas de Node.js sur l'hébergement mutualisé | Construire les assets sur le PC, puis les envoyer avec `scp` |

```apache
<FilesMatch ".(php4|php5|php3|php2|php|phtml)$">
SetHandler application/x-lsphp83
</FilesMatch>
```

Ce bloc ne doit pas être ajouté au dépôt, car il casserait PHP sous WAMP.

### Première installation (résumé)

```bash
cd ~ && git clone git@github.com:doko972/dokoworkout.git
cd ~/dokoworkout/backoffice
composer install --no-dev --optimize-autoloader --no-scripts
php artisan package:discover --ansi
cp .env.example .env && nano .env        # réglages de production
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force              # compte admin, catalogue, programme
chmod 600 .env
ln -s ~/dokoworkout/backoffice/storage/app/public public/storage
cd ~/domains/<site> && rmdir public_html && ln -s ~/dokoworkout/backoffice/public public_html
cd ~/dokoworkout/backoffice && php artisan optimize
```

### Mettre à jour le serveur

En SSH (`ssh -p 65002 <utilisateur>@<ip>`) :

```bash
cd ~/dokoworkout && git pull
cd backoffice
composer install --no-dev --optimize-autoloader --no-scripts
php artisan package:discover --ansi
php artisan migrate --force
php artisan optimize
```

Si le CSS ou le JS a changé, construire les assets sur le PC (PowerShell, dans `backoffice/`) puis les envoyer :

```powershell
npm run build
scp -P 65002 -r public\build <utilisateur>@<ip>:~/dokoworkout/backoffice/public/
```

Ensuite, sur le serveur, remettre les droits standards :

```bash
find public/build -type d -exec chmod 755 {} +
find public/build -type f -exec chmod 644 {} +
```

`php artisan optimize` met la configuration en cache : le relancer après chaque modification du `.env`. Avant un `db:seed`, lancer `php artisan config:clear`, car `env()` renvoie `null` quand la configuration est en cache.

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
