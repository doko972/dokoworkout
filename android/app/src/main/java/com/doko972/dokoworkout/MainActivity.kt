package com.doko972.dokoworkout

import android.os.Bundle
import androidx.activity.ComponentActivity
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
        enableEdgeToEdge()
        setContent {
            DokoWorkoutTheme {
                DokoNavHost()
            }
        }
    }
}
