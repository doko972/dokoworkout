package com.doko972.dokoworkout.data

import android.content.Context
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import kotlinx.serialization.KSerializer
import kotlinx.serialization.builtins.ListSerializer
import kotlinx.serialization.json.Json
import java.io.File

// File d'attente d'envoi (séances, cardio), du plus ancien au plus récent, dans files/<name>.json.
// À part de OfflineCache : vider la copie des données ne doit jamais effacer une séance faite.
// idOf donne l'identifiant unique (client_id) d'un élément.
class PendingQueue<T>(
    context: Context,
    private val json: Json,
    private val name: String,
    itemSerializer: KSerializer<T>,
    private val idOf: (T) -> String,
) {
    private val file = File(context.filesDir, "$name.json")
    private val serializer = ListSerializer(itemSerializer)

    suspend fun all(): List<T> = withContext(Dispatchers.IO) {
        if (!file.exists()) emptyList() else runCatching { json.decodeFromString(serializer, file.readText()) }.getOrDefault(emptyList())
    }

    // Ajoute en fin de file. S'il y est déjà (nouvel essai après correction des reps),
    // l'élément est remplacé à sa place : jamais deux fois la même séance.
    suspend fun add(item: T) {
        val items = all()
        save(if (items.any { idOf(it) == idOf(item) }) items.map { if (idOf(it) == idOf(item)) item else it } else items + item)
    }

    suspend fun remove(id: String) = save(all().filterNot { idOf(it) == id })

    suspend fun clear() = withContext(Dispatchers.IO) { file.delete() }

    private suspend fun save(items: List<T>) = withContext(Dispatchers.IO) {
        val tmp = File(file.parentFile, "$name.tmp")
        tmp.writeText(json.encodeToString(serializer, items))
        tmp.renameTo(file)
    }
}
