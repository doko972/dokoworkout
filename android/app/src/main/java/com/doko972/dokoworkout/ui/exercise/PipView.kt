package com.doko972.dokoworkout.ui.exercise

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxHeight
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
import com.doko972.dokoworkout.ui.formatTargetSummary
import com.doko972.dokoworkout.ui.formatValue
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Contenu de la mini-fenêtre (format 16:9, comme YouTube) : pendant le repos, l'anneau à gauche et ce qui suit
// à droite ; sinon l'exercice, la série en cours et l'objectif. Les boutons viennent d'Android (+15 s, Passer).
@Composable
fun PipView(session: ActiveSession, beeper: Beeper?, onRestEnd: () -> Unit) {
    val line = session.line
    val target = line.target
    val done = session.setsDone(line.exercise.id)
    val restEndsAt = session.restEndsAt
    val modifier = Modifier.fillMaxSize().background(DokoTheme.colors.darkBottom).padding(8.dp)

    if (restEndsAt != null) {
        // Le minuteur continue ici : vibration et fin du repos même si l'app est réduite
        val remaining = rememberRestRemaining(restEndsAt, beeper, onRestEnd)
        val total = session.restTotalSeconds
        Row(modifier = modifier, verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Box(modifier = Modifier.fillMaxHeight().aspectRatio(1f), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(
                    progress = { if (total > 0) remaining / total.toFloat() else 0f },
                    modifier = Modifier.fillMaxSize(),
                    color = DokoTheme.colors.highlight,
                    strokeWidth = 5.dp,
                    trackColor = DokoTheme.colors.onDark.copy(alpha = 0.15f),
                )
                Text(formatClock(remaining), fontSize = 22.sp, fontWeight = FontWeight.Bold, color = DokoTheme.colors.onDark)
            }
            // Ce qui suit le repos
            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                Text("Repos", style = MaterialTheme.typography.titleSmall, color = DokoTheme.colors.onDark)
                session.followingIndex?.let { next ->
                    val nextLine = session.workout.lines[next]
                    SmallLine("Ensuite :")
                    // Nouvel exercice : nom sur une ligne puis "60 kg · 4 × 8" ; même exercice : le nom seul, sur deux lignes
                    val targetLabel = if (next != session.index) formatTargetSummary(nextLine.target, withLevelName = false) else null
                    Text(
                        nextLine.exercise.name,
                        style = MaterialTheme.typography.bodySmall,
                        color = DokoTheme.colors.onDark,
                        maxLines = if (targetLabel != null) 1 else 2,
                        overflow = TextOverflow.Ellipsis,
                    )
                    targetLabel?.let { label ->
                        Text(label, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Bold, color = DokoTheme.colors.highlight, maxLines = 1, overflow = TextOverflow.Ellipsis)
                    }
                }
            }
        }
    } else {
        Column(
            modifier = modifier,
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(2.dp, Alignment.CenterVertically),
        ) {
            Text(
                line.exercise.name,
                style = MaterialTheme.typography.titleSmall,
                color = DokoTheme.colors.onDark,
                textAlign = TextAlign.Center,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
            if (done.size >= target.sets) {
                SmallLine("Séries terminées")
            } else {
                SmallLine("Série ${done.size + 1} / ${target.sets}")
                // Objectif : "8x" ou "45 s", et la charge à côté
                val counter = if (target.measure == "seconds") formatValue(target.value, "seconds") else "${target.value}x"
                Row(verticalAlignment = Alignment.Bottom, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    Text(counter, fontSize = 32.sp, fontWeight = FontWeight.Bold, color = DokoTheme.colors.onDark)
                    if (target.perSide) Text("par côté", style = MaterialTheme.typography.bodyMedium, color = DokoTheme.colors.onDark)
                    target.loadKg?.let { Text("à ${formatNumber(it)} kg", style = MaterialTheme.typography.bodyMedium, color = DokoTheme.colors.onDark) }
                }
            }
        }
    }
}

// Petit texte grisé sur une ligne, coupé par « … » s'il est trop long
@Composable
private fun SmallLine(text: String) {
    Text(text, style = MaterialTheme.typography.bodySmall, color = DokoTheme.colors.onDarkMuted, maxLines = 1, overflow = TextOverflow.Ellipsis, textAlign = TextAlign.Center)
}
