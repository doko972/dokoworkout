package com.doko972.dokoworkout.ui.workout

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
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
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.formatRest
import com.doko972.dokoworkout.ui.formatSets
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Détail d'une séance (workout.js) : chaque exercice avec son objectif du jour
@Composable
fun WorkoutScreen(
    onStart: (Int) -> Unit,
    onStartCardio: (String) -> Unit,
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
        Title(workout.name)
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
            // Protocole d'échauffement du coach tapis (CardioCoach côté serveur)
            OutlinedButton(onClick = { onStartCardio("warm") }, modifier = Modifier.fillMaxWidth().heightIn(min = 48.dp)) { Text("Échauffement sur tapis") }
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

        workout.lines.forEachIndexed { i, line -> ExerciseCard(line, nextName = workout.lines.getOrNull(i + 1)?.exercise?.name) }
        workout.cardio?.let {
            Text("Cardio à la fin : ${it.name}", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        if (workout.paused.isNotEmpty()) {
            Text("En pause : ${workout.paused.joinToString()}", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
private fun ExerciseCard(line: WorkoutLine, nextName: String?) {
    val target = line.target

    // Poids du corps : niveau du skill ; charge : charge prévue + incrément si objectif atteint ; sans charge : séries seules
    val load = target.loadKg
    val text = when {
        target.level != null -> "${target.level.name} · ${formatSets(target)}"
        load != null -> "${formatSets(target)} à ${formatNumber(load)} kg"
        else -> formatSets(target)
    }

    DokoCard(withImage = true, imageUrl = line.exercise.imageUrl, animatedImage = true) {
        Text(line.exercise.name, style = MaterialTheme.typography.titleMedium)
        Text(text, style = MaterialTheme.typography.bodyLarge, modifier = Modifier.padding(vertical = 4.dp))
        line.note?.let { Text(it, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(bottom = 4.dp)) }
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            if (target.level != null) {
                Badge("Niv. ${target.level.level}", MaterialTheme.colorScheme.primary)
            } else if (load != null) {
                val unit = if (line.incrementType == "kg") "kg" else "%"
                Badge("+${formatNumber(line.incrementValue ?: 0.0)} $unit", DokoTheme.colors.success)
            }
            Text(
                if (line.supersetWithNext && nextName != null) "Superset : enchaîner avec $nextName" else "Repos ${formatRest(line.restSeconds)}",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }
    }
}
