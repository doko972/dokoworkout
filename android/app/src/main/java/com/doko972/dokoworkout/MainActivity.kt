package com.doko972.dokoworkout

import android.os.Bundle
import android.graphics.Color
import androidx.activity.ComponentActivity
import androidx.activity.SystemBarStyle
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import com.doko972.dokoworkout.data.SyncWorker
import com.doko972.dokoworkout.ui.navigation.DokoNavHost
import com.doko972.dokoworkout.ui.theme.DokoWorkoutTheme

// Point d'entrée de l'app : applique le thème et affiche la navigation
class MainActivity : ComponentActivity() {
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
}
