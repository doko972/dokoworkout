package com.doko972.dokoworkout.ui.home

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.data.model.Program
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLog
import com.doko972.dokoworkout.data.model.WorkoutSummary
import com.doko972.dokoworkout.ui.calendar.WeekStats
import com.doko972.dokoworkout.ui.calendar.trainedDays
import com.doko972.dokoworkout.ui.calendar.weekStats
import com.doko972.dokoworkout.ui.repository
import com.doko972.dokoworkout.ui.sessionStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.async
import kotlinx.coroutines.coroutineScope
import kotlinx.coroutines.launch
import java.time.LocalDate

data class HomeUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val userName: String = "",
    val next: Workout? = null,                         // null = aucun programme
    val program: Program? = null,                      // programme actif, avec ses séances et son cycle
    val lastLogs: Map<Int, WorkoutLog> = emptyMap(),   // dernière réalisation, par id de séance
    val pendingDates: Map<Int, String> = emptyMap(),   // dernière séance en attente d'envoi, par id de séance
    val week: WeekStats? = null,                       // régularité (null : calendrier indisponible)
    val weeklyGoal: Int = 3,
    val cycleError: String? = null,                    // semaine non changée (réseau obligatoire)
    val nutrition: NutritionDay? = null,              // journal du jour (null : indisponible)
)

class HomeViewModel(private val repository: Repository, private val sessionStore: SessionStore) : ViewModel() {
    // Séance commencée et pas terminée (même si l'app a été fermée entre-temps)
    val inProgress: ActiveSession? get() = sessionStore.current

    // Séance abandonnée : effacée du téléphone (la carte disparaît d'elle-même)
    fun abandon() = sessionStore.clear()

    var state by mutableStateOf(HomeUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                // coroutineScope : si un appel échoue (hors ligne sans copie locale), l'erreur arrive
                // dans le catch ci-dessous au lieu de faire planter l'app
                coroutineScope {
                    // Les 4 appels partent en même temps (async), puis on attend leurs réponses (await)
                    val user = async { repository.me() }
                    val next = async { repository.nextWorkout() }
                    val programs = async { repository.programs() }
                    val history = async { repository.history() }
                    // Facultatif : si le calendrier ne répond pas (back-office pas encore à jour...), l'Accueil s'affiche sans
                    val calendar = async { runCatching { repository.calendar() }.getOrNull() }
                    // Facultatif aussi : la carte Nutrition n'apparaît pas si le jour ne répond pas
                    val nutrition = async { runCatching { repository.nutritionDay(LocalDate.now().toString()) }.getOrNull() }

                    // Le programme actif est celui de la prochaine séance
                    val serverNext = next.await()
                    val program = programs.await().find { it.id == serverNext?.programId }

                    // Séances faites mais pas encore reçues par le serveur : il ne les connaît pas,
                    // donc la prochaine séance est celle qui suit la dernière en attente
                    val pending = repository.pendingLogs()
                    val nextWorkout = localNext(serverNext, program?.workouts.orEmpty(), pending.lastOrNull()?.workoutId)

                    val logs = history.await()
                    val cal = calendar.await()

                    // En ligne : copie à l'avance les séances du programme et l'historique, pour la salle sans réseau
                    if (repository.offlineSince.value == null) {
                        viewModelScope.launch { repository.prefetch(program?.workouts.orEmpty().map { it.id }, logs.map { it.id }) }
                    }

                    HomeUiState(
                        loading = false,
                        userName = user.await().name,
                        next = nextWorkout,
                        program = program,
                        // L'historique arrive du plus récent au plus ancien : on garde la 1re séance trouvée par id
                        lastLogs = logs.distinctBy { it.workout.id }.associateBy { it.workout.id },
                        pendingDates = pending.associate { it.workoutId to it.performedOn },   // la plus récente l'emporte
                        week = cal?.let { weekStats(trainedDays(repository, it.days), it.weeklyGoal) },
                        weeklyGoal = cal?.weeklyGoal ?: 3,
                        nutrition = nutrition.await(),
                    )
                }
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    // Change la semaine du cycle, puis recharge tout : les séries prévues ne sont plus les mêmes
    fun setCycleWeek(week: Int) {
        val program = state.program ?: return
        viewModelScope.launch {
            try {
                repository.setCycleWeek(program.id, week)
                load()
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state = state.copy(cycleError = e.toUserMessage())
            }
        }
    }

    // Carte Nutrition relue à chaque retour sur l'Accueil (repas ajoutés entre-temps dans l'onglet Nutrition)
    fun refreshNutrition() {
        if (state.loading) return
        viewModelScope.launch {
            runCatching { repository.nutritionDay(LocalDate.now().toString()) }
                .onSuccess { state = state.copy(nutrition = it) }
        }
    }

    // Séance qui suit la dernière en attente dans le programme (lue dans la copie locale si besoin)
    private suspend fun localNext(serverNext: Workout?, workouts: List<WorkoutSummary>, lastPendingId: Int?): Workout? {
        val index = workouts.indexOfFirst { it.id == lastPendingId }
        if (index < 0) return serverNext
        val nextId = workouts[(index + 1) % workouts.size].id
        if (nextId == serverNext?.id) return serverNext
        return try {
            repository.workout(nextId)
        } catch (e: CancellationException) {
            throw e
        } catch (e: Exception) {
            serverNext   // séance jamais copiée sur le téléphone : on garde celle du serveur
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { HomeViewModel(repository(), sessionStore()) } }
    }
}
