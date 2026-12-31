package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Meilleure série d'un exercice (backoffice/app/Services/PerformanceService.php) :
// plus grosse charge, ou le plus de répétitions au poids du corps
@Serializable
data class BestSet(
    @SerialName("load_kg") val loadKg: Double? = null,
    val reps: Int,
    @SerialName("performed_on") val performedOn: String,
)

// Séries faites sur l'exercice lors de la dernière séance qui le contenait
@Serializable
data class LastPerformance(
    @SerialName("performed_on") val performedOn: String,
    val sets: List<PerfSet>,
    val feedback: ExerciseFeedback? = null,   // null : rien de noté ce jour-là
)

@Serializable
data class PerfSet(val reps: Int, @SerialName("load_kg") val loadKg: Double? = null)

// Une ligne de GET /api/records (écran Profil)
@Serializable
data class ExerciseRecord(
    val exercise: ExerciseRef,
    @SerialName("load_kg") val loadKg: Double? = null,
    val reps: Int,
    val measure: String,                                       // "reps" ou "seconds"
    @SerialName("performed_on") val performedOn: String,
)
