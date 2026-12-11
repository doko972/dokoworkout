package com.doko972.dokoworkout

import android.content.Context
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.data.TokenStore
import com.doko972.dokoworkout.data.api.DokoApi
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.runBlocking
import kotlinx.serialization.json.Json
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.kotlinx.serialization.asConverterFactory

// Crée une seule fois les objets partagés par toute l'app (jeton, client HTTP, API, repository, séance en cours)
class AppContainer(context: Context) {
    private val tokenStore = TokenStore(context)

    // ignoreUnknownKeys : un champ JSON en plus côté Laravel ne fait pas planter l'app
    private val json = Json { ignoreUnknownKeys = true }

    private val httpClient = OkHttpClient.Builder()
        .addInterceptor { chain ->
            // runBlocking est sans risque ici : OkHttp exécute les appels hors du fil de l'interface
            val token = runBlocking { tokenStore.token.first() }
            val request = chain.request().newBuilder()
                // Sans cet en-tête, Laravel répond aux erreurs par une redirection HTML au lieu de JSON
                .header("Accept", "application/json")
                .apply { if (token != null) header("Authorization", "Bearer $token") }
                .build()
            val response = chain.proceed(request)

            // Jeton refusé (supprimé dans le back-office, compte effacé...) : on l'oublie,
            // et l'app revient à l'écran Connexion (voir DokoNavHost)
            if (response.code == 401 && token != null) {
                runBlocking { tokenStore.clear() }
            }
            response
        }
        .build()

    private val api: DokoApi = Retrofit.Builder()
        .baseUrl(BuildConfig.API_BASE_URL)
        .client(httpClient)
        .addConverterFactory(json.asConverterFactory("application/json".toMediaType()))
        .build()
        .create(DokoApi::class.java)

    val repository = Repository(api, tokenStore)
    val sessionStore = SessionStore()
}
