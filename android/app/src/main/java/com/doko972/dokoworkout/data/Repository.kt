package com.doko972.dokoworkout.data

import android.os.Build
import com.doko972.dokoworkout.data.api.DokoApi
import com.doko972.dokoworkout.data.model.ExerciseMax
import com.doko972.dokoworkout.data.model.ExerciseRecord
import com.doko972.dokoworkout.data.model.FinishWorkoutRequest
import com.doko972.dokoworkout.data.model.FinishWorkoutResponse
import com.doko972.dokoworkout.data.model.LoginRequest
import com.doko972.dokoworkout.data.model.MaxPerformance
import com.doko972.dokoworkout.data.model.Program
import com.doko972.dokoworkout.data.model.RegisterRequest
import com.doko972.dokoworkout.data.model.SaveMaxesRequest
import com.doko972.dokoworkout.data.model.Skill
import com.doko972.dokoworkout.data.model.User
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLog
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.flow.update
import kotlinx.serialization.serializer
import java.io.IOException

// Point d'accès unique aux données : les écrans passent par ici, jamais directement par l'API
class Repository(private val api: DokoApi, private val tokenStore: TokenStore, private val cache: OfflineCache) {
    // Nom du jeton côté serveur (table personal_access_tokens), ex. "HONOR ELP-NX9"
    private val deviceName = "${Build.MANUFACTURER} ${Build.MODEL}"

    val isLoggedIn: Flow<Boolean> = tokenStore.token.map { it != null }

    // null = données à jour. Sinon : heure de la plus ancienne copie locale affichée (bandeau « Hors ligne »)
    private val _offlineSince = MutableStateFlow<Long?>(null)
    val offlineSince: StateFlow<Long?> = _offlineSince.asStateFlow()

    // Lecture : le back-office d'abord (et on garde une copie), sa copie locale s'il est injoignable.
    // Seule une IOException (pas de réseau, PC éteint, délai dépassé) passe au cache : une vraie erreur
    // du serveur (401, 500...) reste affichée comme avant.
    private suspend inline fun <reified T> cached(key: String, fetch: () -> T): T {
        val serializer = serializer<T>()
        return try {
            fetch().also {
                cache.write(key, serializer, it)
                _offlineSince.value = null
            }
        } catch (e: IOException) {
            val copy = cache.read(key, serializer) ?: throw e
            _offlineSince.update { minOf(it ?: copy.savedAt, copy.savedAt) }
            copy.value
        }
    }

    suspend fun login(email: String, password: String) {
        val response = api.login(LoginRequest(email, password, deviceName))
        cache.clear()
        tokenStore.save(response.token)
    }

    suspend fun register(name: String, email: String, password: String, passwordConfirmation: String) {
        val response = api.register(RegisterRequest(name, email, password, passwordConfirmation, deviceName))
        cache.clear()
        tokenStore.save(response.token)
    }

    // Supprime le jeton côté serveur puis sur le téléphone (même si le serveur ne répond pas)
    suspend fun logout() {
        runCatching { api.logout() }
        cache.clear()
        tokenStore.clear()
    }

    suspend fun me(): User = cached("user") { api.me().data }

    suspend fun programs(): List<Program> = cached("programs") { api.programs().data }

    suspend fun nextWorkout(): Workout? = cached("next-workout") { api.nextWorkout().data }

    suspend fun workout(workoutId: Int): Workout = cached("workout-$workoutId") { api.workout(workoutId).data }

    suspend fun finishWorkout(workoutId: Int, durationSeconds: Int, sets: List<DoneSet>): FinishWorkoutResponse =
        api.finishWorkout(workoutId, FinishWorkoutRequest(durationSeconds, sets))

    suspend fun history(): List<WorkoutLog> = cached("history") { api.history().data }

    suspend fun historyDetail(logId: Int): WorkoutLog = cached("history-$logId") { api.historyDetail(logId).data }

    suspend fun skills(): List<Skill> = cached("skills") { api.skills().data }

    suspend fun records(): List<ExerciseRecord> = cached("records") { api.records().data }

    // En ligne : télécharge à l'avance le détail des séances du programme et de l'historique récent,
    // pour pouvoir les ouvrir plus tard sans réseau. On s'arrête dès que le réseau manque.
    suspend fun prefetch(workoutIds: List<Int>, logIds: List<Int>) {
        try {
            workoutIds.forEach { id -> cache.write("workout-$id", serializer<Workout>(), api.workout(id).data) }
            logIds.forEach { id -> cache.write("history-$id", serializer<WorkoutLog>(), api.historyDetail(id).data) }
        } catch (e: CancellationException) {
            throw e
        } catch (e: Exception) {
            // Réseau coupé ou erreur du serveur : ce qui a déjà été copié reste utilisable
        }
    }

    suspend fun programTemplates(): List<Program> = api.programTemplates().data

    // Le serveur copie le modèle pour ce compte et en fait son programme actif
    suspend fun chooseProgram(templateId: Int): Program = api.chooseProgram(templateId).data

    suspend fun maxes(): List<ExerciseMax> = api.maxes().data

    suspend fun saveMaxes(performances: List<MaxPerformance>): List<ExerciseMax> =
        api.saveMaxes(SaveMaxesRequest(performances)).data
}
