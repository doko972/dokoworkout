package com.doko972.dokoworkout.ui

import com.doko972.dokoworkout.data.model.ExerciseFeedback
import com.doko972.dokoworkout.data.model.FEELINGS
import com.doko972.dokoworkout.data.model.LastPerformance
import com.doko972.dokoworkout.data.model.MAX_RIR
import com.doko972.dokoworkout.data.model.Target
import java.time.Instant
import java.time.LocalDate
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

// Mises en forme partagées par les écrans (équivalent de format.js dans la maquette)

private val todayFormat = DateTimeFormatter.ofPattern("EEEE d MMMM", Locale.FRENCH)
private val shortDateFormat = DateTimeFormatter.ofPattern("d MMM", Locale.FRENCH)

// "jeudi 11 décembre"
fun todayText(): String = LocalDate.now().format(todayFormat)

// "2026-12-04" -> "4 déc."
fun shortDate(isoDate: String): String = LocalDate.parse(isoDate).format(shortDateFormat)

private val savedAtFormat = DateTimeFormatter.ofPattern("dd/MM 'à' HH:mm", Locale.FRENCH)

// Heure en millisecondes (ex. date d'un fichier) -> "12/12 à 08:30", à l'heure du téléphone
fun formatSavedAt(millis: Long): String =
    Instant.ofEpochMilli(millis).atZone(ZoneId.systemDefault()).format(savedAtFormat)

// 96.0 -> "96" ; 82.5 -> "82,5"
fun formatNumber(value: Double): String =
    if (value % 1.0 == 0.0) value.toLong().toString() else value.toString().replace('.', ',')

// 150 -> "2 min 30", 120 -> "2 min", 45 -> "45 s"
fun formatRest(seconds: Int): String {
    val min = seconds / 60
    val sec = seconds % 60
    return when {
        min == 0 -> "$sec s"
        sec == 0 -> "$min min"
        else -> "$min min $sec"
    }
}

// 95 -> "01:35" (minuteur et chrono)
fun formatClock(totalSeconds: Int): String = "%02d:%02d".format(totalSeconds / 60, totalSeconds % 60)

// Durée d'une séance : 3420 -> "57 min", 3900 -> "1 h 05" ; 0 = séance importée, sans chrono
fun formatDuration(seconds: Int): String {
    if (seconds == 0) return "durée non notée"
    val totalMin = Math.round(seconds / 60.0).toInt()
    val h = totalMin / 60
    val min = totalMin % 60
    return if (h == 0) "$min min" else "$h h %02d".format(min)
}

// Valeur d'une série selon la mesure : 8 -> "8" ; 15 secondes -> "15 s"
fun formatValue(value: Int, measure: String): String = if (measure == "seconds") "$value s" else "$value"

// Séries d'un objectif : "4 × 8", "2 × 20 s / côté"
fun formatSets(target: Target): String =
    "${target.sets} × ${formatValue(target.value, target.measure)}" + if (target.perSide) " / côté" else ""

// Objectif d'un exercice à préparer pendant le repos : "60 kg · 4 × 8", "Niveau 3 – Tractions australiennes · 4 × 8",
// "3 × 45 s". withLevelName = false garde "Niveau 3" seul (mini-fenêtre, place réduite).
fun formatTargetSummary(target: Target, withLevelName: Boolean = true): String {
    val setsText = formatSets(target)
    val prefix = target.loadKg?.let { "${formatNumber(it)} kg" }
        ?: target.level?.let { if (withLevelName) "Niveau ${it.level} – ${it.name}" else "Niveau ${it.level}" }
    return if (prefix != null) "$prefix · $setsText" else setsText
}

// Record comme formatRecord de la maquette : "105 kg × 3", ou "12" / "45 s" au poids du corps
fun formatBest(loadKg: Double?, reps: Int, measure: String): String =
    if (loadKg != null) "${formatNumber(loadKg)} kg × $reps" else formatValue(reps, measure)

// Dernière perf comme la maquette : "5 – 5 – 6 à 102,5 kg · 8 déc.", puis le ressenti noté ce jour-là
fun formatLast(last: LastPerformance, measure: String): String {
    val values = last.sets.joinToString(" – ") { formatValue(it.reps, measure) }
    val load = last.sets.firstOrNull()?.loadKg?.let { " à ${formatNumber(it)} kg" } ?: ""
    val feedback = last.feedback?.let { "\n${formatFeedback(it)}" } ?: ""
    return "$values$load · ${shortDate(last.performedOn)}$feedback"
}

// 2 -> "2", 5 -> "5+"
fun formatRir(rir: Int): String = if (rir == MAX_RIR) "$rir+" else "$rir"

// "Confortable · RIR 2", ou une seule des deux valeurs ; vide si rien n'est noté
fun formatFeedback(feedback: ExerciseFeedback): String =
    listOfNotNull(FEELINGS[feedback.feeling], feedback.rir?.let { "RIR ${formatRir(it)}" }).joinToString(" · ")
