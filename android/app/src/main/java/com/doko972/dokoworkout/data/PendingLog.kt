package com.doko972.dokoworkout.data

import com.doko972.dokoworkout.data.model.ExerciseFeedback
import com.doko972.dokoworkout.data.model.FinishWorkoutRequest
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Séance terminée pas encore reçue par le back-office
@Serializable
data class PendingLog(
    @SerialName("client_id") val clientId: String,          // UUID créé par le téléphone (anti-doublon côté serveur)
    @SerialName("workout_id") val workoutId: Int,
    @SerialName("workout_name") val workoutName: String,    // pour l'affichage hors ligne
    @SerialName("performed_on") val performedOn: String,    // "2026-12-12"
    @SerialName("duration_seconds") val durationSeconds: Int,
    val sets: List<DoneSet>,
    val feedback: List<ExerciseFeedback> = emptyList(),
) {
    fun toRequest() = FinishWorkoutRequest(durationSeconds, sets, performedOn, clientId, feedback)
}
