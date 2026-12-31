package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Séance avec l'objectif du jour de chaque exercice
// (backoffice/app/Http/Resources/WorkoutResource.php et WorkoutLineResource.php)
@Serializable
data class Workout(
    val id: Int,
    @SerialName("program_id") val programId: Int,
    val name: String,
    val position: Int,
    @SerialName("image_url") val imageUrl: String? = null,   // null : zone grise
    val lines: List<WorkoutLine>,
    val cardio: CardioRef? = null,            // protocole du coach tapis proposé à la fin
    val paused: List<String> = emptyList(),   // noms des exercices en pause : affichés, jamais à faire
)

@Serializable
data class WorkoutLine(
    val id: Int,
    val position: Int,
    val exercise: Exercise,
    val target: Target,
    @SerialName("rest_seconds") val restSeconds: Int,
    @SerialName("superset_with_next") val supersetWithNext: Boolean = false,   // enchaîné avec la ligne suivante, sans repos
    val note: String? = null,             // consigne à lire pendant la séance
    @SerialName("increment_type") val incrementType: String? = null,     // "kg" ou "percent"
    @SerialName("increment_value") val incrementValue: Double? = null,
    val record: BestSet? = null,          // null : exercice jamais fait
    val last: LastPerformance? = null,
)

@Serializable
data class Exercise(
    val id: Int,
    val name: String,
    val type: String,                                          // "charge", "poids_du_corps" ou "libre" (sans charge)
    @SerialName("muscle_group") val muscleGroup: String,
    @SerialName("image_url") val imageUrl: String? = null,
)

// Objectif : séries × valeur (répétitions ou secondes), charge pour un exercice à charge,
// niveau du skill pour un exercice au poids du corps
@Serializable
data class Target(
    val sets: Int,
    val value: Int,
    val measure: String,                                       // "reps" ou "seconds"
    @SerialName("per_side") val perSide: Boolean = false,      // valeur à faire de chaque côté
    @SerialName("load_kg") val loadKg: Double? = null,
    val level: SkillLevelRef? = null,
)

@Serializable
data class SkillLevelRef(val level: Int, val name: String)

// Séance réalisée. Les séries et les ressentis ne sont renvoyés que par GET /api/history/{id} (vide dans la liste)
@Serializable
data class WorkoutLog(
    val id: Int,
    val workout: WorkoutRef,
    @SerialName("performed_on") val performedOn: String,      // "2026-12-04"
    @SerialName("duration_seconds") val durationSeconds: Int,
    val completion: Int,                                       // pourcentage
    val sets: List<LogSet> = emptyList(),
    val feedback: List<ExerciseFeedback> = emptyList(),
)

@Serializable
data class LogSet(
    @SerialName("exercise_id") val exerciseId: Int,
    val exercise: String,                                      // nom de l'exercice
    @SerialName("set_number") val setNumber: Int,
    @SerialName("reps_done") val repsDone: Int,
    @SerialName("load_kg") val loadKg: Double? = null,
)

@Serializable
data class WorkoutRef(val id: Int, val name: String)
