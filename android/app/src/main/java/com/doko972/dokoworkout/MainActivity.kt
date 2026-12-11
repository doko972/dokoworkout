package com.doko972.dokoworkout

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.tooling.preview.Preview
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.theme.DokoWorkoutTheme

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            DokoWorkoutTheme {
                Scaffold(modifier = Modifier.fillMaxSize()) { innerPadding ->
                    ThemeDemo(modifier = Modifier.padding(innerPadding))
                }
            }
        }
    }
}

// Écran provisoire pour vérifier le thème sur le téléphone ; remplacé par la navigation à l'étape 4
@Composable
fun ThemeDemo(modifier: Modifier = Modifier) {
    Column(
        modifier = modifier.fillMaxSize().padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text("DokoWorkout", style = MaterialTheme.typography.headlineLarge)
        DokoCard {
            Text("Prochaine séance", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Text("Tirage", style = MaterialTheme.typography.titleLarge)
            Text("5 exercices · environ 1 h", style = MaterialTheme.typography.bodyLarge)
        }
        Text("82 kg", style = MaterialTheme.typography.displayLarge)
        PrimaryButton(text = "Commencer la séance", onClick = {})
    }
}

@Preview(showBackground = true)
@Composable
fun ThemeDemoPreview() {
    DokoWorkoutTheme {
        ThemeDemo()
    }
}
