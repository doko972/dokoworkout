package com.doko972.dokoworkout.data.model

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Formes JSON échangées avec l'API pour les comptes (voir backoffice/app/Http/Resources/UserResource.php).
// @SerialName fait le lien entre le nom JSON (snake_case) et le nom Kotlin (camelCase).

@Serializable
data class User(
    val id: Int,
    val name: String,
    val email: String,
    val role: String,
    val theme: String = "saiyan",   // absent si le back-office n'est pas encore à jour
    @SerialName("current_program_id") val currentProgramId: Int? = null,
)

// Envoyé à POST /api/login
@Serializable
data class LoginRequest(
    val email: String,
    val password: String,
    @SerialName("device_name") val deviceName: String,
)

// Envoyé à POST /api/register
@Serializable
data class RegisterRequest(
    val name: String,
    val email: String,
    val password: String,
    @SerialName("password_confirmation") val passwordConfirmation: String,
    @SerialName("device_name") val deviceName: String,
)

// Réponse de /api/login et /api/register
@Serializable
data class AuthResponse(val token: String, val user: User)

// Laravel enveloppe les ressources dans {"data": ...}
@Serializable
data class DataResponse<T>(val data: T)
