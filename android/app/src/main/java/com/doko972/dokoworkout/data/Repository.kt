package com.doko972.dokoworkout.data

import android.os.Build
import com.doko972.dokoworkout.data.api.DokoApi
import com.doko972.dokoworkout.data.model.LoginRequest
import com.doko972.dokoworkout.data.model.RegisterRequest
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

// Point d'accès unique aux données : les écrans passent par ici, jamais directement par l'API
class Repository(private val api: DokoApi, private val tokenStore: TokenStore) {
    // Nom du jeton côté serveur (table personal_access_tokens), ex. "HONOR ELP-NX9"
    private val deviceName = "${Build.MANUFACTURER} ${Build.MODEL}"

    val isLoggedIn: Flow<Boolean> = tokenStore.token.map { it != null }

    suspend fun login(email: String, password: String) {
        val response = api.login(LoginRequest(email, password, deviceName))
        tokenStore.save(response.token)
    }

    suspend fun register(name: String, email: String, password: String, passwordConfirmation: String) {
        val response = api.register(RegisterRequest(name, email, password, passwordConfirmation, deviceName))
        tokenStore.save(response.token)
    }

    // Supprime le jeton côté serveur puis sur le téléphone (même si le serveur ne répond pas)
    suspend fun logout() {
        runCatching { api.logout() }
        tokenStore.clear()
    }
}
