package com.doko972.dokoworkout.ui.theme

import androidx.compose.ui.graphics.Color

// Couleurs de la maquette (assets/css/variables.css), mêmes noms.
// Lues seulement par Theme.kt : les écrans passent par MaterialTheme.colorScheme et DokoTheme.colors.
// Identité Doko Saiyan : doré du logo + bleu de la tenue Saiyan, fonds clairs inchangés
val Bg = Color(0xFFF4F4F5)            // fond de page
val CardSurface = Color(0xFFFFFFFF)       // fond des cartes
val TextMain = Color(0xFF1A2550)          // bleu nuit : texte principal, titres, texte des boutons dorés
val TextMuted = Color(0xFF5A5A5A)     // texte secondaire
val Placeholder = Color(0xFF6B6B6B)   // zones d'image grises
val Gold = Color(0xFFFFB629)          // doré : boutons principaux, anneaux
val SaiyanBlue = Color(0xFF2347A8)    // bleu tenue : liens, boutons texte, badges, champs actifs
val SaiyanBlueLight = Color(0xFFDCE3F5) // bleu tenue très pâle : onglet sélectionné, bandeau
val Success = Color(0xFF3DBE7A)       // objectif atteint
val Danger = Color(0xFFE5636B)        // échec, alerte
val Dark = Color(0xFF121212)          // écran d'exercice (haut du dégradé)
val Black = Color(0xFF000000)         // écran d'exercice (bas du dégradé)
val OnDark = Color(0xFFFFFFFF)        // texte sur fond sombre
