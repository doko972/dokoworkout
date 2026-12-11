package com.doko972.dokoworkout.data

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

// Fichier de préférences privé à l'app, sur le téléphone
private val Context.dataStore by preferencesDataStore(name = "session")
private val TOKEN = stringPreferencesKey("token")

// Garde le jeton Sanctum après la fermeture de l'app
class TokenStore(private val context: Context) {
    // null = pas connecté
    val token: Flow<String?> = context.dataStore.data.map { it[TOKEN] }

    suspend fun save(token: String) {
        context.dataStore.edit { it[TOKEN] = token }
    }

    suspend fun clear() {
        context.dataStore.edit { it.remove(TOKEN) }
    }
}
