# DokoWorkout

Maquette fonctionnelle (HTML, CSS, JavaScript sans framework) d'une application de musculation et de street workout, pour un usage personnel.

Étapes suivantes prévues : un back-office Laravel (comptes, exercices, séries, chrono) et une application Android en Kotlin qui consommera son API.

## Lancer la maquette

Le projet est servi par WAMP : démarrer WAMP puis ouvrir http://localhost/dokoworkout

La maquette doit passer par un serveur web (WAMP ou Live Server) : en ouvrant `index.html` directement, le navigateur refuse de charger `data/db.json`.

## Données sauvegardées

Le navigateur ne peut pas modifier `data/db.json`. Après chaque séance terminée, toutes les données (nouvelles charges, niveaux, historique) sont sauvegardées dans le `localStorage` du navigateur, et relues à la place de `db.json`.

Pour repartir des données de `db.json`, taper dans la console du navigateur (F12) :

```
localStorage.removeItem('dokoworkout-db')
```

## Organisation

```
dokoworkout/
├── index.html              point d'entrée unique
├── data/
│   └── db.json             données fictives (format de la future API Laravel)
└── assets/
    ├── css/
    │   ├── variables.css   charte graphique (couleurs, typos, espacements)
    │   └── base.css        remise à zéro et typographie
    └── js/                 (étapes suivantes)
```

## Progression

- **Exercices chargés** : chaque exercice du programme a un incrément (`increment_type` = `kg` ou `percent`, `increment_value`). Si toutes les séries prévues sont réussies, la charge de la séance suivante augmente de cet incrément (arrondi au 0,5 kg pour un pourcentage). Sinon elle reste identique.
- **Exercices au poids du corps** : chaque skill a une échelle de niveaux. L'objectif du niveau atteint débloque le niveau suivant.
