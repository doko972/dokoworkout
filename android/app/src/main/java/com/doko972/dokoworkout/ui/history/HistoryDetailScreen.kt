package com.doko972.dokoworkout.ui.history

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatDuration
import com.doko972.dokoworkout.ui.formatFeedback
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.shortDate

// Détail d'une séance passée : une carte par exercice avec ses séries
@Composable
fun HistoryDetailScreen(viewModel: HistoryDetailViewModel = viewModel(factory = HistoryDetailViewModel.Factory)) {
    val state = viewModel.state
    val log = state.log

    if (log == null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title(log.workout.name)
        Text(
            "${shortDate(log.performedOn)} · ${formatDuration(log.durationSeconds)} · ${log.completion} % de réussite",
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
        )

        // Séries regroupées par exercice, dans l'ordre où elles ont été faites
        log.sets.groupBy { it.exerciseId }.values.forEach { sets ->
            DokoCard {
                Text(sets.first().exercise, style = MaterialTheme.typography.titleMedium)
                sets.forEach { set ->
                    val loadText = set.loadKg?.let { " × ${formatNumber(it)} kg" } ?: ""
                    Text("S${set.setNumber} : ${set.repsDone}$loadText", style = MaterialTheme.typography.bodyLarge)
                }
                log.feedback.find { it.exerciseId == sets.first().exerciseId }?.let {
                    Text(formatFeedback(it), style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
        }
    }
}
