package com.doko972.dokoworkout.ui.exercise

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.ui.formatClock
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.formatValue
import com.doko972.dokoworkout.ui.theme.Black
import com.doko972.dokoworkout.ui.theme.Gold
import com.doko972.dokoworkout.ui.theme.OnDark

private val Muted = OnDark.copy(alpha = 0.65f)

// Contenu de la mini-fenêtre (environ 180 dp de côté) : pendant le repos, l'anneau et le temps restant ;
// sinon l'exercice, la série en cours et l'objectif. Aucun bouton : trop petit pour être touché précisément.
@Composable
fun PipView(session: ActiveSession, onRestEnd: () -> Unit) {
    val line = session.line
    val target = line.target
    val done = session.setsDone(line.exercise.id)
    val restEndsAt = session.restEndsAt

    Column(
        modifier = Modifier.fillMaxSize().background(Black).padding(8.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(4.dp, Alignment.CenterVertically),
    ) {
        if (restEndsAt != null) {
            // Le minuteur continue ici : vibration et fin du repos même si l'app est réduite
            val remaining = rememberRestRemaining(restEndsAt, onRestEnd)
            val total = session.restTotalSeconds
            Text("Repos", style = MaterialTheme.typography.bodySmall, color = Muted)
            Box(modifier = Modifier.weight(1f).aspectRatio(1f), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(
                    progress = { if (total > 0) remaining / total.toFloat() else 0f },
                    modifier = Modifier.fillMaxSize(),
                    color = Gold,
                    strokeWidth = 6.dp,
                    trackColor = OnDark.copy(alpha = 0.15f),
                )
                Text(formatClock(remaining), fontSize = 28.sp, fontWeight = FontWeight.Bold, color = OnDark)
            }
            // Ce qui suit le repos, sur une ligne
            val next = if (session.nextExerciseAfterRest) session.nextLine?.exercise?.name else line.exercise.name
            next?.let { SmallLine("Ensuite : $it") }
        } else {
            Text(
                line.exercise.name,
                style = MaterialTheme.typography.titleSmall,
                color = OnDark,
                textAlign = TextAlign.Center,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis,
            )
            if (done.size >= target.sets) {
                SmallLine("Séries terminées")
            } else {
                SmallLine("Série ${done.size + 1} / ${target.sets}")
                // Objectif : "8x" ou "45 s", puis la charge
                val counter = if (target.measure == "seconds") formatValue(target.value, "seconds") else "${target.value}x"
                Text(counter, fontSize = 36.sp, fontWeight = FontWeight.Bold, color = OnDark)
                target.loadKg?.let { Text("à ${formatNumber(it)} kg", style = MaterialTheme.typography.bodyMedium, color = OnDark) }
            }
        }
    }
}

// Petit texte grisé sur une ligne, coupé par « … » s'il est trop long
@Composable
private fun SmallLine(text: String) {
    Text(text, style = MaterialTheme.typography.bodySmall, color = Muted, maxLines = 1, overflow = TextOverflow.Ellipsis, textAlign = TextAlign.Center)
}
