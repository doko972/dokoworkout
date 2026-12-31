package com.doko972.dokoworkout.ui.nutrition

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
import com.doko972.dokoworkout.data.model.SummaryDay
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LineChart
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.shortDate
import com.doko972.dokoworkout.ui.theme.DokoTheme
import kotlin.math.roundToInt

// Bilan 14 jours : les constats d'abord (le « pourquoi »), puis les courbes et le détail jour par jour
@Composable
fun SummaryScreen(viewModel: SummaryViewModel = viewModel(factory = SummaryViewModel.Factory)) {
    val summary = viewModel.state.summary
    if (summary == null) {
        LoadState(viewModel.state.loading, viewModel.state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Column {
            Title("Bilan ${SummaryViewModel.DAYS} jours")
            Text(
                "Du ${shortDate(summary.from)} au ${shortDate(summary.to)}",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }

        DokoCard {
            Text("Ce qu'on remarque", style = MaterialTheme.typography.titleMedium, modifier = Modifier.padding(bottom = 8.dp))
            if (summary.insights.isEmpty()) {
                Text("Pas encore assez de données : note tes repas et ton poids quelques jours.", style = MaterialTheme.typography.bodyLarge)
            }
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                summary.insights.forEach { Text("• ${it.text}", style = MaterialTheme.typography.bodyLarge) }
            }
        }

        // Calories mangées : jours notés seulement (un jour vide ferait chuter la courbe à 0)
        val logged = summary.days.filter { it.logged }
        if (logged.isNotEmpty()) {
            DokoCard {
                Text("Calories mangées", style = MaterialTheme.typography.titleMedium)
                val targets = logged.mapNotNull { it.targetKcal }
                if (targets.isNotEmpty()) {
                    Text(
                        "Objectif moyen : ${targets.average().roundToInt()} kcal",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(bottom = 8.dp),
                    )
                }
                LineChart(logged.map { it.eatenKcal.toDouble() }, logged.map { it.date }, "")
            }
        }

        val weighed = summary.days.filter { it.weightKg != null }
        if (weighed.isNotEmpty()) {
            DokoCard {
                Text("Poids", style = MaterialTheme.typography.titleMedium, modifier = Modifier.padding(bottom = 8.dp))
                LineChart(weighed.map { it.weightKg!! }, weighed.map { it.date }, " kg")
            }
        }

        Text("Jour par jour", style = MaterialTheme.typography.titleMedium)
        DokoCard {
            summary.days.reversed().forEachIndexed { index, day ->
                if (index > 0) HorizontalDivider(modifier = Modifier.padding(vertical = 8.dp))
                DayRow(day)
            }
        }
    }
}

// « 16 déc. · 2 310 / 2 440 kcal · protéines 140 / 150 g · séance 95 % · 74,2 kg »
@Composable
private fun DayRow(day: SummaryDay) {
    val muted = MaterialTheme.colorScheme.onSurfaceVariant
    Column(modifier = Modifier.fillMaxWidth()) {
        Row {
            Text(shortDate(day.date), style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f))
            if (day.sessions > 0) {
                // Séance réussie (90 % et plus) en vert, sinon en rouge, comme dans l'historique
                val completion = day.completion ?: 0
                Text("Séance $completion %", style = MaterialTheme.typography.bodyMedium, color = if (completion >= 90) DokoTheme.colors.success else MaterialTheme.colorScheme.error)
            }
        }
        val details = buildList {
            if (day.logged) {
                add(day.targetKcal?.let { "${day.eatenKcal} / $it kcal" } ?: "${day.eatenKcal} kcal")
                add(day.targetProteinG?.let { "protéines ${day.eatenProteinG.roundToInt()} / $it g" } ?: "protéines ${day.eatenProteinG.roundToInt()} g")
            } else {
                add("repas non notés")
            }
            day.weightKg?.let { add("${formatNumber(it)} kg") }
        }
        Text(details.joinToString(" · "), style = MaterialTheme.typography.bodyMedium, color = muted)
    }
}
