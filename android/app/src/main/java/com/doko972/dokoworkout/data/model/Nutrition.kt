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

// Un jour (GET /api/nutrition/day) : objectif, lignes du journal par repas, total mangé et reste
@Serializable
data class NutritionDay(
    val date: String,
    val missing: List<String>,                                 // "profile" et/ou "weight" : objectif impossible à calculer
    @SerialName("weight_kg") val weightKg: Double? = null,
    val age: Int? = null,
    val sessions: List<NutritionSession> = emptyList(),
    val target: NutritionTarget? = null,
    val meals: Map<String, List<MealEntry>> = emptyMap(),      // clé de Meal -> lignes, dans l'ordre d'ajout
    val eaten: Macros = Macros(),                              // quantités confirmées seulement
    val planned: Macros? = null,                               // total prévu ; null si rien n'est prévu ce jour-là
    val pending: Int = 0,                                      // lignes prévues pas encore confirmées
    val remaining: Macros? = null,                             // null sans objectif ; négatif = dépassé
    val source: String = "",                                   // citation CIQUAL, à afficher
)

// Calories et macros (total mangé, reste, ou une ligne du journal)
@Serializable
data class Macros(
    val kcal: Double = 0.0,
    @SerialName("protein_g") val proteinG: Double = 0.0,
    @SerialName("carbs_g") val carbsG: Double = 0.0,
    @SerialName("fat_g") val fatG: Double = 0.0,
)

// Les 4 repas du journal (clés de MealEntry::MEALS)
enum class Meal(val key: String, val label: String) {
    PETIT_DEJ("petit_dej", "Petit-déjeuner"),
    DEJEUNER("dejeuner", "Déjeuner"),
    COLLATION("collation", "Collation"),
    DINER("diner", "Dîner"),
}

// Ligne du journal : un aliment, ses quantités et ce que la quantité mangée apporte (calculé par le serveur)
@Serializable
data class MealEntry(
    val id: Int,
    @SerialName("eaten_on") val eatenOn: String,
    val meal: String,
    @SerialName("quantity_g") val quantityG: Double?,          // null = prévu, à confirmer ; 0 = pas mangé
    @SerialName("planned_g") val plannedG: Double? = null,     // null = ajouté sans prévision
    @SerialName("planned_kcal") val plannedKcal: Double? = null,
    val food: FoodRef,
    val kcal: Double,                                          // de la quantité mangée (0 tant que non confirmée)
    @SerialName("protein_g") val proteinG: Double,
    @SerialName("carbs_g") val carbsG: Double,
    @SerialName("fat_g") val fatG: Double,
)

@Serializable
data class FoodRef(val id: Int, val name: String)

// Aliment (GET /api/foods...) : valeurs pour 100 g, null si CIQUAL ne la donne pas
@Serializable
data class Food(
    val id: Int,
    val name: String,
    @SerialName("food_group") val foodGroup: String? = null,
    @SerialName("is_custom") val isCustom: Boolean = false,
    @SerialName("is_favorite") val isFavorite: Boolean = false,
    val kcal: Double,
    @SerialName("protein_g") val proteinG: Double? = null,
    @SerialName("carbs_g") val carbsG: Double? = null,
    @SerialName("fat_g") val fatG: Double? = null,
    @SerialName("portion_label") val portionLabel: String? = null,   // « œuf » ; null = pas de portion, en grammes
    @SerialName("portion_g") val portionG: Double? = null,           // poids d'une portion (50)
)

// Ajout au journal : mangé (quantity_g) ou prévu pour un jour à venir (planned_g).
// client_id évite un doublon si l'envoi est rejoué.
@Serializable
data class NewMealEntry(
    @SerialName("eaten_on") val eatenOn: String,
    val meal: String,
    @SerialName("food_id") val foodId: Int,
    @SerialName("quantity_g") val quantityG: Double?,
    @SerialName("planned_g") val plannedG: Double?,
    @SerialName("client_id") val clientId: String,
)

// Correction d'une ligne : le repas et les deux quantités (le serveur remplace les trois)
@Serializable
data class MealEntryChange(
    val meal: String,
    @SerialName("quantity_g") val quantityG: Double?,
    @SerialName("planned_g") val plannedG: Double?,
)

// Aliment perso recopié d'une étiquette (pour 100 g), avec sa portion facultative (« galette » = 240 g)
@Serializable
data class NewFood(
    val name: String,
    val kcal: Double,
    @SerialName("protein_g") val proteinG: Double,
    @SerialName("carbs_g") val carbsG: Double,
    @SerialName("fat_g") val fatG: Double,
    @SerialName("portion_label") val portionLabel: String?,
    @SerialName("portion_g") val portionG: Double?,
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

// Bilan sur plusieurs jours (GET /api/nutrition/summary) : une ligne par jour et des constats chiffrés
@Serializable
data class NutritionSummary(
    val from: String,
    val to: String,
    val days: List<SummaryDay>,
    val insights: List<Insight>,
)

@Serializable
data class SummaryDay(
    val date: String,
    val logged: Boolean,                                       // au moins un aliment mangé noté
    @SerialName("target_kcal") val targetKcal: Int? = null,
    @SerialName("eaten_kcal") val eatenKcal: Int,
    @SerialName("target_protein_g") val targetProteinG: Int? = null,
    @SerialName("eaten_protein_g") val eatenProteinG: Double,
    @SerialName("weight_kg") val weightKg: Double? = null,
    val sessions: Int,
    val completion: Int? = null,                               // réussite moyenne des séances du jour
)

// Constat écrit par le serveur (« Tu manges en moyenne… »)
@Serializable
data class Insight(val code: String, val text: String)

// Liste de courses d'une semaine (GET /api/nutrition/shopping) : repas prévus additionnés, rangés par rayon
@Serializable
data class ShoppingList(
    val week: String,                                          // lundi, "2026-12-28"
    val days: Int,                                             // jours avec au moins un repas prévu
    val aisles: List<Aisle>,
)

@Serializable
data class Aisle(val name: String, val items: List<ShoppingItem>)

@Serializable
data class ShoppingItem(
    @SerialName("food_id") val foodId: Int,
    val name: String,
    val quantity: String,                                      // texte prêt à afficher : "300 g (6 × œuf)"
)
