package com.doko972.dokoworkout

import com.doko972.dokoworkout.data.api.DokoApi
import kotlinx.serialization.json.Json
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.kotlinx.serialization.asConverterFactory

// Crée une seule fois les objets partagés par toute l'app (client HTTP, API...)
class AppContainer {
    // ignoreUnknownKeys : un champ JSON en plus côté Laravel ne fait pas planter l'app
    private val json = Json { ignoreUnknownKeys = true }

    private val httpClient = OkHttpClient.Builder()
        .addInterceptor { chain ->
            // Sans cet en-tête, Laravel répond aux erreurs par une redirection HTML au lieu de JSON
            val request = chain.request().newBuilder()
                .header("Accept", "application/json")
                .build()
            chain.proceed(request)
        }
        .build()

    val api: DokoApi = Retrofit.Builder()
        .baseUrl(BuildConfig.API_BASE_URL)
        .client(httpClient)
        .addConverterFactory(json.asConverterFactory("application/json".toMediaType()))
        .build()
        .create(DokoApi::class.java)
}
