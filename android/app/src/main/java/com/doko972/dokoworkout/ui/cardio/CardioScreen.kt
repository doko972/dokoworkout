package com.doko972.dokoworkout.ui.cardio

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
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.CardioProtocol
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatDuration
import com.doko972.dokoworkout.ui.shortDate

// Coach tapis : les protocoles de la semaine, puis l'historique cardio
@Composable
fun CardioScreen(
    onStart: (String) -> Unit,
    viewModel: CardioViewModel = viewModel(factory = CardioViewModel.Factory),
) {
    LaunchedEffect(Unit) { viewModel.load() }   // relu au retour d'un protocole
    val state = viewModel.state
    val cardio = state.cardio
    if (cardio == null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    var toConfirm by remember { mutableStateOf<CardioProtocol?>(null) }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title("Coach tapis")
        Text(
            "Choisis ton protocole : la voix et l'écran t'indiquent les réglages à appliquer au tapis.",
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
        )
        ErrorText(viewModel.saveError)

        cardio.protocols.forEach { protocol ->
            DokoCard {
                Text("${protocol.name} · ${formatDuration(protocol.seconds)}", style = MaterialTheme.typography.titleMedium)
                Text(
                    if (protocol.available) protocol.note else "Dès la semaine 2. Cette semaine, choisis plutôt la reprise douce.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.padding(top = 4.dp, bottom = 16.dp),
                )
                PrimaryButton("Ouvrir", onClick = { onStart(protocol.key) }, enabled = protocol.available)
                TextButton(onClick = { toConfirm = protocol }, enabled = protocol.available && !viewModel.saving) { Text("Noter comme terminé") }
            }
        }

        Text("Historique cardio", style = MaterialTheme.typography.titleMedium)
        DokoCard {
            if (state.pending.isEmpty() && cardio.logs.isEmpty()) Text("Aucun protocole enregistré.")
            state.pending.forEach { log ->
                val name = cardio.protocols.find { it.key == log.protocol }?.name ?: log.protocol
                LogRow(name, "${shortDate(log.performedOn)} · en attente d'envoi", log.durationSeconds)
            }
            cardio.logs.forEach { LogRow(it.name, shortDate(it.performedOn), it.durationSeconds) }
        }
    }

    toConfirm?.let { protocol ->
        AlertDialog(
            onDismissRequest = { toConfirm = null },
            title = { Text("Noter « ${protocol.name} » ?") },
            text = { Text("${formatDuration(protocol.seconds)} seront ajoutées à ton historique d'aujourd'hui.") },
            confirmButton = { TextButton(onClick = { toConfirm = null; viewModel.markDone(protocol) }) { Text("Noter") } },
            dismissButton = { TextButton(onClick = { toConfirm = null }) { Text("Annuler") } },
        )
    }
}

@Composable
private fun LogRow(name: String, date: String, seconds: Int) {
    Row(modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)) {
        Column(modifier = Modifier.weight(1f)) {
            Text(name, style = MaterialTheme.typography.bodyLarge)
            Text(date, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        Text(formatDuration(seconds), style = MaterialTheme.typography.bodyLarge)
    }
}
