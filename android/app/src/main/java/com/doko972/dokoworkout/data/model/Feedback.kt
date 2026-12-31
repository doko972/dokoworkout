package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Ressenti et RIR d'un exercice (backoffice/app/Models/WorkoutLogFeedback.php) ; null = pas noté
@Serializable
data class ExerciseFeedback(
    @SerialName("exercise_id") val exerciseId: Int,
    val feeling: String? = null,   // une clé de FEELINGS
    val rir: Int? = null,          // répétitions en réserve à la dernière série, de 0 à MAX_RIR
)

// Clé enregistrée par le serveur => libellé affiché
val FEELINGS = linkedMapOf(
    "tres_facile" to "Très facile",
    "facile" to "Facile",
    "confortable" to "Confortable",
    "zone_de_travail" to "Zone de travail",
    "difficile" to "Difficile",
)

const val MAX_RIR = 5   // affiché « 5+ »
