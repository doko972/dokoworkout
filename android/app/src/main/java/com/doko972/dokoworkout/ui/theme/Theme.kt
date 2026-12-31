package com.doko972.dokoworkout.ui.theme

import androidx.compose.material3.ColorScheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.Typography
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider

// Tout ce qui change d'un thème à l'autre
data class AppTheme(
    val colorScheme: ColorScheme,
    val colors: DokoColors,
    val typography: Typography,
    val shapes: Shapes,
    val uppercaseTitles: Boolean,
)

// Thème « Doko Saiyan », clair comme la maquette : fond gris très clair, cartes blanches.
// primary = bleu tenue (boutons texte, champs, badges) : lisible sur blanc, contrairement au doré.
// Le doré (boutons principaux, anneaux) et les couleurs de l'écran d'exercice sont dans SaiyanColors.
// Pas de couleurs dynamiques Android 12+ : l'app garde toujours sa charte.
private val SaiyanColorScheme = lightColorScheme(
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
    highlight = Gold,
    success = Success,
    onBadge = OnDark,
    placeholder = Placeholder,
    cardBorder = null,
    darkTop = Dark,
    darkBottom = Black,
    onDark = OnDark,
)

private val SaiyanTheme = AppTheme(SaiyanColorScheme, SaiyanColors, Typography, Shapes, uppercaseTitles = false)

// theme : valeur du compte dans le back-office (users.theme). Une valeur inconnue donne Doko Saiyan.
// nutrition : vrai sur les écrans Nutrition, qui ont leur palette verte dans le thème Elenath.
fun appTheme(theme: String, nutrition: Boolean): AppTheme = when {
    theme != "elenath" -> SaiyanTheme
    nutrition -> ElenathNutritionTheme
    else -> ElenathTheme
}

@Composable
fun DokoWorkoutTheme(theme: AppTheme, content: @Composable () -> Unit) {
    CompositionLocalProvider(LocalDokoColors provides theme.colors, LocalUppercaseTitles provides theme.uppercaseTitles) {
        MaterialTheme(
            colorScheme = theme.colorScheme,
            typography = theme.typography,
            shapes = theme.shapes,
            content = content,
        )
    }
}
