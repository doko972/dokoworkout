package com.doko972.dokoworkout.data.api

import com.doko972.dokoworkout.data.model.AuthResponse
import com.doko972.dokoworkout.data.model.LoginRequest
import com.doko972.dokoworkout.data.model.RegisterRequest
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.POST

// Routes de l'API Laravel (backoffice/routes/api.php). Retrofit écrit le code des appels à partir de ces lignes.
// Les autres routes (séances, historique...) seront ajoutées aux étapes qui les utilisent.
interface DokoApi {
    @POST("login")
    suspend fun login(@Body body: LoginRequest): AuthResponse

    @POST("register")
    suspend fun register(@Body body: RegisterRequest): AuthResponse

    // Réponse vide (204) : Response<Unit> évite à Retrofit de chercher du JSON
    @POST("logout")
    suspend fun logout(): Response<Unit>
}
