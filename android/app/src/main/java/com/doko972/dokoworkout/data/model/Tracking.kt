package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Courbe d'un exercice (GET /api/exercises/{id}/progress) : la meilleure série de chaque séance,
// de la plus ancienne à la plus récente
@Serializable
data class ExerciseProgress(
    val exercise: ExerciseRef,
    val measure: String,                                       // "reps" ou "seconds"
    val points: List<BestSet>,
)

// Poids et mensurations d'un jour (GET /api/body). Chaque valeur est facultative.
@Serializable
data class BodyMeasurement(
    val id: Int = 0,                                           // 0 : pas encore enregistrée
    @SerialName("measured_on") val measuredOn: String,         // "2026-12-15"
    @SerialName("weight_kg") val weightKg: Double? = null,
    @SerialName("waist_cm") val waistCm: Double? = null,
    @SerialName("chest_cm") val chestCm: Double? = null,
    @SerialName("arm_cm") val armCm: Double? = null,
    @SerialName("thigh_cm") val thighCm: Double? = null,
)

// Jours entraînés et objectif de séances par semaine (GET /api/calendar)
@Serializable
data class Calendar(
    val days: List<String>,                                    // "2026-12-08", sans doublon, du plus ancien au plus récent
    @SerialName("weekly_goal") val weeklyGoal: Int,
)

@Serializable
data class WeeklyGoalRequest(@SerialName("weekly_goal") val weeklyGoal: Int)
