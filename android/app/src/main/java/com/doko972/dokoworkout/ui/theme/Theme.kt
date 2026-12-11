package com.doko972.dokoworkout.ui.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable

// Thème clair de la maquette : fond gris très clair, cartes blanches, accent bleu clair.
// Pas de couleurs dynamiques Android 12+ : l'app garde toujours sa charte.
// L'écran d'exercice (fond noir) aura ses propres couleurs.
private val ColorScheme = lightColorScheme(
    primary = Accent,
    onPrimary = OnDark,
    background = Bg,
    onBackground = TextMain,
    surface = CardSurface,
    onSurface = TextMain,
    surfaceVariant = Bg,
    surfaceContainer = CardSurface,       // fond de la barre du bas
    secondaryContainer = AccentLight,     // pastille de l'onglet sélectionné
    onSecondaryContainer = TextMain,
    onSurfaceVariant = TextMuted,
    error = Danger,
    onError = OnDark,
)

@Composable
fun DokoWorkoutTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = ColorScheme,
        typography = Typography,
        shapes = Shapes,
        content = content,
    )
}
