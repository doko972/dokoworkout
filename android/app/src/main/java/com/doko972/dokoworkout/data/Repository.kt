package com.doko972.dokoworkout.data

import android.os.Build
import com.doko972.dokoworkout.data.api.DokoApi
import com.doko972.dokoworkout.data.model.BodyMeasurement
import com.doko972.dokoworkout.data.model.Calendar
import com.doko972.dokoworkout.data.model.Cardio
import com.doko972.dokoworkout.data.model.CycleWeekRequest
import com.doko972.dokoworkout.data.model.ExerciseMax
import com.doko972.dokoworkout.data.model.ExerciseProgress
import com.doko972.dokoworkout.data.model.ExerciseRecord
import com.doko972.dokoworkout.data.model.FinishWorkoutResponse
import com.doko972.dokoworkout.data.model.LoginRequest
import com.doko972.dokoworkout.data.model.Food
import com.doko972.dokoworkout.data.model.MaxPerformance
import com.doko972.dokoworkout.data.model.MealEntryChange
import com.doko972.dokoworkout.data.model.NewCardioLog
import com.doko972.dokoworkout.data.model.NewFood
import com.doko972.dokoworkout.data.model.NewMealEntry
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.data.model.NutritionProfile
import com.doko972.dokoworkout.data.model.NutritionSummary
import com.doko972.dokoworkout.data.model.Program
import com.doko972.dokoworkout.data.model.RegisterRequest
import com.doko972.dokoworkout.data.model.SaveMaxesRequest
import com.doko972.dokoworkout.data.model.ShoppingList
import com.doko972.dokoworkout.data.model.Skill
import com.doko972.dokoworkout.data.model.User
import com.doko972.dokoworkout.data.model.WeeklyGoalRequest
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLog
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.map
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock
import kotlinx.serialization.serializer
import retrofit2.HttpException
import java.io.IOException

// Point d'accès unique aux données : les écrans passent par ici, jamais directement par l'API
class Repository(
    private val api: DokoApi,
    private val tokenStore: TokenStore,
    private val cache: OfflineCache,
    private val pendingLogs: PendingQueue<PendingLog>,
    private val pendingCardio: PendingQueue<NewCardioLog>,
    private val scheduleSync: () -> Unit,   // programme l'envoi automatique (SyncWorker)
) {
    // Nom du jeton côté serveur (table personal_access_tokens), ex. "HONOR ELP-NX9"
    private val deviceName = "${Build.MANUFACTURER} ${Build.MODEL}"

    val isLoggedIn: Flow<Boolean> = tokenStore.token.map { it != null }
    val theme: Flow<String> = tokenStore.theme
    val beeps: Flow<Boolean> = tokenStore.beeps

    suspend fun saveBeeps(enabled: Boolean) = tokenStore.saveBeeps(enabled)

    // null = données à jour. Sinon : heure de la plus ancienne copie locale affichée (bandeau « Hors ligne »)
    private val syncMutex = Mutex()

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
        tokenStore.saveTheme(response.user.theme)
        tokenStore.save(response.token)
    }

    suspend fun register(name: String, email: String, password: String, passwordConfirmation: String) {
        val response = api.register(RegisterRequest(name, email, password, passwordConfirmation, deviceName))
        cache.clear()
        tokenStore.saveTheme(response.user.theme)
        tokenStore.save(response.token)
    }

    // Supprime le jeton côté serveur puis sur le téléphone (même si le serveur ne répond pas)
    // Les séances en attente sont d'abord envoyées si possible : celles qui restent sont perdues
    // (le Profil prévient avant), car elles appartiennent à ce compte.
    suspend fun logout() {
        syncPending()
        runCatching { api.logout() }
        cache.clear()
        pendingLogs.clear()
        pendingCardio.clear()
        tokenStore.clear()
    }

    // Relu à chaque ouverture de l'Accueil : un thème changé dans le back-office s'applique alors
    suspend fun me(): User = cached("user") { api.me().data }.also { tokenStore.saveTheme(it.theme) }

    suspend fun programs(): List<Program> = cached("programs") { api.programs().data }

    // Le nombre de séries dépend de la semaine : recharger les séances ensuite
    suspend fun setCycleWeek(programId: Int, week: Int) { api.setCycleWeek(programId, CycleWeekRequest(week)) }

    suspend fun nextWorkout(): Workout? = cached("next-workout") { api.nextWorkout().data }

    suspend fun workout(workoutId: Int): Workout = cached("workout-$workoutId") { api.workout(workoutId).data }

    // Séance terminée : mise dans la file d'attente, puis envoi de toute la file dans l'ordre.
    // Renvoie le bilan du serveur, ou null si le back-office est injoignable (séance gardée sur le téléphone).
    suspend fun finishWorkout(log: PendingLog): FinishWorkoutResponse? {
        pendingLogs.add(log)
        val result = syncPending()
        result.errors[log.clientId]?.let { throw it }   // refusée par le serveur (ex. 422) : message affiché
        val response = result.sent[log.clientId]
        if (response == null) scheduleSync()   // hors ligne : envoi automatique au retour du réseau
        return response
    }

    suspend fun pendingLogs(): List<PendingLog> = pendingLogs.all()

    suspend fun cardio(): Cardio = cached("cardio") { api.cardio().data }

    // Protocole terminé : même file d'attente que les séances. Vrai si le back-office l'a reçu,
    // faux s'il est injoignable (gardé sur le téléphone).
    suspend fun saveCardio(log: NewCardioLog): Boolean {
        pendingCardio.add(log)
        syncPending().errors[log.clientId]?.let { throw it }
        val sent = pendingCardio.all().none { it.clientId == log.clientId }
        if (!sent) scheduleSync()
        return sent
    }

    suspend fun pendingCardio(): List<NewCardioLog> = pendingCardio.all()

    // Envoie les séances puis le cardio en attente, de la plus ancienne à la plus récente (la progression en dépend).
    // Sans réseau on s'arrête : elles restent dans la file. Une séance refusée par le serveur y reste aussi.
    // Le Mutex empêche deux envois en même temps (écran de fin et synchronisation automatique).
    suspend fun syncPending(): SyncResult = syncMutex.withLock {
        val sent = mutableMapOf<String, FinishWorkoutResponse>()
        val errors = mutableMapOf<String, Exception>()
        try {
            for (log in pendingLogs.all()) {
                errors.note(log.clientId) {
                    sent[log.clientId] = api.finishWorkout(log.workoutId, log.toRequest())
                    pendingLogs.remove(log.clientId)
                }
            }
            for (log in pendingCardio.all()) {
                errors.note(log.clientId) {
                    api.saveCardio(log)
                    pendingCardio.remove(log.clientId)
                }
            }
        } catch (e: IOException) {
            // back-office injoignable : le reste attend
        }
        SyncResult(sent, errors)
    }

    // Envoi refusé par le serveur : l'erreur est notée et on passe au suivant. Une panne de réseau, elle, arrête tout.
    private suspend fun MutableMap<String, Exception>.note(clientId: String, send: suspend () -> Unit) {
        try {
            send()
        } catch (e: IOException) {
            throw e
        } catch (e: CancellationException) {
            throw e
        } catch (e: Exception) {
            this[clientId] = e
        }
    }

    suspend fun history(): List<WorkoutLog> = cached("history") { api.history().data }

    suspend fun historyDetail(logId: Int): WorkoutLog = cached("history-$logId") { api.historyDetail(logId).data }

    suspend fun skills(): List<Skill> = cached("skills") { api.skills().data }

    suspend fun records(): List<ExerciseRecord> = cached("records") { api.records().data }

    suspend fun exerciseProgress(exerciseId: Int): ExerciseProgress =
        cached("progress-$exerciseId") { api.exerciseProgress(exerciseId).data }

    suspend fun bodyMeasurements(): List<BodyMeasurement> = cached("body") { api.bodyMeasurements().data }

    // Écriture : réseau obligatoire (l'écran le dit s'il manque). La copie locale est relue ensuite.
    suspend fun saveBodyMeasurement(measurement: BodyMeasurement) {
        api.saveBodyMeasurement(measurement)
    }

    suspend fun deleteBodyMeasurement(id: Int) {
        val response = api.deleteBodyMeasurement(id)
        if (!response.isSuccessful) throw HttpException(response)   // Response<Unit> ne lève pas d'erreur tout seul
    }

    suspend fun calendar(): Calendar = cached("calendar") { api.calendar().data }

    suspend fun saveWeeklyGoal(goal: Int): Calendar =
        api.saveWeeklyGoal(WeeklyGoalRequest(goal)).data.also { cache.write("calendar", serializer<Calendar>(), it) }

    // null tant que le profil nutrition n'est pas rempli (le serveur répond 404)
    suspend fun nutritionProfile(): NutritionProfile? = cached("nutrition-profile") {
        try {
            api.nutritionProfile().data
        } catch (e: HttpException) {
            if (e.code() == 404) null else throw e
        }
    }

    suspend fun saveNutritionProfile(profile: NutritionProfile): NutritionProfile =
        api.saveNutritionProfile(profile).data.also { cache.write("nutrition-profile", serializer<NutritionProfile?>(), it) }

    // Un jour du journal ("2026-12-16"), avec une copie locale par date pour le relire hors ligne
    suspend fun nutritionDay(date: String): NutritionDay = cached("nutrition-day-$date") { api.nutritionDay(date).data }

    suspend fun nutritionSummary(days: Int): NutritionSummary = cached("nutrition-summary-$days") { api.nutritionSummary(days).data }

    suspend fun shoppingList(monday: String): ShoppingList = cached("shopping-$monday") { api.shoppingList(monday).data }

    // Articles cochés dans le magasin : gardés sur le téléphone seulement, une liste par semaine
    suspend fun checkedItems(monday: String): Set<String> =
        cache.read("shopping-checked-$monday", serializer<Set<String>>())?.value.orEmpty()

    suspend fun saveCheckedItems(monday: String, items: Set<String>) =
        cache.write("shopping-checked-$monday", serializer<Set<String>>(), items)

    // Aliments : recherche en ligne seulement ; favoris et récents gardés pour le hors ligne
    suspend fun searchFoods(query: String): List<Food> = api.searchFoods(query).data

    suspend fun favoriteFoods(): List<Food> = cached("foods-favorites") { api.favoriteFoods().data }

    suspend fun recentFoods(): List<Food> = cached("foods-recent") { api.recentFoods().data }

    suspend fun createFood(food: NewFood): Food = api.createFood(food).data

    suspend fun updateFood(foodId: Int, food: NewFood): Food = api.updateFood(foodId, food).data

    suspend fun setFavorite(foodId: Int, favorite: Boolean) {
        val response = if (favorite) api.addFavorite(foodId) else api.removeFavorite(foodId)
        if (!response.isSuccessful) throw HttpException(response)
    }

    // Journal : écriture réseau obligatoire (l'écran relit le jour ensuite)
    suspend fun addMealEntry(entry: NewMealEntry) {
        api.addMealEntry(entry)
    }

    suspend fun updateMealEntry(id: Int, change: MealEntryChange) {
        api.updateMealEntry(id, change)
    }

    suspend fun deleteMealEntry(id: Int) {
        val response = api.deleteMealEntry(id)
        if (!response.isSuccessful) throw HttpException(response)
    }

    // En ligne : télécharge à l'avance le détail des séances du programme et de l'historique récent,
    // pour pouvoir les ouvrir plus tard sans réseau. On s'arrête dès que le réseau manque.
    suspend fun prefetch(workoutIds: List<Int>, logIds: List<Int>) {
        try {
            workoutIds.forEach { id -> cache.write("workout-$id", serializer<Workout>(), api.workout(id).data) }
            logIds.forEach { id -> cache.write("history-$id", serializer<WorkoutLog>(), api.historyDetail(id).data) }
            cache.write("cardio", serializer<Cardio>(), api.cardio().data)   // coach tapis utilisable sans réseau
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

// Bilan d'un envoi de la file : séances reçues par le serveur et séances refusées, par client_id
data class SyncResult(val sent: Map<String, FinishWorkoutResponse>, val errors: Map<String, Exception>)
