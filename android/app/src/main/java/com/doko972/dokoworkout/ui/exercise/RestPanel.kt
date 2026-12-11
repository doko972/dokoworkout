package com.doko972.dokoworkout.ui.exercise

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.size
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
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
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.doko972.dokoworkout.ui.formatClock
import com.doko972.dokoworkout.ui.theme.OnDark
import kotlinx.coroutines.delay

// Minuteur de repos (rest-overlay.js) : anneau qui se vide, +15 s, Passer, et ce qui suit
@Composable
fun RestPanel(
    endsAt: Long,
    totalSeconds: Int,
    nextLabel: String,
    onAddSeconds: () -> Unit,
    onEnd: () -> Unit,
) {
    val context = LocalContext.current
    val currentOnEnd by rememberUpdatedState(onEnd)
    var now by remember { mutableLongStateOf(System.currentTimeMillis()) }
    val remaining = ((endsAt - now + 999) / 1000).toInt().coerceAtLeast(0)   // arrondi à la seconde supérieure

    // 4 vérifications par seconde ; relancé si l'heure de fin change (+15 s)
    LaunchedEffect(endsAt) {
        while (true) {
            now = System.currentTimeMillis()
            if (now >= endsAt) {
                vibrate(context)
                currentOnEnd()
                break
            }
            delay(250)
        }
    }

    Column(
        modifier = Modifier.fillMaxWidth(),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text("Repos", color = OnDark.copy(alpha = 0.65f))
        Box(contentAlignment = Alignment.Center) {
            CircularProgressIndicator(
                progress = { if (totalSeconds > 0) remaining / totalSeconds.toFloat() else 0f },
                modifier = Modifier.size(220.dp),
                strokeWidth = 10.dp,
                trackColor = OnDark.copy(alpha = 0.15f),
            )
            // 52 sp au lieu des 72 du compteur : "01:35" tient dans l'anneau avec une marge
            Text(formatClock(remaining), style = MaterialTheme.typography.displayLarge.copy(fontSize = 52.sp), color = OnDark)
        }
        Row(horizontalArrangement = Arrangement.spacedBy(16.dp)) {
            OutlinedButton(
                onClick = onAddSeconds,
                border = BorderStroke(2.dp, OnDark),
                modifier = Modifier.heightIn(min = 48.dp),
            ) { Text("+$EXTRA_REST_SECONDS s", color = OnDark) }
            Button(onClick = onEnd, modifier = Modifier.heightIn(min = 48.dp)) { Text("Passer") }
        }
        Text("À suivre", color = OnDark.copy(alpha = 0.65f))
        Text(nextLabel, style = MaterialTheme.typography.titleMedium, color = OnDark)
    }
}
