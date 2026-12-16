package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Profil nutrition (GET/PUT /api/nutrition/profile). Les valeurs sont les clés du back-office (NutritionProfile).
@Serializable
data class NutritionProfile(
    @SerialName("birth_date") val birthDate: String,           // "1981-06-01"
    val sex: String,                                           // clé de NutritionSex
    @SerialName("height_cm") val heightCm: Int,
    @SerialName("activity_level") val activityLevel: String,   // clé de ActivityLevel
    val goal: String,                                          // clé de NutritionGoal
)

// Libellés affichés, mêmes clés et mêmes textes que NutritionProfile::SEXES / ACTIVITY_LEVELS / GOALS
enum class NutritionSex(val key: String, val label: String) {
    HOMME("homme", "Homme"),
    FEMME("femme", "Femme"),
}

enum class ActivityLevel(val key: String, val label: String) {
    SEDENTAIRE("sedentaire", "Sédentaire (bureau, voiture)"),
    LEGERE("legere", "Légère (debout une partie de la journée, un peu de marche)"),
    ACTIVE("active", "Active (métier debout, beaucoup de marche)"),
    TRES_ACTIVE("tres_active", "Très active (métier physique)"),
}

enum class NutritionGoal(val key: String, val label: String) {
    PERTE("perte", "Perte de gras"),
    RECOMPOSITION("recomposition", "Recomposition"),
    MAINTIEN("maintien", "Maintien / santé et longévité"),
    PRISE("prise", "Prise de muscle"),
}

// Objectif d'un jour (GET /api/nutrition/day). Les repas et le total mangé viendront avec l'onglet Nutrition.
@Serializable
data class NutritionDay(
    val date: String,
    val missing: List<String>,                                 // "profile" et/ou "weight" : objectif impossible à calculer
    @SerialName("weight_kg") val weightKg: Double? = null,
    val age: Int? = null,
    val sessions: List<NutritionSession> = emptyList(),
    val target: NutritionTarget? = null,
)

// Séance terminée ce jour-là et ses calories nettes
@Serializable
data class NutritionSession(val name: String, val minutes: Int, val met: Double, val kcal: Int)

// Détail du calcul : métabolisme de base × facteur d'activité = maintien, + séances, puis ajustement de l'objectif
@Serializable
data class NutritionTarget(
    val bmr: Int,
    @SerialName("activity_factor") val activityFactor: Double,
    val maintenance: Int,
    @SerialName("sessions_kcal") val sessionsKcal: Int,
    val adjustment: Double,                                    // -0.15 = −15 %
    val calories: Int,
    @SerialName("protein_g") val proteinG: Int,
    @SerialName("fat_g") val fatG: Int,
    @SerialName("carbs_g") val carbsG: Int,
    @SerialName("low_carbs") val lowCarbs: Boolean,            // glucides sous 2 g/kg
)
