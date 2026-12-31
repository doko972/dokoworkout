package com.doko972.dokoworkout.ui.progress

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.BestSet
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LineChart
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatBest
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.shortDate

// Courbes de progression d'un exercice : charge et répétitions de la meilleure série de chaque séance
@Composable
fun ProgressScreen(viewModel: ProgressViewModel = viewModel(factory = ProgressViewModel.Factory)) {
    val state = viewModel.state
    val progress = state.progress

    if (progress == null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    val points = progress.points
    val measure = progress.measure
    val dates = points.map { it.performedOn }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title(progress.exercise.name)

        if (points.isEmpty()) {
            Text("Pas encore de séance avec cet exercice.", style = MaterialTheme.typography.bodyLarge)
            return@Column
        }
        Text(
            "${points.size} séance${if (points.size > 1) "s" else ""} · depuis le ${shortDate(points.first().performedOn)}",
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
        )
        if (points.size == 1) {
            Text("Refais cet exercice pour voir ta courbe se dessiner.", style = MaterialTheme.typography.bodyLarge)
        }

        // Charge : seulement pour un exercice avec charge (au moins une série chargée)
        val loads = points.mapNotNull { it.loadKg }
        if (loads.size == points.size) {
            ChartCard("Charge", gain(loads, " kg")) { LineChart(loads, dates, " kg") }
        }

        val repsTitle = if (measure == "seconds") "Durée" else "Répétitions"
        val repsUnit = if (measure == "seconds") " s" else ""
        val reps = points.map { it.reps.toDouble() }
        ChartCard(repsTitle, gain(reps, repsUnit)) { LineChart(reps, dates, repsUnit) }

        // Détail, de la plus récente à la plus ancienne
        Text("Meilleure série de chaque séance", style = MaterialTheme.typography.titleMedium)
        DokoCard {
            points.reversed().forEachIndexed { index, point -> PointRow(point, measure, divider = index > 0) }
        }
    }
}

@Composable
private fun ChartCard(title: String, gain: String?, chart: @Composable () -> Unit) {
    DokoCard {
        Row(modifier = Modifier.fillMaxWidth().padding(bottom = 12.dp)) {
            Text(title, style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f))
            gain?.let { Text(it, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold) }
        }
        chart()
    }
}

@Composable
private fun PointRow(point: BestSet, measure: String, divider: Boolean) {
    if (divider) HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp))
    Row(modifier = Modifier.fillMaxWidth()) {
        Text(shortDate(point.performedOn), style = MaterialTheme.typography.bodyLarge, modifier = Modifier.weight(1f))
        Text(formatBest(point.loadKg, point.reps, measure), style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Bold)
    }
}

// Écart entre la première et la dernière séance : "+12,5 kg", "−2", "=" ; rien avec une seule séance
private fun gain(values: List<Double>, unit: String): String? {
    if (values.size < 2) return null
    val diff = values.last() - values.first()
    return when {
        diff > 0 -> "+${formatNumber(diff)}$unit"
        diff < 0 -> "−${formatNumber(-diff)}$unit"
        else -> "="
    }
}
