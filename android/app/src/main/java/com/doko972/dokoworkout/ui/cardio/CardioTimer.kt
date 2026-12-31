package com.doko972.dokoworkout.ui.cardio

import com.doko972.dokoworkout.data.model.CardioPhase
import com.doko972.dokoworkout.ui.formatNumber

// Où en est le protocole : numéro de la phase (à partir de 0), secondes restantes dans la phase et au total
data class CardioPosition(val index: Int, val phaseLeft: Int, val totalLeft: Int)

// null : protocole terminé
fun cardioPositionAt(phases: List<CardioPhase>, second: Int): CardioPosition? {
    var end = 0
    phases.forEachIndexed { index, phase ->
        end += phase.seconds
        if (second < end) return CardioPosition(index, end - second, phases.sumOf { it.seconds } - second)
    }
    return null
}

// "5 km/h · pente 2 %" ou "Marche sur place"
fun formatPhase(phase: CardioPhase): String =
    phase.label ?: "${formatNumber(phase.speed ?: 0.0)} km/h · pente ${phase.slope} %"

// Annonce lue à voix haute : "Phase 2 : 5 kilomètres heure, pente 2 pour cent"
fun speakPhase(index: Int, phase: CardioPhase): String =
    "Phase ${index + 1} : " + (phase.label ?: "${formatNumber(phase.speed ?: 0.0)} kilomètres heure, pente ${phase.slope} pour cent")
