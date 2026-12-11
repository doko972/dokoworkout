package com.doko972.dokoworkout.data.api

import kotlinx.serialization.Serializable
import kotlinx.serialization.json.Json
import retrofit2.HttpException
import java.io.IOException

// Corps d'une erreur Laravel : {"message": "...", "errors": {"email": ["..."]}}
@Serializable
private data class ApiError(val message: String? = null, val errors: Map<String, List<String>> = emptyMap())

private val json = Json { ignoreUnknownKeys = true }

// Transforme une erreur d'appel en phrase à afficher à l'utilisateur
fun Throwable.toUserMessage(): String = when (this) {
    is HttpException -> {
        val body = response()?.errorBody()?.string()
        val error = body?.let { runCatching { json.decodeFromString<ApiError>(it) }.getOrNull() }
        // Première erreur de champ (ex. "Ces identifiants ne correspondent pas…"), sinon le message général
        error?.errors?.values?.firstOrNull()?.firstOrNull() ?: error?.message ?: "Erreur du serveur (${code()})"
    }
    is IOException -> "Serveur injoignable. Vérifie le Wi-Fi et que le back-office est lancé."
    else -> "Erreur inattendue : $message"
}
