package com.doko972.dokoworkout.ui.calendar

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.theme.DokoTheme
import java.time.LocalDate
import java.time.YearMonth
import java.time.format.DateTimeFormatter
import java.util.Locale

private val monthFormat = DateTimeFormatter.ofPattern("MMMM yyyy", Locale.FRENCH)

// Calendrier et régularité : série de semaines tenues, objectif par semaine, jours entraînés du mois
@Composable
fun CalendarScreen(viewModel: CalendarViewModel = viewModel(factory = CalendarViewModel.Factory)) {
    val state = viewModel.state

    if (state.loading || state.error != null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }
    val stats = state.stats

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title("Régularité")

        // Série en cours, en grand, puis la semaine en cours et le record
        DokoCard {
            Text("${stats.current}", style = MaterialTheme.typography.displayLarge, color = MaterialTheme.colorScheme.onSurface)
            Text(
                if (stats.current > 1) "semaines tenues d'affilée" else "semaine tenue d'affilée",
                style = MaterialTheme.typography.titleMedium,
            )
            Text(
                "Cette semaine : ${stats.thisWeek} / ${state.goal} séances · record : ${stats.best} semaine${if (stats.best > 1) "s" else ""}",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                modifier = Modifier.padding(top = 4.dp),
            )
        }

        // Objectif : une semaine est tenue quand il est atteint
        DokoCard {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(modifier = Modifier.weight(1f)) {
                    Text("Objectif", style = MaterialTheme.typography.titleMedium)
                    Text(
                        "${state.goal} séance${if (state.goal > 1) "s" else ""} par semaine",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                }
                OutlinedButton(onClick = { viewModel.changeGoal(-1) }, enabled = state.goal > 1) { Text("−") }
                OutlinedButton(onClick = { viewModel.changeGoal(1) }, enabled = state.goal < 7, modifier = Modifier.padding(start = 8.dp)) { Text("+") }
            }
            ErrorText(viewModel.goalError)
        }

        DokoCard { MonthGrid(viewModel.month, state.days, onChangeMonth = viewModel::changeMonth) }
    }
}

// Grille du mois, semaines du lundi au dimanche : jours entraînés en rond doré, aujourd'hui cerclé de bleu
@Composable
private fun MonthGrid(month: YearMonth, days: Set<LocalDate>, onChangeMonth: (Long) -> Unit) {
    val today = LocalDate.now()

    Row(verticalAlignment = Alignment.CenterVertically) {
        TextButton(onClick = { onChangeMonth(-1) }) { Text("‹", style = MaterialTheme.typography.titleLarge) }
        Text(
            month.format(monthFormat).replaceFirstChar { it.uppercase() },
            style = MaterialTheme.typography.titleMedium,
            textAlign = TextAlign.Center,
            modifier = Modifier.weight(1f),
        )
        // Pas de mois futur : rien à y voir
        TextButton(onClick = { onChangeMonth(1) }, enabled = month < YearMonth.now()) { Text("›", style = MaterialTheme.typography.titleLarge) }
    }

    Row(modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp)) {
        listOf("L", "M", "M", "J", "V", "S", "D").forEach {
            Text(it, color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center, modifier = Modifier.weight(1f))
        }
    }

    // Cases vides avant le 1er (lundi = 0 case vide), puis les jours, par rangées de 7
    val blanks = month.atDay(1).dayOfWeek.value - 1
    val cells = List<LocalDate?>(blanks) { null } + (1..month.lengthOfMonth()).map { month.atDay(it) }
    cells.chunked(7).forEach { week ->
        Row(modifier = Modifier.fillMaxWidth()) {
            week.forEach { date -> DayCell(date, trained = date in days, today = date == today, modifier = Modifier.weight(1f)) }
            repeat(7 - week.size) { Box(Modifier.weight(1f)) }   // fin de la dernière rangée
        }
    }

    val count = days.count { YearMonth.from(it) == month }
    Text(
        "$count jour${if (count > 1) "s" else ""} d'entraînement ce mois-ci",
        style = MaterialTheme.typography.bodyMedium,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier.padding(top = 8.dp),
    )
}

@Composable
private fun DayCell(date: LocalDate?, trained: Boolean, today: Boolean, modifier: Modifier) {
    Box(modifier = modifier.aspectRatio(1f).padding(3.dp), contentAlignment = Alignment.Center) {
        if (date == null) return@Box
        var circle = Modifier.fillMaxSize()
        if (trained) circle = circle.background(DokoTheme.colors.accent, CircleShape)
        if (today) circle = circle.border(2.dp, MaterialTheme.colorScheme.primary, CircleShape)
        Box(modifier = circle, contentAlignment = Alignment.Center) {
            Text(
                "${date.dayOfMonth}",
                color = when {
                    trained -> DokoTheme.colors.onAccent
                    today -> MaterialTheme.colorScheme.onSurface
                    else -> MaterialTheme.colorScheme.onSurfaceVariant
                },
                fontWeight = if (trained) FontWeight.Bold else FontWeight.Normal,
            )
        }
    }
}
