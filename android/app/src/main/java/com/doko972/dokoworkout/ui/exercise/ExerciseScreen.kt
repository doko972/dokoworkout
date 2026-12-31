package com.doko972.dokoworkout.ui.exercise

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.ZeroCornerSize
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.FilledTonalIconButton
import androidx.compose.material3.IconButtonDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalView
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.ui.components.DokoImage
import com.doko972.dokoworkout.ui.components.FeedbackPicker
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatBest
import com.doko972.dokoworkout.ui.formatClock
import com.doko972.dokoworkout.ui.formatLast
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.formatTargetSummary
import com.doko972.dokoworkout.ui.formatValue
import com.doko972.dokoworkout.ui.theme.DokoTheme
import kotlinx.coroutines.delay

// Exercice en cours, plein écran sombre (exercise.js) : objectif, saisie, validation des séries
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun ExerciseScreen(
    onClose: () -> Unit,
    onFinish: () -> Unit,
    viewModel: ExerciseViewModel = viewModel(factory = ExerciseViewModel.Factory),
) {
    val session = viewModel.session
    if (session == null) {
        Column(modifier = Modifier.fillMaxSize().background(DokoTheme.colors.darkTop).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Text("Aucune séance en cours.", color = DokoTheme.colors.onDark, style = MaterialTheme.typography.titleMedium)
            PrimaryButton("Retour à la séance", onClick = onClose)
        }
        return
    }

    KeepScreenOn()
    // Quitter l'app pendant l'exercice ouvre la mini-fenêtre (+15 s et Passer pendant le repos)
    PictureInPictureOnLeave(
        resting = session.restEndsAt != null,
        onAddRest = viewModel::addRest,
        onEndRest = viewModel::endRest,
    )

    // Créé ici, au-dessus du repos et de la mini-fenêtre : le bip long continue quand le repos se ferme
    val beepsEnabled by viewModel.beeps.collectAsState(initial = true)
    val beeper = rememberBeeper(beepsEnabled)

    // En mini-fenêtre : l'essentiel seulement (repos ou série en cours), sans boutons
    if (rememberIsInPip()) {
        PipView(session, beeper, onRestEnd = viewModel::endRest)
        return
    }

    val line = session.line
    val target = line.target
    val done = session.setsDone(line.exercise.id)
    val isFinished = done.size >= target.sets
    val restEndsAt = session.restEndsAt

    // Box : l'exercice dessous, la fenêtre de repos par-dessus quand elle est ouverte
    Box(modifier = Modifier.fillMaxSize()) {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .background(Brush.verticalGradient(listOf(DokoTheme.colors.darkTop, DokoTheme.colors.darkBottom)))   // dégradé noir de la maquette
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {

            // Haut : quitter (la séance reste en mémoire), chrono de la séance, position dans la séance
            Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                TextButton(onClick = onClose) { Text("✕ Quitter", color = DokoTheme.colors.onDark) }
                SessionClock(session.startedAt)
                // Réduire : ouvre la mini-fenêtre sans changer d'app (absent si le téléphone ne la propose pas)
                rememberEnterPip()?.let { enterPip -> TextButton(onClick = enterPip) { Text("Réduire", color = DokoTheme.colors.onDark) } }
                Text(
                    "Exercice ${session.index + 1}/${session.workout.lines.size}",
                    color = DokoTheme.colors.onDarkMuted,
                    modifier = Modifier.weight(1f),
                    textAlign = TextAlign.End,
                )
            }

            // Image de l'exercice, coins du haut arrondis comme .exercise-screen__media
            DokoImage(line.exercise.imageUrl, animated = true, modifier = Modifier.clip(MaterialTheme.shapes.large.copy(bottomStart = ZeroCornerSize, bottomEnd = ZeroCornerSize)))

            Title(line.exercise.name, color = DokoTheme.colors.onDark)
            target.level?.let { Text("Niv. ${it.level} : ${it.name}", color = DokoTheme.colors.onDarkMuted) }
            Text("Série ${minOf(done.size + 1, target.sets)} / ${target.sets}", color = DokoTheme.colors.onDarkMuted)

            // Superset : exercices à enchaîner sans repos
            if (session.supersetLines.isNotEmpty()) {
                Text("Superset avec " + session.supersetLines.joinToString(" et ") { it.exercise.name }, color = DokoTheme.colors.highlight, fontWeight = FontWeight.Bold)
            }
            line.note?.let { Text(it, color = DokoTheme.colors.onDark) }

            // Grand compteur : "8x" ou "45 s", « par côté » si besoin, puis la charge prévue
            val counter = if (target.measure == "seconds") formatValue(target.value, "seconds") else "${target.value}x"
            Text(counter, style = MaterialTheme.typography.displayLarge, color = DokoTheme.colors.onDark)
            if (target.perSide) Text("par côté", style = MaterialTheme.typography.titleMedium, color = DokoTheme.colors.onDark)
            target.loadKg?.let { Text("à ${formatNumber(it)} kg", style = MaterialTheme.typography.titleMedium, color = DokoTheme.colors.onDark) }

            // Record et dernière perf côte à côte (.stats de la maquette), "—" si jamais fait
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(16.dp)) {
                Stat("Record", line.record?.let { formatBest(it.loadKg, it.reps, target.measure) } ?: "—", Modifier.weight(1f))
                Stat("Dernière perf", line.last?.let { formatLast(it, target.measure) } ?: "—", Modifier.weight(1f))
            }

            if (restEndsAt != null) {
                // Pendant le repos, la saisie est cachée : la fenêtre de repos couvre l'écran (plus bas)
            } else if (isFinished) {
                Text("Toutes les séries sont faites.", color = DokoTheme.colors.onDark)
                if (session.followingIndex == null) {
                    PrimaryButton("Terminer la séance", onClick = { viewModel.finish(onFinish) })
                } else {
                    PrimaryButton("Exercice suivant", onClick = viewModel::nextExercise)
                }
            } else {
                Row(horizontalArrangement = Arrangement.spacedBy(24.dp)) {
                    Stepper(
                        label = if (target.measure == "seconds") "Secondes" else "Répétitions",
                        value = viewModel.reps.toString(),
                        onMinus = { viewModel.changeReps(-1) },
                        onPlus = { viewModel.changeReps(1) },
                    )
                    viewModel.load?.let { load ->
                        Stepper("Charge (kg)", formatNumber(load), { viewModel.changeLoad(-1) }, { viewModel.changeLoad(1) })
                    }
                }
                // La consigne contient un tempo ("Tempo 2–1–3") : chrono qui le guide
                parseTempo(line.note)?.let { TempoPanel(it, setKey = line.id to done.size, beeper = beeper) }
                PrimaryButton("Valider la série", onClick = { viewModel.validateSet(onWorkoutDone = onFinish) })
            }

            // Un check par série : toucher la série en cours la valide, toucher la dernière faite l'annule
            FlowRow(horizontalArrangement = Arrangement.spacedBy(12.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                repeat(maxOf(target.sets, done.size)) { position ->
                    val set = done.getOrNull(position)
                    SetCheck(
                        number = position + 1,
                        label = set?.let { s -> formatValue(s.repsDone, target.measure) + (s.loadKg?.let { " × ${formatNumber(it)} kg" } ?: "") },
                        onClick = when (position) {
                            done.size -> { { viewModel.validateSet(onWorkoutDone = onFinish) } }
                            done.lastIndex -> viewModel::undoSet
                            else -> null
                        },
                    )
                }
            }
        }

        if (restEndsAt != null) {
            // À suivre : le nom de l'exercice, puis la série en dessous ("Série 3 / 3")
            val nextIndex = session.followingIndex ?: session.index
            val nextLine = session.workout.lines[nextIndex]
            val nextSet = session.setsDone(nextLine.exercise.id).size + 1
            val upcoming = session.lineAfterGroup
            // Série qui vient d'être validée, rappelée pendant le repos : "S1 : 8 × 81 kg"
            val lastSetLabel = done.lastOrNull()?.let { set ->
                val loadText = set.loadKg?.let { " × ${formatNumber(it)} kg" } ?: ""
                "S${set.setNumber} : ${formatValue(set.repsDone, target.measure)}$loadText"
            }
            RestPanel(
                endsAt = restEndsAt,
                totalSeconds = session.restTotalSeconds,
                lastSetLabel = lastSetLabel,
                // Exercice d'après, en petit en haut ; masqué si « À suivre » le montre déjà (ou s'il n'y en a pas)
                upcomingExercise = upcoming?.exercise?.name.takeIf { upcoming != nextLine },
                nextName = nextLine.exercise.name,
                // Charge (ou niveau) et séries du prochain exercice, pour les préparer pendant le dernier repos
                nextTargetLabel = if (nextIndex != session.index) formatTargetSummary(nextLine.target) else null,
                nextSetLabel = "Série $nextSet / ${nextLine.target.sets}",
                onAddSeconds = viewModel::addRest,
                onEnd = viewModel::endRest,
                onUndo = viewModel::undoSet,
                beeper = beeper,
                feedback = {
                    session.linesToRate.forEach { rated ->
                        Text("Ressenti : ${rated.exercise.name}", style = MaterialTheme.typography.titleSmall, color = DokoTheme.colors.onDark, textAlign = TextAlign.Center)
                        FeedbackPicker(session.feedbackFor(rated.exercise.id), onChange = session::rate)
                    }
                },
            )
        }
    }
}

// Chrono de la séance "12:34", mis à jour chaque seconde
@Composable
private fun SessionClock(startedAt: Long) {
    var now by remember { mutableLongStateOf(System.currentTimeMillis()) }
    LaunchedEffect(Unit) {
        while (true) {
            now = System.currentTimeMillis()
            delay(1000)
        }
    }
    Text(formatClock(((now - startedAt) / 1000).toInt()), color = DokoTheme.colors.onDark, style = MaterialTheme.typography.titleMedium)
}

// Garde l'écran allumé tant que l'exercice est affiché (minuteur visible sans toucher le téléphone)
@Composable
private fun KeepScreenOn() {
    val view = LocalView.current
    DisposableEffect(view) {
        view.keepScreenOn = true
        onDispose { view.keepScreenOn = false }
    }
}

// Bloc "− valeur +" (.stepper de la maquette)
@Composable
private fun Stepper(label: String, value: String, onMinus: () -> Unit, onPlus: () -> Unit) {
    val buttonColors = IconButtonDefaults.filledTonalIconButtonColors(containerColor = DokoTheme.colors.onDark.copy(alpha = 0.15f), contentColor = DokoTheme.colors.onDark)
    Column(horizontalAlignment = Alignment.CenterHorizontally) {
        Text(label, color = DokoTheme.colors.onDarkMuted, style = MaterialTheme.typography.bodyMedium)
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            FilledTonalIconButton(onClick = onMinus, shape = CircleShape, colors = buttonColors, modifier = Modifier.size(48.dp)) {
                Text("−", style = MaterialTheme.typography.titleMedium)
            }
            Text(value, style = MaterialTheme.typography.titleLarge, color = DokoTheme.colors.onDark)
            FilledTonalIconButton(onClick = onPlus, shape = CircleShape, colors = buttonColors, modifier = Modifier.size(48.dp)) {
                Text("+", style = MaterialTheme.typography.titleMedium)
            }
        }
    }
}

// Check d'une série : rond numéroté, rempli avec ✓ et le résultat en dessous quand elle est faite.
// onClick null : pas encore son tour, ou déjà suivie d'une autre série.
@Composable
private fun SetCheck(number: Int, label: String?, onClick: (() -> Unit)?) {
    val colors = DokoTheme.colors
    val done = label != null
    val borderColor = when {
        done -> colors.success
        onClick != null -> colors.highlight
        else -> colors.onDark.copy(alpha = 0.3f)
    }
    Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(4.dp)) {
        Box(
            modifier = Modifier
                .size(48.dp)
                .clip(CircleShape)
                .background(if (done) colors.success else Color.Transparent)
                .border(2.dp, borderColor, CircleShape)
                .clickable(enabled = onClick != null, onClickLabel = if (done) "Annuler la série $number" else "Valider la série $number") { onClick?.invoke() },
            contentAlignment = Alignment.Center,
        ) {
            Text(if (done) "✓" else "$number", style = MaterialTheme.typography.titleMedium, color = if (done) colors.onBadge else colors.onDark)
        }
        Text(label ?: "Série $number", style = MaterialTheme.typography.bodySmall, color = colors.onDarkMuted)
    }
}

// Petit libellé grisé au-dessus d'une valeur en gras
@Composable
private fun Stat(label: String, value: String, modifier: Modifier = Modifier) {
    Column(modifier = modifier) {
        Text(label, style = MaterialTheme.typography.bodyMedium, color = DokoTheme.colors.onDarkMuted)
        Text(value, style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.Bold, color = DokoTheme.colors.onDark)
    }
}
