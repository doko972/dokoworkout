package com.doko972.dokoworkout.ui.exercise

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Column
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.theme.DokoTheme
import kotlinx.coroutines.delay

private const val PREPARATION = 5   // secondes pour prendre la charge avant la 1re répétition

// Chrono tempo : un bouton, puis la phase en cours et ses secondes, avec un bip à chaque changement.
// setKey change à chaque série ou exercice : le chrono s'arrête alors tout seul.
@Composable
fun TempoPanel(tempo: List<Int>, setKey: Any, beeper: Beeper?) {
    var running by remember(setKey) { mutableStateOf(false) }
    if (!running) {
        OutlinedButton(onClick = { running = true }, border = BorderStroke(2.dp, DokoTheme.colors.highlight)) {
            Text("Chrono tempo ${tempo.joinToString("–")}", color = DokoTheme.colors.onDark)
        }
        return
    }

    var second by remember(setKey) { mutableIntStateOf(-PREPARATION) }   // négatif : préparation
    LaunchedEffect(setKey, beeper) {
        val startedAt = System.currentTimeMillis() - second * 1000L
        while (true) {
            second = Math.floorDiv(System.currentTimeMillis() - startedAt, 1000L).toInt()
            if (second < 0) {
                if (second >= -3) beeper?.low()
            } else {
                val step = tempoAt(tempo, second)
                val previous = if (second > 0) tempoAt(tempo, second - 1) else null
                if (step.rep != previous?.rep) beeper?.high() else if (step.phase != previous.phase) beeper?.low()
            }
            // Attend la seconde suivante, calculée depuis le départ : pas de retard qui s'accumule
            delay(startedAt + (second + 1) * 1000L - System.currentTimeMillis())
        }
    }

    Column {
        val step = if (second < 0) null else tempoAt(tempo, second)
        Text(
            if (step == null) "Prépare-toi" else "Rép. ${step.rep} · ${step.phase}",
            style = MaterialTheme.typography.titleMedium,
            color = DokoTheme.colors.highlight,
        )
        Text("${step?.remaining ?: -second}", style = MaterialTheme.typography.displayLarge, color = DokoTheme.colors.onDark)
        TextButton(onClick = { running = false }) { Text("Arrêter le tempo", color = DokoTheme.colors.onDarkMuted) }
    }
}
