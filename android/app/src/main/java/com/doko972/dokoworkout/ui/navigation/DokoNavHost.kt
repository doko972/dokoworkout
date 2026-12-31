package com.doko972.dokoworkout.ui.navigation

import androidx.compose.foundation.layout.padding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.luminance
import androidx.compose.ui.platform.LocalContext
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.doko972.dokoworkout.DokoApp
import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.ui.components.OfflineBanner
import com.doko972.dokoworkout.ui.body.BodyScreen
import com.doko972.dokoworkout.ui.calendar.CalendarScreen
import com.doko972.dokoworkout.ui.cardio.CardioRunScreen
import com.doko972.dokoworkout.ui.cardio.CardioScreen
import com.doko972.dokoworkout.ui.components.SystemBarIcons
import com.doko972.dokoworkout.ui.errors.ErrorLogScreen
import com.doko972.dokoworkout.ui.exercise.ExerciseScreen
import com.doko972.dokoworkout.ui.exercise.rememberIsInPip
import com.doko972.dokoworkout.ui.history.HistoryDetailScreen
import com.doko972.dokoworkout.ui.home.HomeScreen
import com.doko972.dokoworkout.ui.login.LoginScreen
import com.doko972.dokoworkout.ui.maxes.MaxesScreen
import com.doko972.dokoworkout.ui.nutrition.AddFoodScreen
import com.doko972.dokoworkout.ui.nutrition.NutritionProfileScreen
import com.doko972.dokoworkout.ui.nutrition.NutritionScreen
import com.doko972.dokoworkout.ui.nutrition.ShoppingScreen
import com.doko972.dokoworkout.ui.nutrition.SummaryScreen
import com.doko972.dokoworkout.ui.profile.ProfileScreen
import com.doko972.dokoworkout.ui.progress.ProgressScreen
import com.doko972.dokoworkout.ui.program.ChooseProgramScreen
import com.doko972.dokoworkout.ui.register.RegisterScreen
import com.doko972.dokoworkout.ui.skills.SkillsScreen
import com.doko972.dokoworkout.ui.summary.SummaryScreen
import com.doko972.dokoworkout.ui.theme.DokoTheme
import com.doko972.dokoworkout.ui.theme.DokoWorkoutTheme
import com.doko972.dokoworkout.ui.theme.appTheme
import com.doko972.dokoworkout.ui.workout.WorkoutScreen

// Toute la navigation de l'app : quel écran pour quelle route, la barre du bas et le thème du compte.
@Composable
fun DokoNavHost(navController: NavHostController = rememberNavController()) {
    val container = (LocalContext.current.applicationContext as DokoApp).container
    val repository = container.repository

    // Lecture du jeton enregistré : null tant qu'elle n'est pas finie (une fraction de seconde)
    val isLoggedIn by repository.isLoggedIn.collectAsState(initial = null)
    val loggedIn = isLoggedIn ?: return
    // Thème du compte (saiyan ou elenath), lui aussi gardé sur le téléphone
    val themeName by repository.theme.collectAsState(initial = null)
    val accountTheme = themeName ?: return
    // Premier écran choisi une seule fois, au lancement : Accueil si un jeton existe, sinon Connexion
    val startDestination = remember { if (loggedIn) Routes.HOME else Routes.LOGIN }

    // Heure de la copie locale affichée quand le back-office est injoignable (null = à jour)
    val offlineSince by repository.offlineSince.collectAsState()

    val backStackEntry by navController.currentBackStackEntryAsState()
    val currentRoute = backStackEntry?.destination?.route

    // Écran affiché, noté avec chaque erreur du journal
    LaunchedEffect(currentRoute) { container.errorLog.screen = currentRoute }

    // Jeton effacé pendant l'utilisation (refusé par le serveur) : retour à Connexion
    LaunchedEffect(loggedIn) {
        if (!loggedIn && currentRoute != null && currentRoute != Routes.LOGIN && currentRoute != Routes.REGISTER) {
            navController.navigate(Routes.LOGIN) { popUpTo(navController.graph.id) { inclusive = true } }
        }
    }

    // Séance interrompue (app fermée par Android, batterie, téléphone redémarré...) : rouverte
    // directement au lancement, là où on en était. Une seule fois : pas après une rotation de l'écran.
    var resumeChecked by rememberSaveable { mutableStateOf(false) }
    LaunchedEffect(Unit) {
        if (!resumeChecked) {
            resumeChecked = true
            val session = container.sessionStore.current
            if (loggedIn && session != null) navController.resume(session)
        }
    }

    // Écrans noirs (exercice, fin de séance, coach tapis en cours) : le fond derrière la barre d'état et la barre de navigation
    // passe en noir lui aussi, sinon l'heure en blanc se retrouve sur le fond clair de l'app
    val darkScreen = currentRoute == Routes.EXERCISE || currentRoute == Routes.SUMMARY || currentRoute == Routes.CARDIO_RUN

    val inPip = rememberIsInPip()

    // Les adresses des écrans Nutrition commencent toutes par « nutrition »
    val theme = appTheme(accountTheme, nutrition = currentRoute?.startsWith(Routes.NUTRITION) == true)
    SystemBarIcons(darkBackground = darkScreen || theme.colorScheme.background.luminance() < 0.5f)

    DokoWorkoutTheme(theme) {
        Scaffold(
            containerColor = if (darkScreen) DokoTheme.colors.darkTop else MaterialTheme.colorScheme.background,
            // Pas de bandeau « hors ligne » dans la mini-fenêtre : la place manque
            topBar = { if (!inPip) OfflineBanner(offlineSince) },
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
                        onResumeWorkout = { container.sessionStore.current?.let { navController.resume(it) } },
                        onOpenErrors = { navController.navigate(Routes.ERRORS) },
                        onOpenCalendar = { navController.navigate(Routes.CALENDAR) },
                        onOpenNutrition = { navController.navigateToTab(Routes.NUTRITION) },
                        onOpenCardio = { navController.navigate(Routes.CARDIO) },
                    )
                }
                composable(Routes.NUTRITION) { entry ->
                    // Drapeau posé par l'écran d'ajout : le jour est relu au retour
                    val changed by entry.savedStateHandle.getStateFlow(NUTRITION_CHANGED, false).collectAsState()
                    NutritionScreen(
                        changed = changed,
                        onChangeHandled = { entry.savedStateHandle[NUTRITION_CHANGED] = false },
                        onAddFood = { date, meal -> navController.navigate(Routes.addFood(date, meal)) },
                        onOpenProfile = { navController.navigate(Routes.NUTRITION_PROFILE) },
                        onOpenSummary = { navController.navigate(Routes.NUTRITION_SUMMARY) },
                        onOpenShopping = { navController.navigate(Routes.SHOPPING) },
                    )
                }
                composable(Routes.NUTRITION_SUMMARY) { SummaryScreen() }
                composable(Routes.SHOPPING) { ShoppingScreen() }
                composable(
                    Routes.ADD_FOOD,
                    arguments = listOf(navArgument("date") { type = NavType.StringType }, navArgument("meal") { type = NavType.StringType }),
                ) {
                    AddFoodScreen(onAdded = {
                        navController.previousBackStackEntry?.savedStateHandle?.set(NUTRITION_CHANGED, true)
                        navController.popBackStack()
                    })
                }
                composable(Routes.SKILLS) { SkillsScreen() }
                composable(Routes.PROFILE) {
                    ProfileScreen(
                        onChangeProgram = { navController.navigate(Routes.CHOOSE_PROGRAM) },
                        onEditMaxes = { navController.navigate(Routes.MAXES) },
                        onOpenLog = { id -> navController.navigate(Routes.historyDetail(id)) },
                        onOpenErrors = { navController.navigate(Routes.ERRORS) },
                        onOpenProgress = { id -> navController.navigate(Routes.progress(id)) },
                        onOpenBody = { navController.navigate(Routes.BODY) },
                        onOpenNutrition = { navController.navigate(Routes.NUTRITION_PROFILE) },
                        // Retour à la connexion en vidant tout l'historique
                        onLoggedOut = { navController.navigate(Routes.LOGIN) { popUpTo(navController.graph.id) { inclusive = true } } },
                    )
                }
                composable(Routes.HISTORY_DETAIL, arguments = listOf(navArgument("logId") { type = NavType.IntType })) {
                    HistoryDetailScreen()
                }
                composable(Routes.ERRORS) { ErrorLogScreen() }
                composable(Routes.BODY) { BodyScreen() }
                composable(Routes.CALENDAR) { CalendarScreen() }
                composable(Routes.CARDIO) { CardioScreen(onStart = { navController.navigate(Routes.cardioRun(it)) }) }
                composable(Routes.CARDIO_RUN, arguments = listOf(navArgument("protocol") { type = NavType.StringType })) {
                    CardioRunScreen(onClose = { navController.popBackStack() })
                }
                composable(Routes.NUTRITION_PROFILE) { NutritionProfileScreen(onOpenBody = { navController.navigate(Routes.BODY) }) }
                composable(Routes.PROGRESS, arguments = listOf(navArgument("exerciseId") { type = NavType.IntType })) {
                    ProgressScreen()
                }
                composable(Routes.WORKOUT, arguments = listOf(workoutIdArgument)) {
                    WorkoutScreen(
                        onStart = { id -> navController.navigate(Routes.exercise(id)) },
                        onStartCardio = { navController.navigate(Routes.cardioRun(it)) },
                    )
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
                    SummaryScreen(
                        onDone = { navController.goHome() },
                        onStartCardio = {
                            navController.goHome()   // Retour, après le cardio, ramène à l'Accueil
                            navController.navigate(Routes.cardioRun(it))
                        },
                    )
                }
            }
        }
    }
}

// Paramètre {workoutId} des routes de séance, converti en nombre entier
private val workoutIdArgument = navArgument("workoutId") { type = NavType.IntType }

// Reprise d'une séance : l'écran de fin si toutes les séries sont faites, sinon l'exercice en cours
// (avec la séance en dessous : « Quitter » y ramène, comme d'habitude)
private fun NavHostController.resume(session: ActiveSession) {
    val id = session.workout.id
    if (session.finishedAt != null) {
        navigate(Routes.summary(id))
    } else {
        navigate(Routes.workout(id))
        navigate(Routes.exercise(id))
    }
}

// Vers Accueil en vidant l'historique : Retour ne réaffiche ni Connexion, ni Inscription, ni Mes max
private fun NavHostController.goHome() {
    navigate(Routes.HOME) { popUpTo(graph.id) { inclusive = true } }
}

// Clé du drapeau « journal modifié » entre l'ajout d'un aliment et l'onglet Nutrition
private const val NUTRITION_CHANGED = "nutritionChanged"

// Changement d'onglet : Accueil reste à la base de l'historique (Retour depuis Skills ramène à Accueil),
// un seul exemplaire de chaque onglet, et son état (défilement...) est mémorisé quand on en change
private fun NavHostController.navigateToTab(route: String) {
    navigate(route) {
        popUpTo(Routes.HOME) { saveState = true }
        launchSingleTop = true
        restoreState = true
    }
}

