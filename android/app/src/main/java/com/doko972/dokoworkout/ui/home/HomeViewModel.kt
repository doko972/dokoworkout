package com.doko972.dokoworkout.ui.home

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLog
import com.doko972.dokoworkout.data.model.WorkoutSummary
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.async
import kotlinx.coroutines.launch

data class HomeUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val userName: String = "",
    val next: Workout? = null,                         // null = aucun programme
    val workouts: List<WorkoutSummary> = emptyList(),  // séances du programme actif
    val lastLogs: Map<Int, WorkoutLog> = emptyMap(),   // dernière réalisation, par id de séance
)

class HomeViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(HomeUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                // Les 4 appels partent en même temps (async), puis on attend leurs réponses (await)
                val user = async { repository.me() }
                val next = async { repository.nextWorkout() }
                val programs = async { repository.programs() }
                val history = async { repository.history() }

                // Le programme actif est celui de la prochaine séance
                val nextWorkout = next.await()
                val program = programs.await().find { it.id == nextWorkout?.programId }

                val logs = history.await()

                // En ligne : copie à l'avance les séances du programme et l'historique, pour la salle sans réseau
                if (repository.offlineSince.value == null) {
                    launch { repository.prefetch(program?.workouts.orEmpty().map { it.id }, logs.map { it.id }) }
                }

                HomeUiState(
                    loading = false,
                    userName = user.await().name,
                    next = nextWorkout,
                    workouts = program?.workouts.orEmpty(),
                    // L'historique arrive du plus récent au plus ancien : on garde la 1re séance trouvée par id
                    lastLogs = logs.distinctBy { it.workout.id }.associateBy { it.workout.id },
                )
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { HomeViewModel(repository()) } }
    }
}
