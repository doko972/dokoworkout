package com.doko972.dokoworkout.ui.home

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.WorkoutLog
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.ProgressRing
import com.doko972.dokoworkout.ui.shortDate
import com.doko972.dokoworkout.ui.todayText

// Accueil, d'après dashboard.js : prochaine séance mise en avant + les séances du programme actif
@Composable
fun HomeScreen(
    onOpenWorkout: (Int) -> Unit,
    onChooseProgram: () -> Unit,
    onResumeWorkout: (Int) -> Unit,
    viewModel: HomeViewModel = viewModel(factory = HomeViewModel.Factory),
) {
    val state = viewModel.state

    if (state.loading || state.error != null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Column {
            Text(todayText(), style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Text("Bonjour ${state.userName}", style = MaterialTheme.typography.titleLarge)
        }

        // Séance commencée puis interrompue (app fermée, autre écran) : on la reprend là où on en était
        viewModel.inProgress?.let { session ->
            DokoCard {
                Text("Séance en cours", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text(session.workout.name, style = MaterialTheme.typography.titleLarge)
                Text(
                    "${session.line.exercise.name} · ${session.sets.size} séries faites",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 4.dp, bottom = 16.dp),
                )
                PrimaryButton("Reprendre la séance", onClick = { onResumeWorkout(session.workout.id) })
            }
        }

        Text("Prochaine séance", style = MaterialTheme.typography.titleMedium)
        val next = state.next
        if (next == null) {
            DokoCard {
                Text("Tu n'as pas encore de programme.", style = MaterialTheme.typography.bodyLarge)
                PrimaryButton("Choisir un programme", onClick = onChooseProgram, modifier = Modifier.padding(top = 16.dp))
            }
        } else {
            DokoCard(withImage = true, imageUrl = next.imageUrl) {
                Text(next.name, style = MaterialTheme.typography.titleLarge)
                Text(
                    "${next.lines.size} exercices · ${lastTimeText(state.lastLogs[next.id], state.pendingDates[next.id])}",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 4.dp, bottom = 16.dp),
                )
                PrimaryButton("Voir la séance", onClick = { onOpenWorkout(next.id) })
            }

            Text("Mes séances", style = MaterialTheme.typography.titleMedium)
            state.workouts.forEach { workout ->
                val log = state.lastLogs[workout.id]
                DokoCard(modifier = Modifier.clickable { onOpenWorkout(workout.id) }, withImage = true, imageUrl = workout.imageUrl) {
                    Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(workout.name, style = MaterialTheme.typography.titleMedium)
                            Text(lastTimeText(log, state.pendingDates[workout.id]), style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        ProgressRing(log?.completion ?: 0)
                    }
                }
            }
        }
    }
}

// "Dernière fois : 4 déc. · 95 %", "Dernière fois : 12 déc. · en attente d'envoi" ou "Jamais réalisée"
private fun lastTimeText(log: WorkoutLog?, pendingDate: String?): String = when {
    pendingDate != null -> "Dernière fois : ${shortDate(pendingDate)} · en attente d'envoi"
    log == null -> "Jamais réalisée"
    else -> "Dernière fois : ${shortDate(log.performedOn)} · ${log.completion} %"
}
