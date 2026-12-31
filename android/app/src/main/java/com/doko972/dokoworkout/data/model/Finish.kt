package com.doko972.dokoworkout.data.model

import com.doko972.dokoworkout.data.DoneSet
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Envoyé à POST /api/workouts/{id}/logs (backoffice/app/Http/Requests/Api/FinishWorkoutRequest.php)
@Serializable
data class FinishWorkoutRequest(
    @SerialName("duration_seconds") val durationSeconds: Int,
    val sets: List<DoneSet>,
    @SerialName("performed_on") val performedOn: String,   // vraie date, même si l'envoi a lieu plus tard
    @SerialName("client_id") val clientId: String,         // même valeur à chaque renvoi : jamais de doublon
    val feedback: List<ExerciseFeedback> = emptyList(),    // ressenti et RIR notés (facultatif)
)

// Réponse : la séance enregistrée et la progression calculée par le serveur pour chaque exercice
@Serializable
data class FinishWorkoutResponse(val log: WorkoutLog, val results: List<ProgressResult>)

// ex. {"exercise": "Développé couché", "reached": true, "text": "80 kg → 82 kg à la prochaine séance"}
@Serializable
data class ProgressResult(val exercise: String, val reached: Boolean, val text: String)
