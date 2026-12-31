package com.doko972.dokoworkout.ui.cardio

import androidx.activity.compose.BackHandler
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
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
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.CardioPhase
import com.doko972.dokoworkout.data.model.CardioProtocol
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.KeepScreenOn
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.exercise.Beeper
import com.doko972.dokoworkout.ui.exercise.rememberBeeper
import com.doko972.dokoworkout.ui.exercise.vibrate
import com.doko972.dokoworkout.ui.formatClock
import com.doko972.dokoworkout.ui.formatDuration
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.formatRest
import com.doko972.dokoworkout.ui.theme.DokoTheme
import kotlinx.coroutines.delay

// Protocole guidé, plein écran sombre comme l'exercice : réglages du tapis, chrono et phases
@Composable
fun CardioRunScreen(
    onClose: () -> Unit,
    viewModel: CardioRunViewModel = viewModel(factory = CardioRunViewModel.Factory),
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(Brush.verticalGradient(listOf(DokoTheme.colors.darkTop, DokoTheme.colors.darkBottom)))
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        val protocol = viewModel.protocol
        if (protocol == null) {
            LoadState(loading = viewModel.loadError == null, viewModel.loadError, onRetry = viewModel::load)
            return@Column
        }

        // Créés ici : le bip et l'annonce de fin continuent quand l'écran de fin s'affiche
        val beepsEnabled by viewModel.beeps.collectAsState(initial = true)
        val beeper = rememberBeeper(beepsEnabled)
        val announcer = rememberAnnouncer(beepsEnabled)

        Title(protocol.name, color = DokoTheme.colors.onDark)
        if (viewModel.finished) {
            FinishedContent(protocol, viewModel, onClose)
        } else {
            RunContent(protocol, viewModel, beeper, announcer, onClose)
        }
    }
}

@Composable
private fun RunContent(protocol: CardioProtocol, viewModel: CardioRunViewModel, beeper: Beeper?, announcer: Announcer?, onClose: () -> Unit) {
    KeepScreenOn()
    PhaseSignals(protocol, viewModel, beeper, announcer)

    val colors = DokoTheme.colors
    val started = viewModel.running || viewModel.second > 0
    var confirmStop by remember { mutableStateOf(false) }
    // Quitter met en pause et demande quoi faire des minutes déjà marchées
    val stop = {
        viewModel.pause()
        confirmStop = true
    }
    BackHandler(enabled = started) { stop() }

    val position = cardioPositionAt(protocol.phases, viewModel.second) ?: return
    val phase = protocol.phases[position.index]
    val next = protocol.phases.getOrNull(position.index + 1)

    Text(if (started) "Phase ${position.index + 1} / ${protocol.phases.size}" else protocol.note, color = colors.onDarkMuted)

    if (phase.label != null) {
        Text(phase.label, style = MaterialTheme.typography.titleLarge, color = colors.highlight)
    } else {
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(16.dp)) {
            Setting("Vitesse", formatNumber(phase.speed ?: 0.0), "km/h", Modifier.weight(1f))
            Setting("Pente", "${phase.slope}", "%", Modifier.weight(1f))
        }
    }
    LinearProgressIndicator(
        progress = { 1f - position.phaseLeft / phase.seconds.toFloat() },
        modifier = Modifier.fillMaxWidth(),
        color = colors.highlight,
        trackColor = colors.onDark.copy(alpha = 0.15f),
    )
    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(16.dp)) {
        Setting("Fin de phase", formatClock(position.phaseLeft), null, Modifier.weight(1f))
        Setting("Total restant", formatClock(position.totalLeft), null, Modifier.weight(1f))
    }
    Text(if (next != null) "Ensuite : ${formatPhase(next)}" else "Dernière phase", color = colors.onDark)

    PrimaryButton(
        when {
            viewModel.running -> "Pause"
            started -> "Reprendre"
            else -> "Démarrer"
        },
        onClick = if (viewModel.running) viewModel::pause else viewModel::resume,
    )
    OutlinedButton(
        onClick = { if (started) stop() else onClose() },
        border = BorderStroke(2.dp, colors.onDark),
        modifier = Modifier.fillMaxWidth().heightIn(min = 48.dp),
    ) { Text(if (started) "Arrêter" else "Retour", color = colors.onDark) }

    PhaseList(protocol.phases, position.index)
    Text("Réglages indicatifs : ralentis si nécessaire. L'écran reste allumé pendant le protocole.", style = MaterialTheme.typography.bodySmall, color = colors.onDarkMuted)

    if (confirmStop) {
        val canSave = viewModel.second >= 60   // moins d'une minute : rien à garder
        AlertDialog(
            onDismissRequest = { confirmStop = false },
            title = { Text("Arrêter le protocole ?") },
            text = { Text(if (canSave) "Tu as fait ${formatRest(viewModel.second)} sur ${formatDuration(protocol.seconds)}." else "Moins d'une minute faite : rien ne sera enregistré.") },
            confirmButton = {
                Column {
                    if (canSave) TextButton(onClick = { confirmStop = false; viewModel.finish() }) { Text("Enregistrer et arrêter") }
                    TextButton(onClick = { confirmStop = false; onClose() }) { Text("Arrêter sans enregistrer", color = MaterialTheme.colorScheme.error) }
                    TextButton(onClick = { confirmStop = false; viewModel.resume() }) { Text("Continuer") }
                }
            },
        )
    }
}

// Pendant que le chrono tourne : un bip à 3, 2 et 1, puis à chaque nouvelle phase deux bips, une vibration
// et l'annonce des réglages ; à la fin, un bip long
@Composable
private fun PhaseSignals(protocol: CardioProtocol, viewModel: CardioRunViewModel, beeper: Beeper?, announcer: Announcer?) {
    val context = LocalContext.current
    LaunchedEffect(viewModel.running, beeper, announcer) {
        var lastBeep = -1   // un seul bip par seconde
        while (viewModel.running) {
            viewModel.tick()
            val position = cardioPositionAt(protocol.phases, viewModel.second)
            if (position == null) {
                beeper?.end()
                vibrate(context)
                announcer?.say("Protocole terminé. Ralentis, puis arrête le tapis.".takeIf { protocol.phases.last().label == null } ?: "Circuit terminé.")
                viewModel.finish()
                break
            }
            if (position.index != viewModel.announcedPhase) {
                viewModel.announcedPhase = position.index
                vibrate(context)
                beeper?.high()
                delay(250)
                beeper?.high()
                delay(200)
                announcer?.say(speakPhase(position.index, protocol.phases[position.index]))
            } else if (position.phaseLeft <= 3 && viewModel.second != lastBeep) {
                lastBeep = viewModel.second
                beeper?.low()
            }
            delay(200)
        }
    }
}

// Fin : durée enregistrée, sur le serveur ou en attente sur le téléphone
@Composable
private fun FinishedContent(protocol: CardioProtocol, viewModel: CardioRunViewModel, onClose: () -> Unit) {
    val colors = DokoTheme.colors
    Text(if (viewModel.second >= protocol.seconds) "Protocole terminé" else "Protocole arrêté", style = MaterialTheme.typography.titleMedium, color = colors.highlight)
    Text(formatClock(viewModel.second), style = MaterialTheme.typography.displayLarge, color = colors.onDark)
    if (protocol.phases.last().label == null) Text("Ralentis, puis arrête le tapis en sécurité.", color = colors.onDark)

    val error = viewModel.saveError
    if (error != null) {
        ErrorText(error)
        TextButton(onClick = viewModel::save) { Text("Réessayer", color = colors.onDark) }
    } else {
        Text(
            when {
                viewModel.sending -> "Enregistrement…"
                viewModel.savedOffline -> "Enregistré sur le téléphone. Envoi automatique dès que le back-office sera joignable."
                else -> "Enregistré dans ton historique cardio."
            },
            color = colors.onDarkMuted,
        )
    }
    PrimaryButton("Terminer", onClick = onClose, enabled = !viewModel.sending)
}

// Libellé grisé, valeur en très grand (lisible depuis le tapis) et unité
@Composable
private fun Setting(label: String, value: String, unit: String?, modifier: Modifier) {
    Column(modifier = modifier) {
        Text(label, style = MaterialTheme.typography.bodyMedium, color = DokoTheme.colors.onDarkMuted)
        Text(value, style = if (unit != null) MaterialTheme.typography.displayLarge else MaterialTheme.typography.titleLarge, color = DokoTheme.colors.onDark)
        unit?.let { Text(it, color = DokoTheme.colors.onDarkMuted) }
    }
}

// Toutes les phases ; celle en cours en couleur, celles déjà faites grisées
@Composable
private fun PhaseList(phases: List<CardioPhase>, current: Int) {
    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        phases.forEachIndexed { i, phase ->
            Text(
                "${i + 1}. ${formatRest(phase.seconds)} · ${formatPhase(phase)}",
                color = when {
                    i == current -> DokoTheme.colors.highlight
                    i < current -> DokoTheme.colors.onDark.copy(alpha = 0.4f)
                    else -> DokoTheme.colors.onDark
                },
                fontWeight = if (i == current) FontWeight.Bold else null,
            )
        }
    }
}
