package com.doko972.dokoworkout

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import com.doko972.dokoworkout.ui.navigation.DokoNavHost
import com.doko972.dokoworkout.ui.theme.DokoWorkoutTheme

// Point d'entrée de l'app : applique le thème et affiche la navigation
class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            DokoWorkoutTheme {
                DokoNavHost()
            }
        }
    }
}
