package com.doko972.dokoworkout.ui.navigation

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.doko972.dokoworkout.BuildConfig
import com.doko972.dokoworkout.DokoApp
import com.doko972.dokoworkout.ui.components.PrimaryButton
import kotlinx.coroutines.launch
import retrofit2.HttpException
import java.io.IOException

// Toute la navigation de l'app : quel écran pour quelle route, et la barre du bas.
// Les écrans sont provisoires (Placeholder) : chacun sera remplacé par le vrai écran à son étape.
@Composable
fun DokoNavHost(navController: NavHostController = rememberNavController()) {
    val backStackEntry by navController.currentBackStackEntryAsState()
    val currentRoute = backStackEntry?.destination?.route

    Scaffold(
        bottomBar = {
            if (isTab(currentRoute)) {
                BottomBar(currentRoute) { route -> navController.navigateToTab(route) }
            }
        },
    ) { innerPadding ->
        NavHost(
            navController = navController,
            startDestination = Routes.LOGIN,   // à l'étape 8 : HOME si un jeton est déjà enregistré
            modifier = Modifier.padding(innerPadding),
        ) {
            composable(Routes.LOGIN) {
                Placeholder("Connexion") {
                    ApiTest()   // provisoire (étape 5) : retiré à l'étape 8
                    PrimaryButton("Se connecter", onClick = {
                        // Connexion réussie : Accueil, et la connexion sort de l'historique (Retour ne la réaffiche pas)
                        navController.navigate(Routes.HOME) { popUpTo(Routes.LOGIN) { inclusive = true } }
                    })
                }
            }
            composable(Routes.HOME) {
                Placeholder("Accueil") {
                    PrimaryButton("Voir la séance 1", onClick = { navController.navigate(Routes.workout(1)) })
                }
            }
            composable(Routes.SKILLS) { Placeholder("Skills") }
            composable(Routes.PROFILE) {
                Placeholder("Profil") {
                    PrimaryButton("Se déconnecter", onClick = {
                        // Retour à la connexion en vidant tout l'historique
                        navController.navigate(Routes.LOGIN) { popUpTo(0) }
                    })
                }
            }
            composable(
                Routes.WORKOUT,
                arguments = listOf(navArgument("workoutId") { type = NavType.IntType }),
            ) { entry ->
                val workoutId = entry.arguments?.getInt("workoutId")
                Placeholder("Séance n° $workoutId") {
                    PrimaryButton("Retour", onClick = { navController.popBackStack() })
                }
            }
        }
    }
}

// Changement d'onglet : Accueil reste à la base de l'historique (Retour depuis Skills ramène à Accueil),
// un seul exemplaire de chaque onglet, et son état (défilement...) est mémorisé quand on en change
private fun NavHostController.navigateToTab(route: String) {
    navigate(route) {
        popUpTo(Routes.HOME) { saveState = true }
        launchSingleTop = true
        restoreState = true
    }
}

// Provisoire : vérifie que le téléphone joint l'API. Sans jeton, GET /api/user doit répondre 401.
@Composable
private fun ApiTest() {
    val api = (LocalContext.current.applicationContext as DokoApp).container.api
    val scope = rememberCoroutineScope()
    var result by remember { mutableStateOf("Adresse : ${BuildConfig.API_BASE_URL}") }

    Text(result, style = MaterialTheme.typography.bodyMedium)
    PrimaryButton("Tester l'API", onClick = {
        result = "Appel en cours…"
        scope.launch {
            result = try {
                api.me()
                "Réponse inattendue : connecté sans jeton ?"
            } catch (e: HttpException) {
                if (e.code() == 401) "API joignable (401 = pas encore connecté, c'est normal)" else "API joignable mais erreur ${e.code()}"
            } catch (e: IOException) {
                "API injoignable : ${e.message}"
            }
        }
    })
}

// Écran provisoire : un titre et éventuellement des boutons pour tester le parcours
@Composable
private fun Placeholder(title: String, actions: @Composable () -> Unit = {}) {
    Column(
        modifier = Modifier.fillMaxSize().padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text(title, style = MaterialTheme.typography.titleLarge)
        actions()
    }
}
