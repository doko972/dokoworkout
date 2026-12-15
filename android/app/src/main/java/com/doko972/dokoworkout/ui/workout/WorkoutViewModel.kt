package com.doko972.dokoworkout.ui.workout

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.SavedStateHandle
import androidx.lifecycle.ViewModel
import androidx.lifecycle.createSavedStateHandle
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.ui.repository
import com.doko972.dokoworkout.ui.sessionStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

data class WorkoutUiState(val loading: Boolean = true, val error: String? = null, val workout: Workout? = null)

// savedStateHandle contient les paramètres de la route, ici workoutId
class WorkoutViewModel(
    savedStateHandle: SavedStateHandle,
    private val repository: Repository,
    private val sessionStore: SessionStore,
) : ViewModel() {
    private val workoutId: Int = checkNotNull(savedStateHandle["workoutId"])

    var state by mutableStateOf(WorkoutUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                WorkoutUiState(loading = false, workout = repository.workout(workoutId))
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    // Séance déjà commencée sur le téléphone : celle-ci (bouton « Reprendre ») ou une autre (à confirmer)
    val sessionInProgress get() = sessionStore.current

    // Démarre (ou reprend) la séance en mémoire avec les objectifs chargés
    fun start() {
        state.workout?.let { sessionStore.start(it) }
    }

    companion object {
        val Factory = viewModelFactory {
            initializer { WorkoutViewModel(createSavedStateHandle(), repository(), sessionStore()) }
        }
    }
}
