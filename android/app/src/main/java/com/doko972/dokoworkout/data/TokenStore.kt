package com.doko972.dokoworkout.data

import android.content.Context
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

// Fichier de préférences privé à l'app, sur le téléphone
private val Context.dataStore by preferencesDataStore(name = "session")
private val TOKEN = stringPreferencesKey("token")
private val THEME = stringPreferencesKey("theme")
private val BEEPS = booleanPreferencesKey("beeps")

// Garde le jeton Sanctum, le thème du compte et le réglage des bips après la fermeture de l'app
class TokenStore(private val context: Context) {
    // null = pas connecté
    val token: Flow<String?> = context.dataStore.data.map { it[TOKEN] }

    // Thème du compte. Gardé après la déconnexion : l'écran Connexion reste aux mêmes couleurs.
    val theme: Flow<String> = context.dataStore.data.map { it[THEME] ?: "saiyan" }

    // Bips pendant la séance : réglage du téléphone, activés par défaut
    val beeps: Flow<Boolean> = context.dataStore.data.map { it[BEEPS] ?: true }

    suspend fun save(token: String) {
        context.dataStore.edit { it[TOKEN] = token }
    }

    suspend fun saveTheme(theme: String) {
        context.dataStore.edit { it[THEME] = theme }
    }

    suspend fun saveBeeps(enabled: Boolean) {
        context.dataStore.edit { it[BEEPS] = enabled }
    }

    suspend fun clear() {
        context.dataStore.edit { it.remove(TOKEN) }
    }
}
