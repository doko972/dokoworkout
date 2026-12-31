package com.doko972.dokoworkout.ui.theme

import androidx.compose.runtime.Composable
import androidx.compose.runtime.Immutable
import androidx.compose.runtime.ReadOnlyComposable
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.graphics.Color

// Couleurs de la charte qui n'ont pas de place dans le ColorScheme de Material 3.
// Les noms disent à quoi la couleur sert, pas sa teinte : chaque thème donne les siennes.
@Immutable
data class DokoColors(
    val accent: Color,        // boutons principaux, jours entraînés, icônes du menu
    val onAccent: Color,      // texte et icônes posés sur l'accent
    val highlight: Color,     // anneaux, courbes, barres, favoris
    val success: Color,       // objectif atteint
    val onBadge: Color,       // texte des pastilles
    val placeholder: Color,   // zone d'image vide, niveau verrouillé
    val cardBorder: Color?,   // bordure des cartes (null : aucune)
    val darkTop: Color,       // écran d'exercice : haut du dégradé
    val darkBottom: Color,    // écran d'exercice : bas du dégradé
    val onDark: Color,        // texte sur l'écran d'exercice
) {
    val onDarkMuted: Color get() = onDark.copy(alpha = 0.65f)   // texte secondaire sur l'écran d'exercice
}

// Couleurs du thème affiché, fournies à tous les écrans par DokoWorkoutTheme
val LocalDokoColors = staticCompositionLocalOf<DokoColors> { error("DokoWorkoutTheme manquant") }

// Vrai si les titres s'affichent en majuscules
val LocalUppercaseTitles = staticCompositionLocalOf { false }

// Dans un écran : DokoTheme.colors.accent, comme MaterialTheme.colorScheme.primary
object DokoTheme {
    val colors: DokoColors
        @Composable @ReadOnlyComposable
        get() = LocalDokoColors.current

    val uppercaseTitles: Boolean
        @Composable @ReadOnlyComposable
        get() = LocalUppercaseTitles.current
}
