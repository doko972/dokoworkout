package com.doko972.dokoworkout.data

import android.content.Context
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import kotlinx.serialization.KSerializer
import kotlinx.serialization.json.Json
import java.io.File

// Une donnée lue sur le téléphone, avec l'heure où elle a été reçue du back-office
data class Cached<T>(val value: T, val savedAt: Long)

// Copie locale des réponses de l'API : un fichier JSON par donnée (ex. files/offline/workout-12.json),
// dans le dossier privé de l'app. Sert quand le back-office est injoignable.
class OfflineCache(context: Context, private val json: Json) {
    private val dir = File(context.filesDir, "offline")

    suspend fun <T> write(key: String, serializer: KSerializer<T>, value: T) = withContext(Dispatchers.IO) {
        dir.mkdirs()
        // Fichier temporaire puis renommage : une coupure ne laisse jamais un fichier à moitié écrit
        val tmp = File(dir, "$key.tmp")
        tmp.writeText(json.encodeToString(serializer, value))
        tmp.renameTo(File(dir, "$key.json"))
    }

    // null si cette donnée n'a jamais été reçue (ou si le fichier est illisible)
    suspend fun <T> read(key: String, serializer: KSerializer<T>): Cached<T>? = withContext(Dispatchers.IO) {
        val file = File(dir, "$key.json")
        if (!file.exists()) return@withContext null
        runCatching { Cached(json.decodeFromString(serializer, file.readText()), file.lastModified()) }.getOrNull()
    }

    // À la déconnexion : les données d'un compte ne restent pas pour le suivant
    suspend fun clear() = withContext(Dispatchers.IO) {
        dir.deleteRecursively()
    }
}
