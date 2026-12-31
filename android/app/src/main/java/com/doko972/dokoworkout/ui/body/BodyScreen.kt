package com.doko972.dokoworkout.ui.body

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.BodyMeasurement
import com.doko972.dokoworkout.ui.components.AuthField
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LineChart
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.shortDate
import java.time.LocalDate

// Suivi du corps : saisie du jour, courbe de la valeur choisie, liste des mesures
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun BodyScreen(viewModel: BodyViewModel = viewModel(factory = BodyViewModel.Factory)) {
    val state = viewModel.state

    if (state.loading || state.error != null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title("Mon corps")

        // Courbe : une valeur à la fois, choisie avec les pastilles
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            BodyMetric.entries.forEach { metric ->
                FilterChip(
                    selected = viewModel.metric == metric,
                    onClick = { viewModel.metric = metric },
                    label = { Text(metric.label) },
                )
            }
        }
        val metric = viewModel.metric
        val points = state.measurements.mapNotNull { m -> metric.read(m)?.let { m.measuredOn to it } }
        DokoCard {
            Row(modifier = Modifier.fillMaxWidth().padding(bottom = 12.dp)) {
                Text(metric.label, style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f))
                // Écart entre la première et la dernière mesure
                if (points.size > 1) {
                    val diff = points.last().second - points.first().second
                    val sign = if (diff > 0) "+" else if (diff < 0) "−" else ""
                    Text("$sign${formatNumber(Math.abs(diff))} ${metric.unit}", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                }
            }
            if (points.isEmpty()) {
                Text("Pas encore de mesure : note-la ci-dessous.", style = MaterialTheme.typography.bodyLarge)
            } else {
                LineChart(points.map { it.second }, points.map { it.first }, " ${metric.unit}")
            }
        }

        // Formulaire : aujourd'hui, ou la mesure touchée dans la liste
        DokoCard {
            val isToday = viewModel.date == LocalDate.now().toString()
            Text(
                if (isToday) "Mesure du jour" else "Mesure du ${shortDate(viewModel.date)}",
                style = MaterialTheme.typography.titleMedium,
            )
            Text(
                "Remplis seulement ce que tu as mesuré.",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(bottom = 8.dp),
            )
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                BodyMetric.entries.forEach { m ->
                    AuthField(
                        label = "${m.label} (${m.unit})",
                        value = viewModel.inputs[m].orEmpty(),
                        onValueChange = { viewModel.changeInput(m, it) },
                        keyboardType = KeyboardType.Decimal,
                    )
                }
                ErrorText(viewModel.saveError)
                PrimaryButton(
                    if (viewModel.saving) "Enregistrement…" else "Enregistrer",
                    onClick = viewModel::save,
                    enabled = !viewModel.saving,
                )
                Row {
                    if (!isToday) TextButton(onClick = viewModel::newMeasurement) { Text("Nouvelle mesure") }
                    if (viewModel.existing != null) {
                        TextButton(onClick = viewModel::delete, enabled = !viewModel.saving) {
                            Text("Supprimer", color = MaterialTheme.colorScheme.error)
                        }
                    }
                }
            }
        }

        // Historique des mesures, la plus récente en premier ; un appui la met dans le formulaire
        if (state.measurements.isNotEmpty()) {
            Text("Mes mesures", style = MaterialTheme.typography.titleMedium)
            DokoCard {
                state.measurements.reversed().forEachIndexed { index, measurement ->
                    if (index > 0) HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp))
                    MeasurementRow(measurement, onClick = { viewModel.edit(measurement) })
                }
            }
        }
    }
}

// "15 déc." puis "82,4 kg · taille 88 cm · bras 38 cm"
@Composable
private fun MeasurementRow(measurement: BodyMeasurement, onClick: () -> Unit) {
    val values = BodyMetric.entries.mapNotNull { m ->
        m.read(measurement)?.let { value ->
            if (m == BodyMetric.WEIGHT) "${formatNumber(value)} kg" else "${m.label.lowercase()} ${formatNumber(value)} cm"
        }
    }
    Column(modifier = Modifier.fillMaxWidth().clickable(onClick = onClick)) {
        Text(shortDate(measurement.measuredOn), style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Bold)
        Text(values.joinToString(" · "), style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}
