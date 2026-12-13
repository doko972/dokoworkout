package com.doko972.dokoworkout.ui.components

import android.app.Activity
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.ui.platform.LocalView
import androidx.core.view.WindowCompat

// À placer dans un écran à fond noir : icônes de la barre d'état (heure, batterie) et de navigation en blanc.
// En quittant l'écran, on remet les icônes sombres du reste de l'app (fond clair).
// Compteur : pendant le passage Exercice -> Fin de séance, les deux écrans existent un instant ;
// on ne remet les icônes sombres que lorsque plus aucun écran noir n'est affiché.
private var darkScreens = 0

@Composable
fun DarkSystemBars() {
    val view = LocalView.current
    DisposableEffect(view) {
        val window = (view.context as Activity).window
        val bars = WindowCompat.getInsetsController(window, view)
        darkScreens++
        bars.isAppearanceLightStatusBars = false
        bars.isAppearanceLightNavigationBars = false
        onDispose {
            darkScreens--
            if (darkScreens == 0) {
                bars.isAppearanceLightStatusBars = true
                bars.isAppearanceLightNavigationBars = true
            }
        }
    }
}
