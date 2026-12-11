package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Skill, son échelle de niveaux et le niveau actuel du compte (backoffice/app/Http/Resources/SkillResource.php)
@Serializable
data class Skill(
    val id: Int,
    val name: String,
    val measure: String,                                       // "reps" ou "seconds"
    @SerialName("image_url") val imageUrl: String? = null,     // null : zone grise
    @SerialName("current_level") val currentLevel: Int,
    val levels: List<SkillLevel>,
)

@Serializable
data class SkillLevel(
    val level: Int,
    val name: String,
    @SerialName("target_sets") val targetSets: Int,
    @SerialName("target_value") val targetValue: Int,
)
