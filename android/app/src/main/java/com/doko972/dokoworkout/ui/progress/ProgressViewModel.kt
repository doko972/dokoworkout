package com.doko972.dokoworkout.ui.progress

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
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.ExerciseProgress
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

data class ProgressUiState(val loading: Boolean = true, val error: String? = null, val progress: ExerciseProgress? = null)

// Courbe d'un exercice : savedStateHandle contient le paramètre de la route, exerciseId
class ProgressViewModel(savedStateHandle: SavedStateHandle, private val repository: Repository) : ViewModel() {
    private val exerciseId: Int = checkNotNull(savedStateHandle["exerciseId"])

    var state by mutableStateOf(ProgressUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                ProgressUiState(loading = false, progress = repository.exerciseProgress(exerciseId))
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { ProgressViewModel(createSavedStateHandle(), repository()) } }
    }
}
