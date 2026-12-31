package com.doko972.dokoworkout.ui.exercise

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.doko972.dokoworkout.ui.components.Badge
import com.doko972.dokoworkout.ui.components.accentButtonColors
import com.doko972.dokoworkout.ui.formatClock
import com.doko972.dokoworkout.ui.theme.DokoTheme
import kotlinx.coroutines.delay

// Minuteur de repos (rest-overlay.js) : fenêtre plein écran sombre posée par-dessus l'exercice,
// avec la série validée (et de quoi l'annuler), l'anneau qui se vide, +15 s, Passer, et ce qui suit
@Composable
fun RestPanel(
    endsAt: Long,
    totalSeconds: Int,
    lastSetLabel: String?,
    upcomingExercise: String?,
    nextName: String,
    nextTargetLabel: String?,
    nextSetLabel: String?,
    onAddSeconds: () -> Unit,
    onEnd: () -> Unit,
    onUndo: () -> Unit,
    beeper: Beeper?,
    feedback: @Composable () -> Unit,
) {
    val remaining = rememberRestRemaining(endsAt, beeper, onEnd)

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(DokoTheme.colors.darkBottom.copy(alpha = 0.94f))
            // Absorbe les appuis : on ne touche pas l'exercice caché dessous pendant le repos
            .clickable(interactionSource = remember { MutableInteractionSource() }, indication = null) {}
            .verticalScroll(rememberScrollState())
            .padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(16.dp, Alignment.CenterVertically),
    ) {
        upcomingExercise?.let {
            Text("Exercice suivant : $it", style = MaterialTheme.typography.bodySmall, color = DokoTheme.colors.onDark.copy(alpha = 0.5f), textAlign = TextAlign.Center)
        }
        lastSetLabel?.let {
            Text("Série validée", color = DokoTheme.colors.onDarkMuted)
            Badge(it, DokoTheme.colors.success)
            TextButton(onClick = onUndo) { Text("Annuler cette série", color = DokoTheme.colors.onDarkMuted) }
        }
        Text("Repos", style = MaterialTheme.typography.titleMedium, color = DokoTheme.colors.onDark)
        Box(contentAlignment = Alignment.Center) {
            CircularProgressIndicator(
                progress = { if (totalSeconds > 0) remaining / totalSeconds.toFloat() else 0f },
                modifier = Modifier.size(220.dp),
                color = DokoTheme.colors.highlight,
                strokeWidth = 10.dp,
                trackColor = DokoTheme.colors.onDark.copy(alpha = 0.15f),
            )
            // 52 sp au lieu des 72 du compteur : "01:35" tient dans l'anneau avec une marge
            Text(formatClock(remaining), style = MaterialTheme.typography.displayLarge.copy(fontSize = 52.sp), color = DokoTheme.colors.onDark)
        }
        Row(horizontalArrangement = Arrangement.spacedBy(16.dp)) {
            OutlinedButton(
                onClick = onAddSeconds,
                border = BorderStroke(2.dp, DokoTheme.colors.onDark),
                modifier = Modifier.heightIn(min = 48.dp),
            ) { Text("+$EXTRA_REST_SECONDS s", color = DokoTheme.colors.onDark) }
            Button(onClick = onEnd, colors = accentButtonColors(), modifier = Modifier.heightIn(min = 48.dp)) { Text("Passer") }
        }
        feedback()   // ressenti et RIR des exercices qui viennent d'être terminés
        Text("À suivre", color = DokoTheme.colors.onDarkMuted)
        // Le nom de l'exercice, son objectif s'il change d'exercice ("60 kg · 4 × 8"), puis la série en dessous
        Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(nextName, style = MaterialTheme.typography.titleMedium, color = DokoTheme.colors.onDark, textAlign = TextAlign.Center)
            nextTargetLabel?.let { Text(it, style = MaterialTheme.typography.titleSmall, color = DokoTheme.colors.highlight, textAlign = TextAlign.Center) }
            nextSetLabel?.let { Text(it, color = DokoTheme.colors.onDarkMuted) }
        }
    }
}

// Secondes de repos restantes, recalculées 4 fois par seconde. Un bip à 3, 2 et 1 ;
// à zéro : bip long, vibration puis onEnd.
// Partagé par la fenêtre de repos et la mini-fenêtre, pour que le minuteur tourne dans les deux.
@Composable
fun rememberRestRemaining(endsAt: Long, beeper: Beeper?, onEnd: () -> Unit): Int {
    val context = LocalContext.current
    val currentOnEnd by rememberUpdatedState(onEnd)
    var now by remember { mutableLongStateOf(System.currentTimeMillis()) }

    // Relancé si l'heure de fin change (+15 s)
    LaunchedEffect(endsAt, beeper) {
        var lastBeep = 0   // un seul bip par seconde
        while (true) {
            now = System.currentTimeMillis()
            val seconds = secondsLeft(endsAt, now)
            if (seconds in 1..3 && seconds != lastBeep) {
                lastBeep = seconds
                beeper?.low()
            }
            if (now >= endsAt) {
                beeper?.end()
                vibrate(context)
                currentOnEnd()
                break
            }
            delay(250)
        }
    }
    return secondsLeft(endsAt, now)
}

// Arrondi à la seconde supérieure
private fun secondsLeft(endsAt: Long, now: Long): Int = ((endsAt - now + 999) / 1000).toInt().coerceAtLeast(0)
