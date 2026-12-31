package com.doko972.dokoworkout.ui.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider

// Thème clair de la maquette : fond gris très clair, cartes blanches.
// primary = bleu tenue (boutons texte, champs, badges) : lisible sur blanc, contrairement au doré.
// Le doré (boutons principaux, anneaux) et les couleurs de l'écran d'exercice sont dans SaiyanColors.
// Pas de couleurs dynamiques Android 12+ : l'app garde toujours sa charte.
private val ColorScheme = lightColorScheme(
    primary = SaiyanBlue,
    onPrimary = OnDark,
    background = Bg,
    onBackground = TextMain,
    surface = CardSurface,
    onSurface = TextMain,
    surfaceVariant = Bg,
    surfaceContainer = CardSurface,       // fond de la barre du bas
    secondaryContainer = SaiyanBlueLight,     // pastille de l'onglet sélectionné
    onSecondaryContainer = TextMain,
    onSurfaceVariant = TextMuted,
    error = Danger,
    onError = OnDark,
)

private val SaiyanColors = DokoColors(
    accent = Gold,
    onAccent = TextMain,
    success = Success,
    placeholder = Placeholder,
    darkTop = Dark,
    darkBottom = Black,
    onDark = OnDark,
)

@Composable
fun DokoWorkoutTheme(content: @Composable () -> Unit) {
    CompositionLocalProvider(LocalDokoColors provides SaiyanColors) {
        MaterialTheme(
            colorScheme = ColorScheme,
            typography = Typography,
            shapes = Shapes,
            content = content,
        )
    }
}
