package com.doko972.dokoworkout

import android.content.Context
import com.doko972.dokoworkout.data.ErrorLog
import com.doko972.dokoworkout.data.OfflineCache
import com.doko972.dokoworkout.data.PendingLog
import com.doko972.dokoworkout.data.PendingQueue
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.data.SyncWorker
import com.doko972.dokoworkout.data.TokenStore
import com.doko972.dokoworkout.data.api.DokoApi
import com.doko972.dokoworkout.data.model.NewCardioLog
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.runBlocking
import kotlinx.serialization.json.Json
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.kotlinx.serialization.asConverterFactory
import java.util.concurrent.TimeUnit

// Crée une seule fois les objets partagés par toute l'app (journal des erreurs, jeton, client HTTP, API, copie locale, files d'attente, repository, séance en cours)
class AppContainer(context: Context) {
    private val tokenStore = TokenStore(context)

    // ignoreUnknownKeys : un champ JSON en plus côté Laravel ne fait pas planter l'app
    private val json = Json { ignoreUnknownKeys = true }

    // Journal des erreurs (plantages + erreurs du back-office), créé avant le client HTTP qui l'utilise
    val errorLog = ErrorLog(context, json)

    private val httpClient = OkHttpClient.Builder()
        // Hors du Wi-Fi de la maison, l'adresse du PC ne répond jamais : on abandonne après 5 s
        // (10 s par défaut) pour afficher plus vite la copie locale
        .connectTimeout(5, TimeUnit.SECONDS)
        .addInterceptor { chain ->
            // runBlocking est sans risque ici : OkHttp exécute les appels hors du fil de l'interface
            val token = runBlocking { tokenStore.token.first() }
            val request = chain.request().newBuilder()
                // Sans cet en-tête, Laravel répond aux erreurs par une redirection HTML au lieu de JSON
                .header("Accept", "application/json")
                .apply { if (token != null) header("Authorization", "Bearer $token") }
                .build()
            val response = chain.proceed(request)

            // Erreur du back-office (400 et plus) : notée dans le journal, avec le début de sa réponse.
            // peekBody lit une copie : la réponse reste intacte pour Retrofit.
            if (response.code >= 400) {
                runCatching {
                    errorLog.serverError(response.code, request.method, request.url.encodedPath, response.peekBody(2000).string())
                }
            }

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

    val repository = Repository(
        api,
        tokenStore,
        OfflineCache(context, json),
        PendingQueue(context, json, "pending-logs", PendingLog.serializer()) { it.clientId },
        PendingQueue(context, json, "pending-cardio", NewCardioLog.serializer()) { it.clientId },
        scheduleSync = { SyncWorker.enqueue(context) },
    )
    val sessionStore = SessionStore(context, json)
}
