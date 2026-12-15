package com.doko972.dokoworkout

import android.os.Build
import android.os.Bundle
import android.graphics.Color
import androidx.activity.ComponentActivity
import androidx.activity.SystemBarStyle
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import com.doko972.dokoworkout.data.SyncWorker
import com.doko972.dokoworkout.ui.exercise.pipParams
import com.doko972.dokoworkout.ui.navigation.DokoNavHost
import com.doko972.dokoworkout.ui.theme.DokoWorkoutTheme

// Point d'entrée de l'app : applique le thème et affiche la navigation
class MainActivity : ComponentActivity() {
    // Vrai tant que l'écran d'exercice est affiché : quitter l'app ouvre alors la mini-fenêtre
    var pipOnLeave = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // À chaque ouverture de l'app : tente d'envoyer les séances en attente (rien à faire si la file est vide).
        // Ici et pas dans DokoApp, que WorkManager recrée aussi quand il lance la tâche en arrière-plan.
        SyncWorker.enqueue(applicationContext)
        // L'app est en thème clair : icônes sombres dans les barres du système, même si le téléphone est en mode sombre
        // (par défaut, Android les met en blanc en mode sombre et elles deviennent illisibles sur nos fonds clairs).
        enableEdgeToEdge(
            statusBarStyle = SystemBarStyle.light(Color.TRANSPARENT, Color.TRANSPARENT),
            navigationBarStyle = SystemBarStyle.light(Color.TRANSPARENT, Color.TRANSPARENT),
        )
        setContent {
            DokoWorkoutTheme {
                DokoNavHost()
            }
        }
    }

    // Appelé quand on quitte l'app (bouton Accueil, geste, autre app). Android 12 et plus ouvre la mini-fenêtre
    // tout seul (autoEnter) ; avant Android 12, il faut le demander ici.
    override fun onUserLeaveHint() {
        super.onUserLeaveHint()
        if (pipOnLeave && Build.VERSION.SDK_INT < Build.VERSION_CODES.S) {
            runCatching { enterPictureInPictureMode(pipParams(autoEnter = false)) }   // refusé si l'option est coupée dans les réglages
        }
    }
}
