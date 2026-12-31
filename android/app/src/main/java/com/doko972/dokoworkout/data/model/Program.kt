package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Programme et liste de ses séances (backoffice/app/Http/Resources/ProgramResource.php)
@Serializable
data class Program(
    val id: Int,
    val name: String,
    @SerialName("image_url") val imageUrl: String? = null,   // null : zone grise
    val workouts: List<WorkoutSummary>,
    val cycle: Cycle? = null,                                // null : programme sans cycle
)

// Cycle de 6 semaines : semaine en cours (1 = la première) et description de chacune
@Serializable
data class Cycle(val week: Int, val weeks: List<CycleWeek>)

// light : semaine allégée, le serveur envoie déjà moins de séries
@Serializable
data class CycleWeek(val name: String, val note: String, val light: Boolean)

@Serializable
data class CycleWeekRequest(@SerialName("cycle_week") val cycleWeek: Int)

@Serializable
data class WorkoutSummary(
    val id: Int,
    val name: String,
    val position: Int,
    @SerialName("image_url") val imageUrl: String? = null,
)

// Une ligne de GET /api/maxes : exercice à charge du programme actif et max connu (null si jamais saisi)
@Serializable
data class ExerciseMax(
    val exercise: ExerciseRef,
    @SerialName("one_rep_max_kg") val oneRepMaxKg: Double? = null,
)

@Serializable
data class ExerciseRef(val id: Int, val name: String)

// Une perf envoyée à PUT /api/maxes ; le serveur en déduit le max (Epley)
@Serializable
data class MaxPerformance(
    @SerialName("exercise_id") val exerciseId: Int,
    @SerialName("load_kg") val loadKg: Double,
    val reps: Int,
)

@Serializable
data class SaveMaxesRequest(val maxes: List<MaxPerformance>)
