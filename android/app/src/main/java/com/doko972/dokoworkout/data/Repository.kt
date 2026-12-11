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

    suspend fun me(): User = api.me().data

    suspend fun programs(): List<Program> = api.programs().data

    suspend fun nextWorkout(): Workout? = api.nextWorkout().data

    suspend fun workout(workoutId: Int): Workout = api.workout(workoutId).data

    suspend fun finishWorkout(workoutId: Int, durationSeconds: Int, sets: List<DoneSet>): FinishWorkoutResponse =
        api.finishWorkout(workoutId, FinishWorkoutRequest(durationSeconds, sets))

    suspend fun history(): List<WorkoutLog> = api.history().data

    suspend fun historyDetail(logId: Int): WorkoutLog = api.historyDetail(logId).data

    suspend fun skills(): List<Skill> = api.skills().data

    suspend fun records(): List<ExerciseRecord> = api.records().data

    suspend fun programTemplates(): List<Program> = api.programTemplates().data

    // Le serveur copie le modèle pour ce compte et en fait son programme actif
    suspend fun chooseProgram(templateId: Int): Program = api.chooseProgram(templateId).data

    suspend fun maxes(): List<ExerciseMax> = api.maxes().data

    suspend fun saveMaxes(performances: List<MaxPerformance>): List<ExerciseMax> =
        api.saveMaxes(SaveMaxesRequest(performances)).data
}
