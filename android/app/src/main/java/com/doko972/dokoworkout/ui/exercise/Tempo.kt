package com.doko972.dokoworkout.ui.exercise

// Tempo d'une répétition, lu dans la consigne : « Tempo 2–1–3 » = montée 2 s, maintien 1 s, descente 3 s
private val TEMPO = Regex("""tempo\s+(\d)\s*[–-]\s*(\d)\s*[–-]\s*(\d)""", RegexOption.IGNORE_CASE)
private val PHASES = listOf("Montée", "Maintien", "Descente")

// null : la consigne ne contient pas de tempo
fun parseTempo(note: String?): List<Int>? =
    TEMPO.find(note.orEmpty())?.groupValues?.drop(1)?.map { it.toInt() }?.takeIf { it.sum() > 0 }

data class TempoStep(val rep: Int, val phase: String, val remaining: Int)

// Où en est la répétition après « second » secondes : numéro, phase et secondes restantes dans la phase
fun tempoAt(tempo: List<Int>, second: Int): TempoStep {
    var position = second % tempo.sum()
    var phase = 0
    while (position >= tempo[phase]) position -= tempo[phase++]   // une phase de 0 s est sautée
    return TempoStep(rep = second / tempo.sum() + 1, phase = PHASES[phase], remaining = tempo[phase] - position)
}
