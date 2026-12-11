package com.doko972.dokoworkout.ui.navigation

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.doko972.dokoworkout.DokoApp
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.exercise.ExerciseScreen
import com.doko972.dokoworkout.ui.home.HomeScreen
import com.doko972.dokoworkout.ui.login.LoginScreen
import com.doko972.dokoworkout.ui.maxes.MaxesScreen
import com.doko972.dokoworkout.ui.program.ChooseProgramScreen
import com.doko972.dokoworkout.ui.register.RegisterScreen
import com.doko972.dokoworkout.ui.workout.WorkoutScreen
import kotlinx.coroutines.launch

// Toute la navigation de l'app : quel écran pour quelle route, et la barre du bas.
// Les écrans encore provisoires (Placeholder) seront remplacés un par un aux étapes suivantes.
@Composable
fun DokoNavHost(navController: NavHostController = rememberNavController()) {
    val container = (LocalContext.current.applicationContext as DokoApp).container
    val repository = container.repository
    val sessionStore = container.sessionStore
    val scope = rememberCoroutineScope()

    // Lecture du jeton enregistré : null tant qu'elle n'est pas finie (une fraction de seconde)
    val isLoggedIn by repository.isLoggedIn.collectAsState(initial = null)
    val loggedIn = isLoggedIn ?: return
    // Premier écran choisi une seule fois, au lancement : Accueil si un jeton existe, sinon Connexion
    val startDestination = remember { if (loggedIn) Routes.HOME else Routes.LOGIN }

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
            startDestination = startDestination,
            modifier = Modifier.padding(innerPadding),
        ) {
            composable(Routes.LOGIN) {
                LoginScreen(
                    onLoggedIn = { navController.goHome() },
                    onGoToRegister = { navController.navigate(Routes.REGISTER) },
                )
            }
            composable(Routes.REGISTER) {
                RegisterScreen(
                    // Nouveau compte : choix du programme (Connexion et Inscription sortent de l'historique)
                    onRegistered = {
                        navController.navigate(Routes.CHOOSE_PROGRAM) { popUpTo(navController.graph.id) { inclusive = true } }
                    },
                    onGoToLogin = { navController.popBackStack() },
                )
            }
            composable(Routes.CHOOSE_PROGRAM) {
                ChooseProgramScreen(onChosen = { navController.navigate(Routes.MAXES) })
            }
            composable(Routes.MAXES) {
                MaxesScreen(onDone = { navController.goHome() })
            }
            composable(Routes.HOME) {
                HomeScreen(
                    onOpenWorkout = { id -> navController.navigate(Routes.workout(id)) },
                    onChooseProgram = { navController.navigate(Routes.CHOOSE_PROGRAM) },
                )
            }
            composable(Routes.SKILLS) { Placeholder("Skills") }
            composable(Routes.PROFILE) {
                Placeholder("Profil") {
                    // Provisoires jusqu'au vrai écran Profil (étape 14)
                    PrimaryButton("Changer de programme", onClick = { navController.navigate(Routes.CHOOSE_PROGRAM) })
                    PrimaryButton("Mes max", onClick = { navController.navigate(Routes.MAXES) })
                    PrimaryButton("Se déconnecter", onClick = {
                        scope.launch {
                            repository.logout()
                            // Retour à la connexion en vidant tout l'historique
                            navController.navigate(Routes.LOGIN) { popUpTo(navController.graph.id) { inclusive = true } }
                        }
                    })
                }
            }
            composable(Routes.WORKOUT, arguments = listOf(workoutIdArgument)) {
                WorkoutScreen(onStart = { id -> navController.navigate(Routes.exercise(id)) })
            }
            composable(Routes.EXERCISE, arguments = listOf(workoutIdArgument)) { entry ->
                val workoutId = entry.arguments?.getInt("workoutId") ?: 0
                ExerciseScreen(
                    onClose = { navController.popBackStack() },   // retour à la séance, les séries restent en mémoire
                    onFinish = {
                        // Fin de séance à la place de l'exercice : Retour ne rouvre pas une séance terminée
                        navController.navigate(Routes.summary(workoutId)) { popUpTo(Routes.EXERCISE) { inclusive = true } }
                    },
                )
            }
            composable(Routes.SUMMARY, arguments = listOf(workoutIdArgument)) {
                // Provisoire : le vrai écran (envoi à l'API, progression) arrive à l'étape 13
                val session = sessionStore.current
                Placeholder("Séance terminée") {
                    Text("${session?.sets?.size ?: 0} séries enregistrées en mémoire (envoi à l'API à l'étape 13).")
                    PrimaryButton("Retour à l'accueil", onClick = {
                        sessionStore.clear()
                        navController.goHome()
                    })
                }
            }
        }
    }
}

// Paramètre {workoutId} des routes de séance, converti en nombre entier
private val workoutIdArgument = navArgument("workoutId") { type = NavType.IntType }

// Vers Accueil en vidant l'historique : Retour ne réaffiche ni Connexion, ni Inscription, ni Mes max
private fun NavHostController.goHome() {
    navigate(Routes.HOME) { popUpTo(graph.id) { inclusive = true } }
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
