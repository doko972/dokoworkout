package com.doko972.dokoworkout.ui.workout

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.WorkoutLine
import com.doko972.dokoworkout.ui.components.Badge
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.formatRest
import com.doko972.dokoworkout.ui.formatValue
import com.doko972.dokoworkout.ui.theme.SaiyanBlue
import com.doko972.dokoworkout.ui.theme.Success

// Détail d'une séance (workout.js) : chaque exercice avec son objectif du jour
@Composable
fun WorkoutScreen(
    onStart: (Int) -> Unit,
    viewModel: WorkoutViewModel = viewModel(factory = WorkoutViewModel.Factory),
) {
    val state = viewModel.state
    val workout = state.workout

    if (workout == null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text(workout.name, style = MaterialTheme.typography.titleLarge)
        Text("${workout.lines.size} exercices", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        // Sans exercice, rien à faire : l'écran d'exercice planterait (aucun exercice à afficher)
        if (workout.lines.isEmpty()) {
            Text("Cette séance n'a pas encore d'exercice. Ajoute-les dans le back-office.", style = MaterialTheme.typography.bodyLarge)
        } else {
            val inProgress = viewModel.sessionInProgress
            val other = inProgress?.takeIf { it.workout.id != workout.id }   // autre séance commencée
            var confirmReplace by remember { mutableStateOf(false) }
            val start = {
                viewModel.start()
                onStart(workout.id)
            }
            PrimaryButton(
                if (inProgress != null && other == null) "Reprendre la séance" else "Démarrer la séance",
                onClick = { if (other != null) { confirmReplace = true } else { start() } },
            )
            // Démarrer celle-ci efface l'autre : on demande avant
            if (confirmReplace && other != null) {
                AlertDialog(
                    onDismissRequest = { confirmReplace = false },
                    title = { Text("Une autre séance est en cours") },
                    text = { Text("« ${other.workout.name} » (${other.sets.size} séries faites) sera abandonnée.") },
                    confirmButton = {
                        TextButton(onClick = { confirmReplace = false; start() }) { Text("Démarrer quand même") }
                    },
                    dismissButton = { TextButton(onClick = { confirmReplace = false }) { Text("Annuler") } },
                )
            }
        }

        workout.lines.forEach { line -> ExerciseCard(line) }
    }
}

@Composable
private fun ExerciseCard(line: WorkoutLine) {
    val target = line.target
    val setsAndValue = "${target.sets} × ${formatValue(target.value, target.measure)}"

    // Poids du corps : niveau du skill ; charge : charge prévue + incrément si objectif atteint
    val (text, badge, badgeColor) = if (target.level != null) {
        Triple("${target.level.name} · $setsAndValue", "Niv. ${target.level.level}", SaiyanBlue)
    } else {
        val unit = if (line.incrementType == "kg") "kg" else "%"
        Triple(
            "$setsAndValue à ${formatNumber(target.loadKg ?: 0.0)} kg",
            "+${formatNumber(line.incrementValue ?: 0.0)} $unit",
            Success,
        )
    }

    DokoCard(withImage = true, imageUrl = line.exercise.imageUrl, animatedImage = true) {
        Text(line.exercise.name, style = MaterialTheme.typography.titleMedium)
        Text(text, style = MaterialTheme.typography.bodyLarge, modifier = Modifier.padding(vertical = 4.dp))
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            Badge(badge, badgeColor)
            Text("Repos ${formatRest(line.restSeconds)}", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

