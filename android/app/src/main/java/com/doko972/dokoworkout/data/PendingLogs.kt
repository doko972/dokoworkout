package com.doko972.dokoworkout.data

import android.content.Context
import com.doko972.dokoworkout.data.model.ExerciseFeedback
import com.doko972.dokoworkout.data.model.FinishWorkoutRequest
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable
import kotlinx.serialization.builtins.ListSerializer
import kotlinx.serialization.json.Json
import java.io.File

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

// File des séances en attente, de la plus ancienne à la plus récente, dans files/pending-logs.json.
// À part de OfflineCache : vider la copie des données ne doit jamais effacer une séance faite.
class PendingLogs(context: Context, private val json: Json) {
    private val file = File(context.filesDir, "pending-logs.json")
    private val serializer = ListSerializer(PendingLog.serializer())

    suspend fun all(): List<PendingLog> = withContext(Dispatchers.IO) {
        if (!file.exists()) emptyList() else runCatching { json.decodeFromString(serializer, file.readText()) }.getOrDefault(emptyList())
    }

    // Ajoute la séance en fin de file. Si elle y est déjà (nouvel essai après correction des reps),
    // elle est remplacée à sa place : jamais deux fois la même séance.
    suspend fun add(log: PendingLog) {
        val logs = all()
        save(if (logs.any { it.clientId == log.clientId }) logs.map { if (it.clientId == log.clientId) log else it } else logs + log)
    }

    suspend fun remove(clientId: String) = save(all().filterNot { it.clientId == clientId })

    suspend fun clear() = withContext(Dispatchers.IO) { file.delete() }

    private suspend fun save(logs: List<PendingLog>) = withContext(Dispatchers.IO) {
        val tmp = File(file.parentFile, "pending-logs.tmp")
        tmp.writeText(json.encodeToString(serializer, logs))
        tmp.renameTo(file)
    }
}
