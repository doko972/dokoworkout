package com.doko972.dokoworkout.ui.summary

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.CircularProgressIndicator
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
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.data.model.CardioRef
import com.doko972.dokoworkout.data.model.ExerciseFeedback
import com.doko972.dokoworkout.data.model.FinishWorkoutResponse
import com.doko972.dokoworkout.ui.components.Badge
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.FeedbackPicker
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatClock
import com.doko972.dokoworkout.ui.formatFeedback
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.formatValue
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Fin de séance (summary.js), sur fond sombre comme l'exercice
@Composable
fun SummaryScreen(
    onDone: () -> Unit,
    onStartCardio: (String) -> Unit,
    viewModel: SummaryViewModel = viewModel(factory = SummaryViewModel.Factory),
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(Brush.verticalGradient(listOf(DokoTheme.colors.darkTop, DokoTheme.colors.darkBottom)))
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        val result = viewModel.result
        val session = viewModel.session
        val endButtons: @Composable () -> Unit = { EndButtons(session?.workout?.cardio, onDone, onStartCardio) }
        when {
            result != null -> ResultContent(result, viewModel.durationSeconds, endButtons)
            viewModel.savedOffline -> SavedOfflineContent(endButtons)
            session != null -> ReviewContent(session, viewModel)
            else -> {
                Text("Aucune séance terminée.", color = DokoTheme.colors.onDark, style = MaterialTheme.typography.titleMedium)
                PrimaryButton("Retour à l'accueil", onClick = onDone)
            }
        }
    }
}

// 1er temps : relecture des séries, avec − / + pour corriger les répétitions, puis envoi
@Composable
private fun ReviewContent(session: ActiveSession, viewModel: SummaryViewModel) {
    Text("Séance terminée", color = DokoTheme.colors.onDarkMuted)
    Title(session.workout.name, color = DokoTheme.colors.onDark)
    Text("Durée ${formatClock(viewModel.durationSeconds)} · ${session.sets.size} séries", color = DokoTheme.colors.onDark)
    Text("Vérifie tes répétitions avant d'enregistrer : la progression en dépend.", color = DokoTheme.colors.onDarkMuted)

    session.workout.lines.forEach { line ->
        // Positions, dans la liste de la séance, des séries de cet exercice
        val positions = session.sets.indices.filter { session.sets[it].exerciseId == line.exercise.id }
        if (positions.isNotEmpty()) {
            Text(line.exercise.name, style = MaterialTheme.typography.titleMedium, color = DokoTheme.colors.onDark, modifier = Modifier.padding(top = 8.dp))
        }
        positions.forEach { position ->
            val set = session.sets[position]
            Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                val loadText = set.loadKg?.let { " × ${formatNumber(it)} kg" } ?: ""
                Text(
                    "S${set.setNumber} : ${formatValue(set.repsDone, line.target.measure)}$loadText",
                    color = DokoTheme.colors.onDark,
                    modifier = Modifier.weight(1f),
                )
                TextButton(onClick = { viewModel.correctReps(position, -1) }) { Text("−", color = DokoTheme.colors.onDark, style = MaterialTheme.typography.titleMedium) }
                TextButton(onClick = { viewModel.correctReps(position, 1) }) { Text("+", color = DokoTheme.colors.onDark, style = MaterialTheme.typography.titleMedium) }
            }
        }
        if (positions.isNotEmpty()) FeedbackRow(session.feedbackFor(line.exercise.id), onChange = session::rate)
    }

    ErrorText(viewModel.error)
    PrimaryButton(
        text = if (viewModel.sending) "Enregistrement…" else "Enregistrer la séance",
        onClick = viewModel::send,
        enabled = !viewModel.sending,
    )
}

// Ressenti noté pendant le repos, ou « Ajouter » ; toucher la ligne ouvre ou ferme les pastilles
@Composable
private fun FeedbackRow(feedback: ExerciseFeedback, onChange: (ExerciseFeedback) -> Unit) {
    var open by remember(feedback.exerciseId) { mutableStateOf(false) }
    TextButton(onClick = { open = !open }) {
        Text(formatFeedback(feedback).ifEmpty { "Ajouter ressenti et RIR" }, color = DokoTheme.colors.highlight)
    }
    if (open) FeedbackPicker(feedback, onChange)
}

// 2e temps, sans réseau : la séance attend sur le téléphone, le bilan viendra du serveur à l'envoi
@Composable
private fun SavedOfflineContent(buttons: @Composable () -> Unit) {
    Title("Séance enregistrée sur le téléphone", color = DokoTheme.colors.onDark)
    Text(
        "Le back-office est injoignable. La séance sera envoyée automatiquement dès qu'il sera joignable, " +
            "et ta progression sera alors calculée.",
        color = DokoTheme.colors.onDarkMuted,
    )
    buttons()
}

// 2e temps : réussite, durée et progression de chaque exercice, calculées par le serveur
@Composable
private fun ResultContent(result: FinishWorkoutResponse, durationSeconds: Int, buttons: @Composable () -> Unit) {
    Text("Séance enregistrée", color = DokoTheme.colors.onDarkMuted)
    Title(result.log.workout.name, color = DokoTheme.colors.onDark)

    Box(modifier = Modifier.fillMaxWidth(), contentAlignment = Alignment.Center) {
        CircularProgressIndicator(
            progress = { result.log.completion / 100f },
            modifier = Modifier.size(180.dp),
            color = DokoTheme.colors.highlight,
            strokeWidth = 10.dp,
            trackColor = DokoTheme.colors.onDark.copy(alpha = 0.15f),
        )
        Text("${result.log.completion} %", style = MaterialTheme.typography.titleLarge, color = DokoTheme.colors.onDark)
    }
    Text("Durée ${formatClock(durationSeconds)}", color = DokoTheme.colors.onDark)

    Text("Progression", style = MaterialTheme.typography.titleMedium, color = DokoTheme.colors.onDark, modifier = Modifier.padding(top = 8.dp))
    result.results.forEach { item ->
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            Badge(if (item.reached) "✓" else "✗", if (item.reached) DokoTheme.colors.success else MaterialTheme.colorScheme.error)
            Column {
                Text(item.exercise, color = DokoTheme.colors.onDark, style = MaterialTheme.typography.bodyLarge)
                Text(item.text, color = DokoTheme.colors.onDarkMuted, style = MaterialTheme.typography.bodyMedium)
            }
        }
    }

    buttons()
}

// Une fois la séance enregistrée : le cardio prévu à la fin de cette séance, s'il y en a un, et l'accueil
@Composable
private fun EndButtons(cardio: CardioRef?, onDone: () -> Unit, onStartCardio: (String) -> Unit) {
    if (cardio == null) {
        PrimaryButton("Retour à l'accueil", onClick = onDone, modifier = Modifier.padding(top = 8.dp))
    } else {
        PrimaryButton("Cardio : ${cardio.name}", onClick = { onStartCardio(cardio.key) }, modifier = Modifier.padding(top = 8.dp))
        TextButton(onClick = onDone) { Text("Retour à l'accueil", color = DokoTheme.colors.onDark) }
    }
}
