package com.doko972.dokoworkout.ui.components

import android.app.Activity
import androidx.compose.runtime.Composable
import androidx.compose.runtime.SideEffect
import androidx.compose.ui.platform.LocalView
import androidx.core.view.WindowCompat

// Icônes de la barre d'état (heure, batterie) et de navigation : blanches sur un écran sombre, noires sinon.
// Appelé une seule fois, dans DokoNavHost, qui sait quel écran et quel thème sont affichés.
@Composable
fun SystemBarIcons(darkBackground: Boolean) {
    val view = LocalView.current
    SideEffect {
        val bars = WindowCompat.getInsetsController((view.context as Activity).window, view)
        bars.isAppearanceLightStatusBars = !darkBackground
        bars.isAppearanceLightNavigationBars = !darkBackground
    }
}
