package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Coach tapis (backoffice/app/Services/CardioCoach.php) : protocoles réglés pour la semaine du cycle, et historique
@Serializable
data class Cardio(val protocols: List<CardioProtocol>, val logs: List<CardioLog>)

@Serializable
data class CardioProtocol(
    val key: String,
    val name: String,
    val note: String,
    val available: Boolean,          // faux : trop intense pour la semaine 1 du cycle
    val phases: List<CardioPhase>,
) {
    val seconds: Int get() = phases.sumOf { it.seconds }
}

// Phase sur tapis (vitesse et pente) ou mouvement du circuit (label)
@Serializable
data class CardioPhase(
    val seconds: Int,
    val label: String? = null,
    val speed: Double? = null,       // km/h
    val slope: Int? = null,          // %
)

@Serializable
data class CardioLog(
    val id: Int,
    val name: String,
    @SerialName("performed_on") val performedOn: String,
    @SerialName("duration_seconds") val durationSeconds: Int,
)

// Cardio prévu à la fin d'une séance
@Serializable
data class CardioRef(val key: String, val name: String)

// Protocole terminé, envoyé au back-office et gardé sur le téléphone tant qu'il ne l'a pas reçu
@Serializable
data class NewCardioLog(
    @SerialName("client_id") val clientId: String,          // UUID créé par le téléphone (anti-doublon côté serveur)
    val protocol: String,
    @SerialName("performed_on") val performedOn: String,
    @SerialName("duration_seconds") val durationSeconds: Int,
)
