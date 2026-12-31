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
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.Cycle
import com.doko972.dokoworkout.data.model.WorkoutLog
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.ProgressRing
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.errors.rememberErrorLog
import com.doko972.dokoworkout.ui.shortDate
import com.doko972.dokoworkout.ui.todayText
import kotlin.math.roundToInt

// Accueil, d'après dashboard.js : prochaine séance mise en avant + les séances du programme actif
@Composable
fun HomeScreen(
    onOpenWorkout: (Int) -> Unit,
    onChooseProgram: () -> Unit,
    onResumeWorkout: () -> Unit,
    onOpenErrors: () -> Unit,
    onOpenCalendar: () -> Unit,
    onOpenNutrition: () -> Unit,
    onOpenCardio: () -> Unit,
    viewModel: HomeViewModel = viewModel(factory = HomeViewModel.Factory),
) {
    val state = viewModel.state
    LaunchedEffect(Unit) { viewModel.refreshNutrition() }   // chaque fois que l'Accueil s'affiche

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
            Title("Bonjour ${state.userName}")
        }

        // L'app s'est fermée sur une erreur depuis la dernière visite : on le dit, une seule fois
        val errorLog = rememberErrorLog()
        var crashNotice by remember { mutableStateOf(errorLog.crashNotice) }
        if (crashNotice) {
            DokoCard {
                Text("L'app s'est fermée à cause d'une erreur.", style = MaterialTheme.typography.bodyLarge)
                Text(
                    "Elle est notée dans le journal : ouvre-le et partage-le pour la faire corriger.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 4.dp, bottom = 16.dp),
                )
                PrimaryButton("Voir le journal", onClick = onOpenErrors)
                TextButton(onClick = { errorLog.dismissCrashNotice(); crashNotice = false }) { Text("Ignorer") }
            }
        }

        // Séance commencée puis interrompue (app fermée, autre écran) : on la reprend là où on en était,
        // ou on l'abandonne (rien n'est envoyé au back-office)
        viewModel.inProgress?.let { session ->
            var confirmAbandon by remember { mutableStateOf(false) }
            val finished = session.finishedAt != null
            DokoCard {
                Text(
                    if (finished) "Séance finie, pas encore enregistrée" else "Séance en cours",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
                Title(session.workout.name)
                Text(
                    if (finished) "${session.sets.size} séries faites" else "${session.line.exercise.name} · ${session.sets.size} séries faites",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 4.dp, bottom = 16.dp),
                )
                PrimaryButton(if (finished) "Enregistrer la séance" else "Reprendre la séance", onClick = onResumeWorkout)
                TextButton(onClick = { confirmAbandon = true }) { Text("Abandonner", color = MaterialTheme.colorScheme.error) }
            }
            if (confirmAbandon) {
                AlertDialog(
                    onDismissRequest = { confirmAbandon = false },
                    title = { Text("Abandonner la séance ?") },
                    text = { Text("Les ${session.sets.size} séries faites seront effacées du téléphone.") },
                    confirmButton = {
                        TextButton(onClick = { confirmAbandon = false; viewModel.abandon() }) {
                            Text("Abandonner", color = MaterialTheme.colorScheme.error)
                        }
                    },
                    dismissButton = { TextButton(onClick = { confirmAbandon = false }) { Text("Garder") } },
                )
            }
        }

        state.program?.cycle?.let { CycleCard(it, state.cycleError, onSelect = viewModel::setCycleWeek) }

        // Régularité : série de semaines tenues et séances de la semaine ; un appui ouvre le calendrier
        state.week?.let { week ->
            DokoCard(modifier = Modifier.clickable(onClick = onOpenCalendar)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            "Série : ${week.current} semaine${if (week.current > 1) "s" else ""}",
                            style = MaterialTheme.typography.titleMedium,
                        )
                        Text(
                            "Cette semaine : ${week.thisWeek} / ${state.weeklyGoal} séances",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                    ProgressRing((week.thisWeek * 100 / state.weeklyGoal).coerceAtMost(100))
                }
            }
        }

        // Nutrition du jour : reste à manger et protéines ; un appui ouvre l'onglet Nutrition
        state.nutrition?.let { day ->
            DokoCard(modifier = Modifier.clickable(onClick = onOpenNutrition)) {
                val target = day.target
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Column(modifier = Modifier.weight(1f)) {
                        if (target == null) {
                            Text("Nutrition", style = MaterialTheme.typography.titleMedium)
                            Text(
                                if ("profile" in day.missing) "Remplis ton profil nutrition pour avoir ton objectif."
                                else "Note ton poids pour avoir ton objectif.",
                                style = MaterialTheme.typography.bodyMedium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        } else {
                            val left = target.calories - day.eaten.kcal.roundToInt()
                            Text(
                                if (left >= 0) "Reste $left kcal" else "Dépassé de ${-left} kcal",
                                style = MaterialTheme.typography.titleMedium,
                            )
                            Text(
                                "Protéines ${day.eaten.proteinG.roundToInt()} / ${target.proteinG} g" +
                                    if (day.pending > 0) " · ${day.pending} à confirmer" else "",
                                style = MaterialTheme.typography.bodyMedium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                            )
                        }
                    }
                    if (target != null) {
                        ProgressRing((day.eaten.kcal * 100 / target.calories).roundToInt().coerceIn(0, 100))
                    }
                }
            }
        }

        DokoCard(modifier = Modifier.clickable(onClick = onOpenCardio)) {
            Text("Coach tapis", style = MaterialTheme.typography.titleMedium)
            Text("Marche et cardio guidés, historique", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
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
                Title(next.name)
                Text(
                    "${next.lines.size} exercices · ${lastTimeText(state.lastLogs[next.id], state.pendingDates[next.id])}",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 4.dp, bottom = 16.dp),
                )
                PrimaryButton("Voir la séance", onClick = { onOpenWorkout(next.id) })
            }

            Text("Mes séances", style = MaterialTheme.typography.titleMedium)
            state.program?.workouts.orEmpty().forEach { workout ->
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

// Semaine en cours du cycle ; un appui ouvre le choix de la semaine (semaine manquée, cycle à recommencer)
@Composable
private fun CycleCard(cycle: Cycle, error: String?, onSelect: (Int) -> Unit) {
    var choosing by remember { mutableStateOf(false) }
    val current = cycle.weeks[cycle.week - 1]
    DokoCard(modifier = Modifier.clickable { choosing = true }) {
        Text("Semaine ${cycle.week} / ${cycle.weeks.size} : ${current.name}", style = MaterialTheme.typography.titleMedium)
        Text(current.note, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        ErrorText(error)
    }
    if (choosing) {
        AlertDialog(
            onDismissRequest = { choosing = false },
            title = { Text("Semaine du cycle") },
            text = {
                Column(modifier = Modifier.verticalScroll(rememberScrollState())) {
                    cycle.weeks.forEachIndexed { i, week ->
                        TextButton(onClick = { choosing = false; onSelect(i + 1) }, enabled = i + 1 != cycle.week) {
                            Text("${i + 1}. ${week.name}" + if (week.light) " (moins de séries)" else "")
                        }
                    }
                }
            },
            confirmButton = { TextButton(onClick = { choosing = false }) { Text("Fermer") } },
        )
    }
}

// "Dernière fois : 4 déc. · 95 %", "Dernière fois : 12 déc. · en attente d'envoi" ou "Jamais réalisée"
private fun lastTimeText(log: WorkoutLog?, pendingDate: String?): String = when {
    pendingDate != null -> "Dernière fois : ${shortDate(pendingDate)} · en attente d'envoi"
    log == null -> "Jamais réalisée"
    else -> "Dernière fois : ${shortDate(log.performedOn)} · ${log.completion} %"
}
