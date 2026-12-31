package com.doko972.dokoworkout

import android.app.PictureInPictureParams
import android.os.Build
import android.os.Bundle
import android.graphics.Color
import androidx.activity.ComponentActivity
import androidx.activity.SystemBarStyle
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import com.doko972.dokoworkout.data.SyncWorker
import com.doko972.dokoworkout.ui.navigation.DokoNavHost

// Point d'entrée de l'app : affiche la navigation (qui applique le thème du compte)
class MainActivity : ComponentActivity() {
    // Réglages de la mini-fenêtre tant que l'écran d'exercice est affiché (null ailleurs : pas de mini-fenêtre)
    var pipParamsOnLeave: PictureInPictureParams? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // À chaque ouverture de l'app : tente d'envoyer les séances en attente (rien à faire si la file est vide).
        // Ici et pas dans DokoApp, que WorkManager recrée aussi quand il lance la tâche en arrière-plan.
        SyncWorker.enqueue(applicationContext)
        // L'app dessine derrière les barres du système, sans suivre le mode sombre du téléphone.
        // La couleur de leurs icônes est ensuite réglée selon l'écran et le thème (SystemBarIcons).
        enableEdgeToEdge(
            statusBarStyle = SystemBarStyle.light(Color.TRANSPARENT, Color.TRANSPARENT),
            navigationBarStyle = SystemBarStyle.light(Color.TRANSPARENT, Color.TRANSPARENT),
        )
        setContent {
            DokoNavHost()
        }
    }

    // Appelé quand on quitte l'app (bouton Accueil, geste, autre app). Android 12 et plus ouvre la mini-fenêtre
    // tout seul (autoEnter) ; avant Android 12, il faut le demander ici.
    override fun onUserLeaveHint() {
        super.onUserLeaveHint()
        val params = pipParamsOnLeave ?: return
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.S) {
            runCatching { enterPictureInPictureMode(params) }   // refusé si l'option est coupée dans les réglages
        }
    }
}
