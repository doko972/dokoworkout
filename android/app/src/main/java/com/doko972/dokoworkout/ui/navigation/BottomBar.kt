package com.doko972.dokoworkout.ui.navigation

import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Star
import androidx.compose.material3.Icon
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.vector.ImageVector

// Les 4 onglets de la barre du bas
private data class Tab(val route: String, val label: String, val icon: ImageVector)

private val tabs = listOf(
    Tab(Routes.HOME, "Accueil", Icons.Filled.Home),
    Tab(Routes.NUTRITION, "Nutrition", Icons.Filled.Favorite),
    Tab(Routes.SKILLS, "Skills", Icons.Filled.Star),
    Tab(Routes.PROFILE, "Profil", Icons.Filled.Person),
)

// Vrai si l'écran affiché est un onglet (la barre n'apparaît que sur ces écrans)
fun isTab(route: String?) = tabs.any { it.route == route }

@Composable
fun BottomBar(currentRoute: String?, onTabClick: (String) -> Unit) {
    NavigationBar {
        tabs.forEach { tab ->
            NavigationBarItem(
                selected = currentRoute == tab.route,
                onClick = { onTabClick(tab.route) },
                icon = { Icon(tab.icon, contentDescription = null) },
                label = { Text(tab.label) },
            )
        }
    }
}
